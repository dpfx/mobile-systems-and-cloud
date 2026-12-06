<?php

namespace Tests\Feature;

use App\Exceptions\InvalidFirebaseToken;
use App\Services\FirebaseTokenVerifier;
use Closure;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * The token check (finding S1, research.md topic 9). The tests sign their own
 * tokens with a self-made key and certificate, and Google's certificate URL is
 * faked, so they need neither network nor a Firebase project.
 */
class FirebaseTokenVerifierTest extends TestCase
{
    private const PROJECT_ID = 'demo-project';

    private const KEY_ID = 'test-key';

    /**
     * Created once for all tests, because generating RSA keys is slow.
     *
     * @var array{private: string, certificate: string}|null
     */
    private static ?array $keyPair = null;

    /**
     * What the faked certificate URL answers. Null means the test certificate;
     * a test can set another answer before verifying (a second Http::fake()
     * would not replace the first).
     */
    private ?Closure $googleAnswer = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.firebase.project_id' => self::PROJECT_ID]);

        Http::fake([
            FirebaseTokenVerifier::CERTIFICATES_URL => fn ($request) => $this->googleAnswer
                ? ($this->googleAnswer)($request)
                : Http::response(
                    [self::KEY_ID => self::keyPair()['certificate']],
                    200,
                    ['Cache-Control' => 'public, max-age=3600, must-revalidate'],
                ),
        ]);
    }

    public function test_a_valid_token_returns_the_user_id_email_and_sign_in_time(): void
    {
        $signedIn = time() - 30;
        $identity = $this->verifier()->verify($this->token(['auth_time' => $signedIn]));

        $this->assertSame('firebase-user-1', $identity->uid);
        $this->assertSame('reporter@example.com', $identity->email);
        $this->assertTrue($identity->emailVerified);
        $this->assertSame($signedIn, $identity->authTime);
    }

    public function test_an_unverified_or_odd_email_verified_claim_counts_as_not_verified(): void
    {
        // Not a reason for the verifier to reject the token: LoginController
        // decides what an unverified address may do (it refuses the sign-in).
        foreach ([false, null, 'true', 1] as $value) {
            $identity = $this->verifier()->verify($this->token(['email_verified' => $value]));

            $this->assertFalse($identity->emailVerified, 'email_verified = '.var_export($value, true));
        }
    }

    /**
     * One case per check in Firebase's list that the token must pass.
     *
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function wrongClaims(): array
    {
        return [
            'another project (aud)' => [['aud' => 'other-project']],
            'wrong issuer (iss)' => [['iss' => 'https://securetoken.google.com/other-project']],
            'expired (exp)' => [['exp' => time() - 3600]],
            'no expiry (exp)' => [['exp' => null]],
            'no issue time (iat)' => [['iat' => null]],
            'issued in the future although nbf is set (iat)' => [['iat' => time() + 3600, 'nbf' => time() - 10]],
            'issued in the future (iat)' => [['iat' => time() + 3600]],
            'signed in in the future (auth_time)' => [['auth_time' => time() + 3600]],
            'no sign-in time (auth_time)' => [['auth_time' => null]],
            'no user ID (sub)' => [['sub' => '']],
            'no email' => [['email' => null]],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('wrongClaims')]
    public function test_a_token_with_a_wrong_claim_is_rejected(array $changes): void
    {
        $this->expectException(InvalidFirebaseToken::class);

        $this->verifier()->verify($this->token($changes));
    }

    public function test_a_token_with_an_unknown_key_id_is_rejected(): void
    {
        $this->expectException(InvalidFirebaseToken::class);

        $this->verifier()->verify($this->token(keyId: 'unknown-key'));
    }

    public function test_a_token_signed_with_another_key_is_rejected(): void
    {
        $otherKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($otherKey, $otherPrivatePem);

        $this->expectException(InvalidFirebaseToken::class);

        $this->verifier()->verify($this->token(privateKey: $otherPrivatePem));
    }

    public function test_an_unsigned_token_is_rejected(): void
    {
        // "alg": "none" and an empty signature: the token claims to need no check.
        $header = JWT::urlsafeB64Encode(json_encode(['alg' => 'none', 'typ' => 'JWT', 'kid' => self::KEY_ID]));
        $payload = JWT::urlsafeB64Encode(json_encode($this->claims()));

        $this->expectException(InvalidFirebaseToken::class);

        $this->verifier()->verify($header.'.'.$payload.'.');
    }

    public function test_a_token_without_a_key_id_is_rejected(): void
    {
        $token = JWT::encode($this->claims(), self::keyPair()['private'], 'RS256');

        $this->expectException(InvalidFirebaseToken::class);

        $this->verifier()->verify($token);
    }

    public function test_a_malformed_token_is_rejected(): void
    {
        foreach (['', 'not-a-token', 'a.b', 'a.b.c', str_repeat('x', 100)] as $garbage) {
            try {
                $this->verifier()->verify($garbage);
                $this->fail('Accepted: '.var_export($garbage, true));
            } catch (InvalidFirebaseToken) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_token_with_another_algorithm_is_rejected(): void
    {
        // A known attack: sign with HS256, using the public certificate as the
        // secret. The check must insist on RS256.
        $forged = JWT::encode($this->claims(), self::keyPair()['certificate'], 'HS256', self::KEY_ID);

        $this->expectException(InvalidFirebaseToken::class);

        $this->verifier()->verify($forged);
    }

    public function test_the_certificates_are_downloaded_once_and_cached(): void
    {
        $this->verifier()->verify($this->token());
        $this->verifier()->verify($this->token());

        Http::assertSentCount(1);
    }

    public function test_the_certificates_are_kept_for_max_age_seconds(): void
    {
        // The fake answers with "max-age=3600".
        $this->verifier()->verify($this->token());

        $this->travel(3599)->seconds();
        $this->verifier()->verify($this->token());
        Http::assertSentCount(1);

        $this->travel(2)->seconds();
        $this->verifier()->verify($this->token());
        Http::assertSentCount(2);
    }

    public function test_it_fails_when_the_certificates_cannot_be_loaded(): void
    {
        $this->googleAnswer = fn () => Http::response('', 503);

        $this->expectException(RuntimeException::class);

        $this->verifier()->verify($this->token());
    }

    public function test_it_fails_cleanly_when_google_cannot_be_reached(): void
    {
        // A DNS failure, as Laravel's HTTP client reports it (review finding R2).
        $this->googleAnswer = Http::failedConnection();

        $this->expectException(RuntimeException::class);

        $this->verifier()->verify($this->token());
    }

    public function test_a_malformed_answer_from_google_is_not_cached(): void
    {
        // A key ID with a number instead of a certificate (review finding R7).
        $this->googleAnswer = fn () => Http::response([self::KEY_ID => 123], 200, ['Cache-Control' => 'max-age=3600']);

        foreach ([1, 2] as $attempt) {
            try {
                $this->verifier()->verify($this->token());
                $this->fail('A malformed answer must not be accepted.');
            } catch (RuntimeException) {
                // expected
            }
        }

        // Asked Google twice: the broken answer was not kept in the cache.
        Http::assertSentCount(2);
    }

    public function test_it_fails_when_the_project_id_is_missing(): void
    {
        config(['services.firebase.project_id' => null]);

        $this->expectException(RuntimeException::class);

        $this->verifier()->verify($this->token());
    }

    private function verifier(): FirebaseTokenVerifier
    {
        return app(FirebaseTokenVerifier::class);
    }

    /**
     * The claims of a valid Firebase ID token, with optional changes.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function claims(array $changes = []): array
    {
        $now = time();

        return array_merge([
            'iss' => 'https://securetoken.google.com/'.self::PROJECT_ID,
            'aud' => self::PROJECT_ID,
            'sub' => 'firebase-user-1',
            'iat' => $now - 10,
            'exp' => $now + 3600,
            'auth_time' => $now - 10,
            'email' => 'reporter@example.com',
            'email_verified' => true,
        ], $changes);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function token(array $changes = [], string $keyId = self::KEY_ID, ?string $privateKey = null): string
    {
        return JWT::encode($this->claims($changes), $privateKey ?? self::keyPair()['private'], 'RS256', $keyId);
    }

    /**
     * A private key plus a self-signed X.509 certificate for it, the format in
     * which Google publishes Firebase's keys.
     *
     * @return array{private: string, certificate: string}
     */
    private static function keyPair(): array
    {
        if (self::$keyPair === null) {
            $privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
            $request = openssl_csr_new(['commonName' => 'test'], $privateKey);
            $certificate = openssl_csr_sign($request, null, $privateKey, 1);

            openssl_pkey_export($privateKey, $privatePem);
            openssl_x509_export($certificate, $certificatePem);

            self::$keyPair = ['private' => $privatePem, 'certificate' => $certificatePem];
        }

        return self::$keyPair;
    }
}
