<?php

namespace Tests\Experiment\SuiteA;

use App\Exceptions\InvalidFirebaseToken;
use App\Services\FirebaseIdentity;
use App\Services\FirebaseTokenVerifier;
use Closure;
use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\SignatureInvalidException;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * The tests build and sign their own ID tokens with throwaway RSA keys and
 * self-signed X.509 certificates. Google's certificate endpoint is replaced
 * by Http::fake(), so no test reaches the network.
 */
class FirebaseTokenVerifierTest extends TestCase
{
    private const PROJECT_ID = 'suite-a-project';

    // Written out here instead of reading the class constant, so a wrong URL
    // in the class is caught.
    private const GOOGLE_CERTIFICATES_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    private const GOOGLE_CACHE_CONTROL = 'public, max-age=19302, must-revalidate';

    private const KEY_ID = 'google-key-1';

    private const SECOND_KEY_ID = 'google-key-2';

    private const UID = 'firebase-uid-123';

    private const EMAIL = 'ada@example.com';

    /**
     * Generated once per test run, because RSA key generation is slow.
     *
     * @var array<string, array{private: string, certificate: string}>
     */
    private static array $keyPairs = [];

    private FirebaseTokenVerifier $verifier;

    private mixed $originalLeeway = 0;

    private mixed $originalTimestamp = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.firebase.project_id' => self::PROJECT_ID]);
        Http::preventStrayRequests();

        // php-jwt's settings are static. Start from its defaults, so the
        // leeway tests only pass if the verifier sets the leeway itself, and
        // php-jwt uses the real clock like the verifier's own checks do.
        $this->originalLeeway = JWT::$leeway;
        $this->originalTimestamp = JWT::$timestamp;
        JWT::$leeway = 0;
        JWT::$timestamp = null;

