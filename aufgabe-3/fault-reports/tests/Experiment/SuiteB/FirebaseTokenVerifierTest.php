<?php

declare(strict_types=1);

namespace Tests\Experiment\SuiteB;

use App\Exceptions\InvalidFirebaseToken;
use App\Services\FirebaseIdentity;
use App\Services\FirebaseTokenVerifier;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * Unit tests for FirebaseTokenVerifier, written against its specification only.
 *
 * The tests create their own RSA keys and self-signed X.509 certificates, serve
 * them through Http::fake() in place of Firebase's certificate endpoint, and
 * build every ID token by hand (header, payload, signature) so that each test
 * can change exactly one thing about an otherwise valid token.
 *
 * Time-related tests use the real clock with a margin of 30 seconds on either
 * side of the 60-second leeway, so they don't depend on whether the class
 * reads the time through time() or Carbon. Only the caching tests move the
 * clock (with travel()), and their tokens stay valid under both clocks.
 */
final class FirebaseTokenVerifierTest extends TestCase
{
    private const PROJECT_ID = 'suite-b-demo-project';

    private const UID = 'Xq3vR9mT2kLp8sW1nZ4yB6cD7eF0';

    private const EMAIL = 'jane.doe@example.com';

    /** Two keys that Firebase lists, and one that an attacker controls. */
    private const KEY_A = 'A';

    private const KEY_B = 'B';

    private const KEY_UNLISTED = 'unlisted';

    private const KEY_IDS = [
        self::KEY_A => '8d9f2c4b7a1e3f5d6c8b0a2e4f6d8c0b2a4e6f81',
        self::KEY_B => '3b5d7f9a1c2e4b6d8f0a1c3e5b7d9f1a3c5e7b92',
        self::KEY_UNLISTED => 'f0e1d2c3b4a5968778695a4b3c2d1e0f9e8d7c6b',
    ];