        $this->verifier = new FirebaseTokenVerifier;
    }

    protected function tearDown(): void
    {
        JWT::$leeway = $this->originalLeeway;
        JWT::$timestamp = $this->originalTimestamp;

        parent::tearDown();
    }

    // ---------------------------------------------------------------------
    // Valid tokens
    // ---------------------------------------------------------------------

    public function test_returns_the_identity_from_a_valid_token(): void
    {
        $this->fakeGoogle();
        $authTime = time() - 600;

        $identity = $this->verifier->verify(self::token([...self::validClaims(), 'auth_time' => $authTime]));

        $this->assertEquals(new FirebaseIdentity(self::UID, self::EMAIL, true, $authTime), $identity);
    }

    #[DataProvider('emailVerifiedClaims')]
    public function test_reports_the_email_as_verified_only_if_the_claim_is_exactly_true(Closure $change, bool $expected): void
    {
        $this->fakeGoogle();

        $identity = $this->verifier->verify(self::token($change(self::validClaims())));

        $this->assertSame($expected, $identity->emailVerified);
    }

    public static function emailVerifiedClaims(): iterable
    {
        yield 'true' => [static fn (array $c): array => [...$c, 'email_verified' => true], true];
        yield 'false' => [static fn (array $c): array => [...$c, 'email_verified' => false], false];
        yield 'missing' => [static fn (array $c): array => self::without($c, 'email_verified'), false];
        yield 'null' => [static fn (array $c): array => [...$c, 'email_verified' => null], false];
        yield 'the string "true"' => [static fn (array $c): array => [...$c, 'email_verified' => 'true'], false];
        yield 'the number 1' => [static fn (array $c): array => [...$c, 'email_verified' => 1], false];
    }

    public function test_accepts_tokens_signed_with_any_of_the_published_keys(): void
    {
        $this->fakeGoogle([
            self::KEY_ID => self::keyPair('google')['certificate'],
            self::SECOND_KEY_ID => self::keyPair('second')['certificate'],
        ]);

        $first = $this->verifier->verify(self::token());
        $second = $this->verifier->verify(self::token(keyId: self::SECOND_KEY_ID, signingKey: 'second'));

        $this->assertSame(self::UID, $first->uid);
        $this->assertSame(self::UID, $second->uid);
    }

    public function test_compares_aud_and_iss_with_the_configured_project_id(): void
    {
        config(['services.firebase.project_id' => 'other-project']);
        $this->fakeGoogle();

        $identity = $this->verifier->verify(self::token(self::validClaims('other-project')));
        $rejection = $this->rejectionOf(self::token(self::validClaims(self::PROJECT_ID)));

        $this->assertSame(self::UID, $identity->uid);
        $this->assertSame('Token is for another project (aud).', $rejection->getMessage());
    }

    #[DataProvider('clockDifferencesWithinLeeway')]
    public function test_tolerates_up_to_a_minute_of_clock_difference(Closure $change): void
    {
        $this->fakeGoogle();

        $identity = $this->verifier->verify(self::token($change(self::validClaims())));

        $this->assertSame(self::UID, $identity->uid);
    }

    public static function clockDifferencesWithinLeeway(): iterable
    {
        yield 'expired 30 seconds ago' => [static fn (array $c): array => [
            ...$c, 'auth_time' => time() - 4000, 'iat' => time() - 3630, 'exp' => time() - 30,
        ]];
        yield 'issued 30 seconds in the future' => [static fn (array $c): array => [...$c, 'iat' => time() + 30]];
        yield 'issued 30 seconds in the future, with nbf' => [static fn (array $c): array => [
            ...$c, 'nbf' => time() - 60, 'iat' => time() + 30,
        ]];
        yield 'signed in 30 seconds in the future' => [static fn (array $c): array => [...$c, 'auth_time' => time() + 30]];
    }

    // ---------------------------------------------------------------------
    // Signature, key and format (the part php-jwt checks)
    // ---------------------------------------------------------------------

    #[DataProvider('tokensWithWrongSignature')]
    public function test_rejects_a_token_whose_signature_does_not_match(Closure $makeToken): void
    {
        $this->fakeGoogle();

        $exception = $this->rejectionOf($makeToken());

        $this->assertInstanceOf(SignatureInvalidException::class, $exception->getPrevious());
    }

    public static function tokensWithWrongSignature(): iterable
    {
        yield 'signed with an unpublished key, under a published key ID' => [
            static fn (): string => self::token(signingKey: 'attacker'),
        ];
        yield 'claims changed after signing' => [static function (): string {
            [$header, , $signature] = explode('.', self::token());
            $forgedClaims = [...self::validClaims(), 'sub' => 'someone-else', 'user_id' => 'someone-else'];

            return $header.'.'.self::base64Url(self::encodeJson($forgedClaims)).'.'.$signature;
        }];
    }

    #[DataProvider('tokensWithoutUsableRs256Signature')]
    public function test_rejects_a_malformed_token_or_one_not_signed_with_rs256_by_a_published_key(Closure $makeToken): void
    {
        $this->fakeGoogle();

        $exception = $this->rejectionOf($makeToken());

        $this->assertStringStartsWith('Token rejected: ', $exception->getMessage());
        $this->assertNotNull($exception->getPrevious(), 'The cause from php-jwt should be kept.');
    }

    public static function tokensWithoutUsableRs256Signature(): iterable
    {
        yield 'unknown key ID' => [static fn (): string => self::token(keyId: 'unknown-key', signingKey: 'attacker')];
        yield 'no key ID' => [static fn (): string => self::token(keyId: null)];
        yield 'RS512 instead of RS256' => [static fn (): string => self::encode(
            ['alg' => 'RS512', 'kid' => self::KEY_ID, 'typ' => 'JWT'],
            self::validClaims(),
            static fn (string $input): string => self::rsaSignature($input, self::keyPair('google')['private'], OPENSSL_ALGO_SHA512),
        )];
        yield 'HS256 with the published certificate as secret' => [static fn (): string => self::encode(
            ['alg' => 'HS256', 'kid' => self::KEY_ID, 'typ' => 'JWT'],
            self::validClaims(),
            static fn (string $input): string => hash_hmac('sha256', $input, self::keyPair('google')['certificate'], true),
        )];
        yield 'unsigned, alg "none"' => [static fn (): string => self::encode(
            ['alg' => 'none', 'kid' => self::KEY_ID, 'typ' => 'JWT'],
            self::validClaims(),
            static fn (): string => '',
        )];
        yield 'signature removed' => [static function (): string {
            [$header, $payload] = explode('.', self::token());

            return $header.'.'.$payload.'.';
        }];
        yield 'only two segments' => [static function (): string {
            [$header, $payload] = explode('.', self::token());

            return $header.'.'.$payload;
        }];
        yield 'empty string' => [static fn (): string => ''];
        yield 'not a JWT' => [static fn (): string => 'not-a-token'];
        yield 'segments that are not base64url JSON' => [static fn (): string => 'abc.def.ghi'];
    }

    #[DataProvider('secondsBeyondLeeway')]
    public function test_rejects_an_expired_token(int $secondsAgo): void
    {
        $this->fakeGoogle();
        $claims = [
            ...self::validClaims(),
            'auth_time' => time() - $secondsAgo - 4000,
            'iat' => time() - $secondsAgo - 3600,
            'exp' => time() - $secondsAgo,
        ];

        $exception = $this->rejectionOf(self::token($claims));

        $this->assertInstanceOf(ExpiredException::class, $exception->getPrevious());
        $this->assertSame('Token rejected: '.$exception->getPrevious()->getMessage(), $exception->getMessage());
    }

    #[DataProvider('secondsBeyondLeeway')]
    public function test_rejects_a_token_issued_in_the_future(int $secondsAhead): void
    {
        $this->fakeGoogle();
        $claims = [...self::validClaims(), 'iat' => time() + $secondsAhead, 'exp' => time() + $secondsAhead + 3600];

        $exception = $this->rejectionOf(self::token($claims));

        $this->assertInstanceOf(BeforeValidException::class, $exception->getPrevious());
    }

    public static function secondsBeyondLeeway(): iterable
    {
        yield 'one hour' => [3600];
        yield '90 seconds, just beyond the leeway' => [90];
    }

    // ---------------------------------------------------------------------
    // Firebase's claim checks (the part the class does itself)
    // ---------------------------------------------------------------------

    #[DataProvider('claimsFailingFirebaseChecks')]
    public function test_rejects_a_correctly_signed_token_whose_claims_fail_firebase_checks(Closure $change, string $expectedMessage): void
    {
        $this->fakeGoogle();

        $exception = $this->rejectionOf(self::token($change(self::validClaims())));

        $this->assertSame($expectedMessage, $exception->getMessage());
    }

    public static function claimsFailingFirebaseChecks(): iterable
    {
        $aud = 'Token is for another project (aud).';
        $iss = 'Token has the wrong issuer (iss).';
        $sub = 'Token has no user ID (sub).';
        $exp = 'Token has no expiry time (exp).';
        $iat = 'Token has no valid issue time (iat).';
        $authTime = 'Token has no valid sign-in time (auth_time).';
        $email = 'Token has no email address.';

        yield 'aud of another project' => [static fn (array $c): array => [...$c, 'aud' => 'another-project'], $aud];
        yield 'aud missing' => [static fn (array $c): array => self::without($c, 'aud'), $aud];
        yield 'aud as a list holding the project' => [static fn (array $c): array => [...$c, 'aud' => [self::PROJECT_ID]], $aud];

        yield 'iss of another project' => [static fn (array $c): array => [...$c, 'iss' => 'https://securetoken.google.com/another-project'], $iss];
        yield 'iss of another Google service' => [static fn (array $c): array => [...$c, 'iss' => 'https://accounts.google.com'], $iss];
        yield 'iss with http' => [static fn (array $c): array => [...$c, 'iss' => 'http://securetoken.google.com/'.self::PROJECT_ID], $iss];
        yield 'iss with trailing slash' => [static fn (array $c): array => [...$c, 'iss' => 'https://securetoken.google.com/'.self::PROJECT_ID.'/'], $iss];
        yield 'iss missing' => [static fn (array $c): array => self::without($c, 'iss'), $iss];

        yield 'sub missing' => [static fn (array $c): array => self::without($c, 'sub'), $sub];
        yield 'sub empty' => [static fn (array $c): array => [...$c, 'sub' => ''], $sub];
        yield 'sub a number' => [static fn (array $c): array => [...$c, 'sub' => 12345], $sub];

        yield 'exp missing' => [static fn (array $c): array => self::without($c, 'exp'), $exp];
        yield 'exp with a fraction' => [static fn (array $c): array => [...$c, 'exp' => time() + 3600.5], $exp];

        yield 'iat missing' => [static fn (array $c): array => self::without($c, 'iat'), $iat];
        yield 'iat with a fraction' => [static fn (array $c): array => [...$c, 'iat' => time() - 59.5], $iat];
        // With nbf present, php-jwt doesn't check iat, so the class must.
        yield 'iat an hour ahead, with nbf' => [static fn (array $c): array => [...$c, 'nbf' => time() - 60, 'iat' => time() + 3600], $iat];
        yield 'iat 90 seconds ahead, with nbf' => [static fn (array $c): array => [...$c, 'nbf' => time() - 60, 'iat' => time() + 90], $iat];

        yield 'auth_time missing' => [static fn (array $c): array => self::without($c, 'auth_time'), $authTime];
        yield 'auth_time as a string' => [static fn (array $c): array => [...$c, 'auth_time' => (string) (time() - 600)], $authTime];
        yield 'auth_time an hour ahead' => [static fn (array $c): array => [...$c, 'auth_time' => time() + 3600], $authTime];
        yield 'auth_time 90 seconds ahead' => [static fn (array $c): array => [...$c, 'auth_time' => time() + 90], $authTime];

        yield 'email missing' => [static fn (array $c): array => self::without($c, 'email'), $email];
        yield 'email empty' => [static fn (array $c): array => [...$c, 'email' => ''], $email];
        yield 'email a list' => [static fn (array $c): array => [...$c, 'email' => [self::EMAIL]], $email];
    }

    // ---------------------------------------------------------------------
    // Configuration
    // ---------------------------------------------------------------------

    #[DataProvider('missingProjectIds')]
    public function test_refuses_to_work_without_a_project_id(?string $projectId): void
    {
        config(['services.firebase.project_id' => $projectId]);
        Http::fake();
        $token = self::token();

        $exception = $this->exceptionFrom(fn () => $this->verifier->verify($token));

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertSame('FIREBASE_PROJECT_ID is not set.', $exception->getMessage());
        Http::assertNothingSent();
    }

    public static function missingProjectIds(): iterable
    {
        yield 'not set' => [null];
        yield 'empty' => [''];
    }

    // ---------------------------------------------------------------------
    // Google's certificates
    // ---------------------------------------------------------------------

    public function test_downloads_the_certificates_from_google(): void
    {
        $this->fakeGoogle();

        $this->verifier->verify(self::token());

        Http::assertSentCount(1);
        Http::assertSent(static fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === self::GOOGLE_CERTIFICATES_URL);
    }

    public function test_reuses_the_downloaded_certificates_for_later_tokens(): void
    {
        $this->fakeGoogle();
        $token = self::token();

        $this->verifier->verify($token);
        $this->verifier->verify($token);
        (new FirebaseTokenVerifier)->verify($token);

        Http::assertSentCount(1);
    }

    #[DataProvider('cacheLifetimes')]
    public function test_keeps_the_certificates_as_long_as_google_allows(?string $cacheControl, int $seconds): void
    {
        // Only Laravel's clock moves; the tokens are checked against the real one.
        $this->freezeTime();
        $this->fakeGoogle(cacheControl: $cacheControl);
        $token = self::token();

        $this->verifier->verify($token);
        $this->travel($seconds - 1)->seconds();
        $this->verifier->verify($token);
        Http::assertSentCount(1);

        $this->travel(2)->seconds();
        $this->verifier->verify($token);
        Http::assertSentCount(2);
    }

    public static function cacheLifetimes(): iterable
    {
        yield "Google's usual header" => [self::GOOGLE_CACHE_CONTROL, 19302];
        yield 'only max-age' => ['max-age=600', 600];
        yield 'header without max-age: 5 minutes' => ['public, must-revalidate', 300];
        yield 'no Cache-Control header: 5 minutes' => [null, 300];
    }

    public function test_reports_an_unreachable_google_as_a_runtime_exception(): void
    {
        Http::fake(['*' => static function (Request $request): never {
            throw new ConnectException('cURL error 28: Connection timed out after 5000 milliseconds', $request->toPsrRequest());
        }]);
        $token = self::token();

        $exception = $this->exceptionFrom(fn () => $this->verifier->verify($token));

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertSame('Could not reach Google for the Firebase certificates.', $exception->getMessage());
        $this->assertInstanceOf(ConnectionException::class, $exception->getPrevious());
    }

    public function test_does_not_keep_a_failed_download_and_tries_again_on_the_next_call(): void
    {
        $headers = ['Cache-Control' => self::GOOGLE_CACHE_CONTROL];
        Http::fake(['*' => Http::sequence()
            ->push(self::publishedCertificates(), 503, $headers)
            ->push(self::publishedCertificates(), 200, $headers)]);
        $token = self::token();

        $exception = $this->exceptionFrom(fn () => $this->verifier->verify($token));
        $identity = $this->verifier->verify($token);

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertSame('Could not load Firebase certificates (HTTP 503).', $exception->getMessage());
        $this->assertSame(self::UID, $identity->uid);
        Http::assertSentCount(2);
    }

    #[DataProvider('unusableAnswers')]
    public function test_neither_uses_nor_keeps_an_unusable_answer_from_google(string $body, int $status): void
    {
        Http::fake(['*' => Http::response($body, $status, ['Cache-Control' => self::GOOGLE_CACHE_CONTROL])]);
        $token = self::token();

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $exception = $this->exceptionFrom(fn () => $this->verifier->verify($token));

            $this->assertInstanceOf(RuntimeException::class, $exception, "Attempt $attempt: ".$exception->getMessage());
            $this->assertStringContainsString('Firebase certificates', $exception->getMessage());
        }

        // Google was asked both times: the broken answer was not cached.
        Http::assertSentCount(2);
    }

    public static function unusableAnswers(): iterable
    {
        $certificate = '"-----BEGIN CERTIFICATE-----\nMIIB\n-----END CERTIFICATE-----\n"';

        yield 'server error' => ['', 500];
        yield 'not found page' => ['<html>Not Found</html>', 404];
        yield 'not JSON' => ['<html>Service temporarily unavailable</html>', 200];
        yield 'empty JSON object' => ['{}', 200];
        yield 'JSON null' => ['null', 200];
        yield 'JSON string' => [$certificate, 200];
        yield 'list without key IDs' => ['['.$certificate.']', 200];
        yield 'certificate is a number' => ['{"key-1": 123}', 200];
        yield 'certificate is empty' => ['{"key-1": ""}', 200];
        yield 'certificate is an object' => ['{"key-1": {"pem": '.$certificate.'}}', 200];
        yield 'one good and one broken entry' => ['{"key-1": '.$certificate.', "key-2": null}', 200];
    }

    // ---------------------------------------------------------------------
    // Added after the measurement, for mutants that survived
    // ---------------------------------------------------------------------

    public function test_accepts_a_token_signed_with_the_second_published_key_right_after_the_download(): void
    {
        $this->fakeGoogle([
            self::KEY_ID => self::keyPair('google')['certificate'],
            self::SECOND_KEY_ID => self::keyPair('second')['certificate'],
        ]);

        // The first call downloads the certificates; none are cached yet.
        $identity = $this->verifier->verify(self::token(keyId: self::SECOND_KEY_ID, signingKey: 'second'));

        $this->assertSame(self::UID, $identity->uid);
    }

    #[DataProvider('timeClaims')]
    public function test_accepts_a_time_exactly_60_seconds_in_the_future(string $claim): void
    {
        $this->fakeGoogle();

        // The verifier reads the real clock, so repeat the check if a new
        // second began in between; the claim was then only 59 seconds ahead.
        do {
            $now = time();
            $identity = $this->verifier->verify(self::token([...self::validClaims(), $claim => $now + 60]));
        } while (time() !== $now);

        $this->assertSame(self::UID, $identity->uid);
    }

    public static function timeClaims(): iterable
    {
        yield 'iat' => ['iat'];
        yield 'auth_time' => ['auth_time'];
    }

    public function test_downloads_the_certificates_again_after_exactly_5_minutes_without_max_age(): void
    {
        $this->freezeTime();
        $this->fakeGoogle(cacheControl: null);
        $token = self::token();

        $this->verifier->verify($token);
        $this->travel(300)->seconds();
        $this->verifier->verify($token);

        Http::assertSentCount(2);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /**
     * Fakes Google's certificate endpoint; by default it publishes the "google" key.
     *
     * @param  array<string, string>|null  $certificates
     */
    private function fakeGoogle(?array $certificates = null, ?string $cacheControl = self::GOOGLE_CACHE_CONTROL): void
    {
        Http::fake(['*' => Http::response(
            $certificates ?? self::publishedCertificates(),
            200,
            $cacheControl === null ? [] : ['Cache-Control' => $cacheControl],
        )]);
    }

    /**
     * @return array<string, string>
     */
    private static function publishedCertificates(): array
    {
        return [self::KEY_ID => self::keyPair('google')['certificate']];
    }

    /**
     * The claims of a real Firebase ID token after an email/password sign-in.
     *
     * @return array<string, mixed>
     */
    private static function validClaims(string $projectId = self::PROJECT_ID): array
    {
        $now = time();

        return [
            'iss' => 'https://securetoken.google.com/'.$projectId,
            'aud' => $projectId,
            'auth_time' => $now - 600,
            'user_id' => self::UID,
            'sub' => self::UID,
            'iat' => $now - 60,
            'exp' => $now + 3540,
            'email' => self::EMAIL,
            'email_verified' => true,
            'firebase' => [
                'identities' => ['email' => [self::EMAIL]],
                'sign_in_provider' => 'password',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $claims
     * @return array<string, mixed>
     */
    private static function without(array $claims, string $name): array
    {
        unset($claims[$name]);

        return $claims;
    }

    /**
     * An RS256 token; by default signed with the published "google" key.
     *
     * @param  array<string, mixed>|null  $claims
     */
    private static function token(?array $claims = null, ?string $keyId = self::KEY_ID, string $signingKey = 'google'): string
    {
        $header = ['alg' => 'RS256', 'kid' => $keyId, 'typ' => 'JWT'];
        if ($keyId === null) {
            unset($header['kid']);
        }
        $privateKey = self::keyPair($signingKey)['private'];

        return self::encode(
            $header,
            $claims ?? self::validClaims(),
            static fn (string $input): string => self::rsaSignature($input, $privateKey, OPENSSL_ALGO_SHA256),
        );
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  array<string, mixed>  $claims
     * @param  Closure(string): string  $sign  returns the raw signature of the signing input
     */
    private static function encode(array $header, array $claims, Closure $sign): string
    {
        $signingInput = self::base64Url(self::encodeJson($header)).'.'.self::base64Url(self::encodeJson($claims));

        return $signingInput.'.'.self::base64Url($sign($signingInput));
    }

    private static function rsaSignature(string $input, string $privateKey, int $algorithm): string
    {
        if (! openssl_sign($input, $signature, $privateKey, $algorithm)) {
            throw new LogicException('Could not sign the test token: '.openssl_error_string());
        }

        return $signature;
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function encodeJson(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    private static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * An RSA key with a self-signed certificate, like those Google publishes.
     *
     * @return array{private: string, certificate: string}
     */
    private static function keyPair(string $name): array
    {
        return self::$keyPairs[$name] ??= self::generateKeyPair();
    }

    /**
     * @return array{private: string, certificate: string}
     */
    private static function generateKeyPair(): array
    {
        $privateKey = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        if ($privateKey === false) {
            throw new LogicException('Could not create a test RSA key: '.openssl_error_string());
        }

        $options = ['digest_alg' => 'sha256'];
        $request = openssl_csr_new(['commonName' => 'securetoken.system.gserviceaccount.com'], $privateKey, $options);
        $certificate = $request === false ? false : openssl_csr_sign($request, null, $privateKey, 1, $options);

        if ($certificate === false
            || ! openssl_x509_export($certificate, $certificatePem)
            || ! openssl_pkey_export($privateKey, $privateKeyPem)) {
            throw new LogicException('Could not create a test certificate: '.openssl_error_string());
        }

        return ['private' => $privateKeyPem, 'certificate' => $certificatePem];
    }

    private function rejectionOf(string $token): InvalidFirebaseToken
    {
        $exception = $this->exceptionFrom(
            fn () => $this->verifier->verify($token),
            'The token was accepted, but should have been rejected.',
        );

        $this->assertInstanceOf(
            InvalidFirebaseToken::class,
            $exception,
            sprintf('Expected InvalidFirebaseToken, got %s: %s', $exception::class, $exception->getMessage()),
        );

        return $exception;
    }

    /**
     * Runs the action and returns what it threw. (PHPUnit's own failures are
     * RuntimeExceptions too, so fail() must stay outside the try block.)
     */
    private function exceptionFrom(Closure $action, string $failureMessage = 'Expected an exception, but none was thrown.'): Throwable
    {
        try {
            $action();
        } catch (Throwable $exception) {
            return $exception;
        }

        $this->fail($failureMessage);
    }
}