    /** @var array<string, array{private: string, certificate: string}> */
    private static array $keyPairs = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.firebase.project_id' => self::PROJECT_ID]);
        Http::preventStrayRequests();
    }

    // ------------------------------------------------------------------
    // The result of a valid token
    // ------------------------------------------------------------------

    public function test_returns_the_identity_of_a_valid_token(): void
    {
        $this->fakeCertificates();
        $claims = $this->validClaims();

        $identity = $this->verify($this->sign($claims));

        $this->assertInstanceOf(FirebaseIdentity::class, $identity);
        $this->assertSame(self::UID, $identity->uid);
        $this->assertSame(self::EMAIL, $identity->email);
        $this->assertTrue($identity->emailVerified);
        $this->assertSame($claims['auth_time'], $identity->authTime);
    }

    public function test_accepts_a_token_signed_with_any_of_the_listed_keys(): void
    {
        $this->fakeCertificates([self::KEY_A, self::KEY_B]);

        $identity = $this->verify($this->sign($this->validClaims(), self::KEY_B));

        $this->assertSame(self::UID, $identity->uid);
    }

    public function test_uses_the_configured_project_id(): void
    {
        config(['services.firebase.project_id' => 'another-firebase-project']);
        $this->fakeCertificates();
        $claims = array_replace($this->validClaims(), [
            'aud' => 'another-firebase-project',
            'iss' => 'https://securetoken.google.com/another-firebase-project',
        ]);

        $identity = $this->verify($this->sign($claims));

        $this->assertSame(self::UID, $identity->uid);
    }

    /** @return array<string, array{mixed, bool}> */
    public static function emailVerifiedClaims(): array
    {
        return [
            'boolean true' => [true, true],
            'boolean false' => [false, false],
            'string "true"' => ['true', false],
            'string "1"' => ['1', false],
            'integer 1' => [1, false],
            'null' => [null, false],
        ];
    }

    #[DataProvider('emailVerifiedClaims')]
    public function test_email_verified_is_true_only_if_the_claim_is_boolean_true(mixed $claim, bool $expected): void
    {
        $this->fakeCertificates();
        $claims = array_replace($this->validClaims(), ['email_verified' => $claim]);

        $identity = $this->verify($this->sign($claims));

        $this->assertSame($expected, $identity->emailVerified);
        $this->assertSame(self::EMAIL, $identity->email);
    }

    public function test_email_verified_is_false_if_the_claim_is_missing(): void
    {
        $this->fakeCertificates();
        $claims = $this->validClaims();
        unset($claims['email_verified']);

        $identity = $this->verify($this->sign($claims));

        $this->assertFalse($identity->emailVerified);
        $this->assertSame(self::EMAIL, $identity->email);
    }

    public function test_downloads_the_certificates_from_firebases_url(): void
    {
        $this->assertSame(
            'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com',
            FirebaseTokenVerifier::CERTIFICATES_URL,
        );
        $this->fakeCertificates();

        $this->verify($this->sign($this->validClaims()));

        Http::assertSent(static fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === FirebaseTokenVerifier::CERTIFICATES_URL);
    }

    // ------------------------------------------------------------------
    // Header: alg and kid
    // ------------------------------------------------------------------

    public function test_rejects_a_token_whose_key_id_is_not_listed(): void
    {
        $this->fakeCertificates([self::KEY_A, self::KEY_B]);

        $this->assertRejected($this->sign($this->validClaims(), self::KEY_UNLISTED));
    }

    public function test_rejects_a_token_without_key_id(): void
    {
        $this->fakeCertificates();

        $this->assertRejected($this->sign($this->validClaims(), self::KEY_A, ['kid' => null]));
    }

    /** @return array<string, array{string, int}> */
    public static function otherRsaAlgorithms(): array
    {
        return [
            'RS384' => ['RS384', OPENSSL_ALGO_SHA384],
            'RS512' => ['RS512', OPENSSL_ALGO_SHA512],
            'lower-case rs256' => ['rs256', OPENSSL_ALGO_SHA256],
        ];
    }

    /** The signature is made with the right key, only the algorithm differs. */
    #[DataProvider('otherRsaAlgorithms')]
    public function test_rejects_a_token_whose_algorithm_is_not_rs256(string $alg, int $opensslAlgorithm): void
    {
        $this->fakeCertificates();
        $input = $this->signingInput($this->header(self::KEY_A, ['alg' => $alg]), $this->validClaims());

        $this->assertRejected($input.'.'.$this->rsaSignature($input, self::KEY_A, $opensslAlgorithm));
    }

    /** The classic algorithm confusion: HMAC with the public certificate as the secret. */
    public function test_rejects_an_hs256_token_whose_secret_is_the_public_certificate(): void
    {
        $this->fakeCertificates();
        $input = $this->signingInput($this->header(self::KEY_A, ['alg' => 'HS256']), $this->validClaims());
        $signature = hash_hmac('sha256', $input, self::keyPair(self::KEY_A)['certificate'], true);

        $this->assertRejected($input.'.'.self::base64Url($signature));
    }

    public function test_rejects_an_unsigned_token_with_algorithm_none(): void
    {
        $this->fakeCertificates();
        $input = $this->signingInput($this->header(self::KEY_A, ['alg' => 'none']), $this->validClaims());

        $this->assertRejected($input.'.');
    }

    // ------------------------------------------------------------------
    // Signature
    // ------------------------------------------------------------------

    public function test_rejects_a_token_signed_with_an_unlisted_key(): void
    {
        $this->fakeCertificates();

        $this->assertRejected(
            $this->sign($this->validClaims(), self::KEY_UNLISTED, ['kid' => self::KEY_IDS[self::KEY_A]]),
        );
    }

    public function test_rejects_a_token_signed_with_the_key_of_another_key_id(): void
    {
        $this->fakeCertificates([self::KEY_A, self::KEY_B]);

        $this->assertRejected(
            $this->sign($this->validClaims(), self::KEY_B, ['kid' => self::KEY_IDS[self::KEY_A]]),
        );
    }

    public function test_rejects_a_token_whose_payload_was_changed_after_signing(): void
    {
        $this->fakeCertificates();
        [$header, , $signature] = explode('.', $this->sign($this->validClaims()));
        $forgedClaims = array_replace($this->validClaims(), [
            'sub' => 'attacker-uid',
            'user_id' => 'attacker-uid',
            'email' => 'attacker@example.com',
        ]);

        $this->assertRejected($header.'.'.self::base64Url(self::encodeJson($forgedClaims)).'.'.$signature);
    }

    public function test_rejects_a_correctly_signed_token_whose_payload_is_not_json(): void
    {
        $this->fakeCertificates();
        $input = $this->signingInput($this->header(), 'this is not JSON');

        $this->assertRejected($input.'.'.$this->rsaSignature($input, self::KEY_A));
    }

    /** @return array<string, array{\Closure(list<string>): string}> */
    public static function brokenVariantsOfAValidToken(): array
    {
        return [
            'signature removed' => [static fn (array $s): string => $s[0].'.'.$s[1].'.'],
            'signature segment missing' => [static fn (array $s): string => $s[0].'.'.$s[1]],
            'extra segment' => [static fn (array $s): string => implode('.', $s).'.'.$s[2]],
            'random signature' => [static fn (array $s): string => $s[0].'.'.$s[1].'.'.self::base64Url(random_bytes(256))],
            'header and payload swapped' => [static fn (array $s): string => $s[1].'.'.$s[0].'.'.$s[2]],
        ];
    }

    #[DataProvider('brokenVariantsOfAValidToken')]
    public function test_rejects_a_broken_variant_of_a_valid_token(\Closure $break): void
    {
        $this->fakeCertificates();
        $segments = explode('.', $this->sign($this->validClaims()));

        $this->assertRejected($break($segments));
    }

    /** @return array<string, array{string}> */
    public static function malformedTokens(): array
    {
        return [
            'empty string' => [''],
            'no dots' => ['not-a-token'],
            'two segments' => ['abc.def'],
            'three garbage segments' => ['abc.def.ghi'],
            'only dots' => ['..'],
            'header is not JSON' => [self::base64Url('not json').'.'.self::base64Url('{}').'.'.self::base64Url('sig')],
        ];
    }

    #[DataProvider('malformedTokens')]
    public function test_rejects_a_malformed_token(string $token): void
    {
        $this->fakeCertificates();

        $this->assertRejected($token);
    }

    // ------------------------------------------------------------------
    // Payload: exp, iat and auth_time, with 60 seconds of leeway
    // ------------------------------------------------------------------

    /** @return array<string, array{int}> */
    public static function expiryOffsetsBeyondLeeway(): array
    {
        return [
            '90 seconds ago' => [-90],
            'a day ago' => [-86400],
        ];
    }

    #[DataProvider('expiryOffsetsBeyondLeeway')]
    public function test_rejects_a_token_that_expired_more_than60_seconds_ago(int $offset): void
    {
        $this->fakeCertificates();
        $exp = time() + $offset;
        $claims = array_replace($this->validClaims(), [
            'exp' => $exp,
            'iat' => $exp - 3600,
            'auth_time' => $exp - 3900,
        ]);

        $this->assertRejected($this->sign($claims));
    }

    public function test_accepts_a_token_that_expired_less_than60_seconds_ago(): void
    {
        $this->fakeCertificates();
        $exp = time() - 30;
        $claims = array_replace($this->validClaims(), [
            'exp' => $exp,
            'iat' => $exp - 3600,
            'auth_time' => $exp - 3900,
        ]);

        $identity = $this->verify($this->sign($claims));

        $this->assertSame(self::UID, $identity->uid);
    }

    /** @return array<string, array{int}> */
    public static function futureOffsetsBeyondLeeway(): array
    {
        return [
            '90 seconds ahead' => [90],
            'an hour ahead' => [3600],
        ];
    }

    #[DataProvider('futureOffsetsBeyondLeeway')]
    public function test_rejects_a_token_issued_more_than60_seconds_in_the_future(int $offset): void
    {
        $this->fakeCertificates();
        $iat = time() + $offset;
        $claims = array_replace($this->validClaims(), ['iat' => $iat, 'exp' => $iat + 3600]);

        $this->assertRejected($this->sign($claims));
    }

    public function test_accepts_a_token_issued_less_than60_seconds_in_the_future(): void
    {
        $this->fakeCertificates();
        $iat = time() + 30;
        $claims = array_replace($this->validClaims(), ['iat' => $iat, 'exp' => $iat + 3600]);

        $identity = $this->verify($this->sign($claims));

        $this->assertSame(self::UID, $identity->uid);
    }

    #[DataProvider('futureOffsetsBeyondLeeway')]
    public function test_rejects_a_token_whose_auth_time_is_more_than60_seconds_in_the_future(int $offset): void
    {
        $this->fakeCertificates();
        $claims = array_replace($this->validClaims(), ['auth_time' => time() + $offset]);

        $this->assertRejected($this->sign($claims));
    }

    public function test_accepts_a_token_whose_auth_time_is_less_than60_seconds_in_the_future(): void
    {
        $this->fakeCertificates();
        $authTime = time() + 30;
        $claims = array_replace($this->validClaims(), ['auth_time' => $authTime]);

        $identity = $this->verify($this->sign($claims));

        $this->assertSame($authTime, $identity->authTime);
    }

    // ------------------------------------------------------------------
    // Payload: aud, iss, sub, email and required claims
    // ------------------------------------------------------------------

    /** @return array<string, array{string}> */
    public static function wrongAudiences(): array
    {
        return [
            'another project' => ['other-project'],
            'empty string' => [''],
            'different case' => [strtoupper(self::PROJECT_ID)],
            'project ID with a suffix' => [self::PROJECT_ID.'-staging'],
            'the issuer instead of the project ID' => ['https://securetoken.google.com/'.self::PROJECT_ID],
        ];
    }

    #[DataProvider('wrongAudiences')]
    public function test_rejects_a_token_with_the_wrong_audience(string $aud): void
    {
        $this->fakeCertificates();
        $claims = array_replace($this->validClaims(), ['aud' => $aud]);

        $this->assertRejected($this->sign($claims));
    }

    /** @return array<string, array{string}> */
    public static function wrongIssuers(): array
    {
        return [
            'another project' => ['https://securetoken.google.com/other-project'],
            'no project' => ['https://securetoken.google.com/'],
            'trailing slash' => ['https://securetoken.google.com/'.self::PROJECT_ID.'/'],
            'http instead of https' => ['http://securetoken.google.com/'.self::PROJECT_ID],
            'another host' => ['https://securetoken.google.com.evil.example/'.self::PROJECT_ID],
            'only the project ID' => [self::PROJECT_ID],
            'Google accounts' => ['https://accounts.google.com'],
            'empty string' => [''],
        ];
    }

    #[DataProvider('wrongIssuers')]
    public function test_rejects_a_token_with_the_wrong_issuer(string $iss): void
    {
        $this->fakeCertificates();
        $claims = array_replace($this->validClaims(), ['iss' => $iss]);

        $this->assertRejected($this->sign($claims));
    }

    public function test_rejects_a_token_issued_for_another_project(): void
    {
        $this->fakeCertificates();
        $claims = array_replace($this->validClaims(), [
            'aud' => 'other-project',
            'iss' => 'https://securetoken.google.com/other-project',
        ]);

        $this->assertRejected($this->sign($claims));
    }

    /** @return array<string, array{mixed}> */
    public static function invalidSubjects(): array
    {
        return [
            'empty string' => [''],
            'integer' => [12345],
            'null' => [null],
        ];
    }

    #[DataProvider('invalidSubjects')]
    public function test_rejects_a_token_whose_subject_is_not_a_non_empty_string(mixed $sub): void
    {
        $this->fakeCertificates();
        $claims = array_replace($this->validClaims(), ['sub' => $sub]);

        $this->assertRejected($this->sign($claims));
    }

    /** @return array<string, array{mixed}> */
    public static function invalidEmails(): array
    {
        return [
            'empty string' => [''],
            'integer' => [12345],
            'boolean' => [true],
            'null' => [null],
            'array' => [[self::EMAIL]],
        ];
    }

    #[DataProvider('invalidEmails')]
    public function test_rejects_a_token_whose_email_is_not_a_non_empty_string(mixed $email): void
    {
        $this->fakeCertificates();
        $claims = array_replace($this->validClaims(), ['email' => $email]);

        $this->assertRejected($this->sign($claims));
    }

    /** @return array<string, array{string}> */
    public static function requiredClaims(): array
    {
        return [
            'exp' => ['exp'],
            'iat' => ['iat'],
            'aud' => ['aud'],
            'iss' => ['iss'],
            'sub' => ['sub'],
            'auth_time' => ['auth_time'],
            'email' => ['email'],
        ];
    }

    #[DataProvider('requiredClaims')]
    public function test_rejects_a_token_without_a_required_claim(string $claim): void
    {
        $this->fakeCertificates();
        $claims = $this->validClaims();
        unset($claims[$claim]);

        $this->assertRejected($this->sign($claims));
    }

    // ------------------------------------------------------------------
    // RuntimeException: missing project ID, certificates that can't be loaded
    // ------------------------------------------------------------------

    public function test_throws_a_runtime_exception_if_the_project_id_is_missing(): void
    {
        $this->fakeCertificates();
        $token = $this->sign($this->validClaims());
        config(['services.firebase.project_id' => null]);

        $this->assertThrowsRuntimeException($token);
    }

    /** @return array<string, array{int}> */
    public static function failingStatusCodes(): array
    {
        return [
            '404 Not Found' => [404],
            '500 Internal Server Error' => [500],
            '503 Service Unavailable' => [503],
        ];
    }

    #[DataProvider('failingStatusCodes')]
    public function test_throws_a_runtime_exception_if_the_certificate_request_fails(int $status): void
    {
        Http::fake([self::certificatesUrlPattern() => Http::response('Something went wrong', $status)]);

        $this->assertThrowsRuntimeException($this->sign($this->validClaims()));
        Http::assertSent(static fn (Request $request): bool => $request->url() === FirebaseTokenVerifier::CERTIFICATES_URL);
    }

    public function test_throws_a_runtime_exception_if_the_certificate_server_cannot_be_reached(): void
    {
        Http::fake([
            self::certificatesUrlPattern() => static fn (Request $request) => throw new ConnectException(
                'cURL error 7: Failed to connect to www.googleapis.com port 443',
                $request->toPsrRequest(),
            ),
        ]);

        $this->assertThrowsRuntimeException($this->sign($this->validClaims()));
    }

    public function test_throws_a_runtime_exception_if_the_certificate_response_is_not_json(): void
    {
        Http::fake([
            self::certificatesUrlPattern() => Http::response(
                '<html><body>Bad gateway</body></html>',
                200,
                ['Content-Type' => 'text/html', 'Cache-Control' => 'public, max-age=3600'],
            ),
        ]);

        $this->assertThrowsRuntimeException($this->sign($this->validClaims()));
        Http::assertSent(static fn (Request $request): bool => $request->url() === FirebaseTokenVerifier::CERTIFICATES_URL);
    }

    // ------------------------------------------------------------------
    // Caching the certificates for max-age seconds
    // ------------------------------------------------------------------

    /** @return array<string, array{int}> */
    public static function maxAges(): array
    {
        return [
            '10 minutes' => [600],
            '6 hours' => [21600],
        ];
    }

    #[DataProvider('maxAges')]
    public function test_downloads_the_certificates_again_only_after_max_age_has_passed(int $maxAge): void
    {
        $this->fakeCertificates([self::KEY_A, self::KEY_B], $maxAge);
        // Valid before and after the clock is moved, whichever clock the class reads.
        $token = $this->sign(array_replace($this->validClaims(), ['exp' => time() + $maxAge + 3600]));

        $this->verify($token);
        Http::assertSentCount(1);

        $this->travel(intdiv($maxAge, 2))->seconds();
        $this->verify($token);
        Http::assertSentCount(1);

        $this->travel(intdiv($maxAge, 2) + 1)->seconds();
        $this->verify($token);
        Http::assertSentCount(2);
    }

    public function test_uses_the_new_certificates_after_max_age_has_passed(): void
    {
        $headers = $this->certificateHeaders(600);
        Http::fake([
            self::certificatesUrlPattern() => Http::sequence()
                ->push($this->certificateList([self::KEY_A]), 200, $headers)
                ->push($this->certificateList([self::KEY_B]), 200, $headers)
                ->whenEmpty(Http::response($this->certificateList([self::KEY_B]), 200, $headers)),
        ]);
        $claims = array_replace($this->validClaims(), ['exp' => time() + 7200]);

        $this->verify($this->sign($claims, self::KEY_A));
        $this->travel(601)->seconds();
        $identity = $this->verify($this->sign($claims, self::KEY_B));

        $this->assertSame(self::UID, $identity->uid);
        Http::assertSentCount(2);
    }

    // ------------------------------------------------------------------
    // Added after the measurement, for mutants that survived
    // ------------------------------------------------------------------

    public function test_accepts_a_token_signed_with_another_listed_key_when_the_certificates_come_from_the_cache(): void
    {
        $this->fakeCertificates([self::KEY_A, self::KEY_B]);

        $this->verify($this->sign($this->validClaims(), self::KEY_A));
        $identity = $this->verify($this->sign($this->validClaims(), self::KEY_B));

        $this->assertSame(self::UID, $identity->uid);
        Http::assertSentCount(1);
    }

    /** @return array<string, array{string}> */
    public static function timeClaims(): array
    {
        return ['iat' => ['iat'], 'auth_time' => ['auth_time']];
    }

    #[DataProvider('timeClaims')]
    public function test_accepts_a_time_exactly_60_seconds_in_the_future(string $claim): void
    {
        $this->fakeCertificates();

        // Repeated if a new second began in between: the claim was then only
        // 59 seconds ahead when the class looked at the clock.
        do {
            $now = time();
            $identity = $this->verify($this->sign(array_replace($this->validClaims(), [$claim => $now + 60])));
        } while (time() !== $now);

        $this->assertSame(self::UID, $identity->uid);
    }

    /** @return array<string, array{array<mixed>}> */
    public static function malformedCertificateLists(): array
    {
        return [
            'a certificate is a number' => [['some-key' => 123]],
            'a certificate is empty' => [['some-key' => '']],
            'a list without key IDs' => [['some certificate']],
        ];
    }

    #[DataProvider('malformedCertificateLists')]
    public function test_throws_a_runtime_exception_for_a_malformed_certificate_list_and_recovers(array $malformed): void
    {
        $headers = $this->certificateHeaders(3600);
        Http::fake([
            self::certificatesUrlPattern() => Http::sequence()
                ->push($malformed, 200, $headers)
                ->push($this->certificateList([self::KEY_A]), 200, $headers),
        ]);
        $token = $this->sign($this->validClaims());

        $this->assertThrowsRuntimeException($token);

        // The malformed answer wasn't kept: the next sign-in works.
        $this->assertSame(self::UID, $this->verify($token)->uid);
    }

    public function test_reuses_the_certificates_for_a_while_if_the_answer_has_no_max_age(): void
    {
        Http::fake([self::certificatesUrlPattern() => Http::response($this->certificateList([self::KEY_A]))]);
        $token = $this->sign(array_replace($this->validClaims(), ['exp' => time() + 7200]));

        $this->verify($token);
        $this->travel(1)->minutes();
        $this->verify($token);
        Http::assertSentCount(1);

        $this->travel(1)->hours();
        $this->verify($token);
        Http::assertSentCount(2);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** A fresh instance from the container for every call, as the application gets it. */
    private function verify(string $token): FirebaseIdentity
    {
        return app(FirebaseTokenVerifier::class)->verify($token);
    }

    private function assertRejected(string $token): void
    {
        try {
            $identity = $this->verify($token);
        } catch (Throwable $e) {
            $this->assertInstanceOf(
                InvalidFirebaseToken::class,
                $e,
                sprintf('verify() threw %s ("%s") instead of InvalidFirebaseToken.', $e::class, $e->getMessage()),
            );

            return;
        }

        $this->fail(sprintf('verify() accepted the token (uid "%s") instead of throwing InvalidFirebaseToken.', $identity->uid));
    }

    private function assertThrowsRuntimeException(string $token): void
    {
        try {
            $this->verify($token);
        } catch (Throwable $e) {
            $message = sprintf('verify() threw %s ("%s") instead of a RuntimeException.', $e::class, $e->getMessage());
            $this->assertInstanceOf(RuntimeException::class, $e, $message);
            $this->assertNotInstanceOf(InvalidFirebaseToken::class, $e, $message);

            return;
        }

        $this->fail('verify() returned an identity instead of throwing a RuntimeException.');
    }

    /** The payload of a token that passes every check. */
    private function validClaims(): array
    {
        $now = time();

        return [
            'iss' => 'https://securetoken.google.com/'.self::PROJECT_ID,
            'aud' => self::PROJECT_ID,
            'auth_time' => $now - 300,
            'user_id' => self::UID,
            'sub' => self::UID,
            'iat' => $now - 10,
            'exp' => $now - 10 + 3600,
            'email' => self::EMAIL,
            'email_verified' => true,
            'firebase' => [
                'identities' => ['email' => [self::EMAIL]],
                'sign_in_provider' => 'password',
            ],
        ];
    }

    /** Header for a token signed with $key; an override of null removes the field. */
    private function header(string $key = self::KEY_A, array $overrides = []): array
    {
        $header = array_replace(['alg' => 'RS256', 'kid' => self::KEY_IDS[$key], 'typ' => 'JWT'], $overrides);

        return array_filter($header, static fn (mixed $value): bool => $value !== null);
    }

    /** An RS256 token with exactly these claims, signed with $key (kid of $key unless overridden). */
    private function sign(array $claims, string $key = self::KEY_A, array $headerOverrides = []): string
    {
        $input = $this->signingInput($this->header($key, $headerOverrides), $claims);

        return $input.'.'.$this->rsaSignature($input, $key);
    }

    /** @param array<string, mixed>|string $payload claims, or a raw (possibly broken) payload */
    private function signingInput(array $header, array|string $payload): string
    {
        $payloadJson = is_array($payload) ? self::encodeJson($payload) : $payload;

        return self::base64Url(self::encodeJson($header)).'.'.self::base64Url($payloadJson);
    }

    private function rsaSignature(string $input, string $key, int $algorithm = OPENSSL_ALGO_SHA256): string
    {
        if (! openssl_sign($input, $signature, self::keyPair($key)['private'], $algorithm)) {
            throw new LogicException('Test setup: could not sign the token: '.openssl_error_string());
        }

        return self::base64Url($signature);
    }

    /** Serves the certificates of the given keys at CERTIFICATES_URL. */
    private function fakeCertificates(array $keys = [self::KEY_A, self::KEY_B], int $maxAge = 3600): void
    {
        Http::fake([
            self::certificatesUrlPattern() => Http::response(
                $this->certificateList($keys),
                200,
                $this->certificateHeaders($maxAge),
            ),
        ]);
    }

    /** @return array<string, string> key ID => PEM certificate, like Firebase's endpoint */
    private function certificateList(array $keys): array
    {
        $list = [];
        foreach ($keys as $key) {
            $list[self::KEY_IDS[$key]] = self::keyPair($key)['certificate'];
        }

        return $list;
    }

    private function certificateHeaders(int $maxAge): array
    {
        return [
            'Cache-Control' => "public, max-age={$maxAge}, must-revalidate, no-transform",
            'Content-Type' => 'application/json; charset=UTF-8',
        ];
    }

    private static function certificatesUrlPattern(): string
    {
        return FirebaseTokenVerifier::CERTIFICATES_URL.'*';
    }

    /** @return array{private: string, certificate: string} */
    private static function keyPair(string $key): array
    {
        return self::$keyPairs[$key] ??= self::generateKeyPair();
    }

    /** @return array{private: string, certificate: string} */
    private static function generateKeyPair(): array
    {
        $privateKey = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'private_key_bits' => 2048,
        ]);
        if ($privateKey === false) {
            throw new LogicException('Test setup: could not generate an RSA key: '.openssl_error_string());
        }

        $csr = openssl_csr_new(['commonName' => 'securetoken.system.gserviceaccount.com'], $privateKey, ['digest_alg' => 'sha256']);
        $certificate = ! $csr instanceof \OpenSSLCertificateSigningRequest ? false : openssl_csr_sign($csr, null, $privateKey, 365, ['digest_alg' => 'sha256'], random_int(1, PHP_INT_MAX));
        if ($certificate === false
            || ! openssl_x509_export($certificate, $certificatePem)
            || ! openssl_pkey_export($privateKey, $privatePem)) {
            throw new LogicException('Test setup: could not create a certificate: '.openssl_error_string());
        }

        return ['private' => $privatePem, 'certificate' => $certificatePem];
    }

    private static function encodeJson(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
