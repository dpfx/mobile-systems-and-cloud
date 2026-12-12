<?php

namespace App\Services;

use App\Exceptions\InvalidFirebaseToken;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Checks a Firebase ID token the way Firebase's docs describe for servers
 * without an Admin SDK ("Verify ID tokens using a third-party JWT library",
 * research.md topic 9, F8). Firebase has no Admin SDK for PHP.
 *
 * A maintained community library can replace this class when needed (review
 * finding U1; facts in research.md topic 9, "PHP libraries checked"):
 * - kreait/firebase-tokens: the token check only, needs just the project ID.
 * - kreait/firebase-php (with kreait/laravel-firebase): a full Admin SDK that
 *   can also check whether a token was revoked, but needs a service-account
 *   key, i.e. one more secret.
 * We keep this class for now: it follows Firebase's checklist exactly, while
 * the token library skips the sub and email checks (we would keep them),
 * trusts two more key URLs and adds dependencies.
 */
class FirebaseTokenVerifier
{
    /**
     * Firebase's public keys for ID tokens, as X.509 certificates keyed by key ID.
     */
    public const CERTIFICATES_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    private const CACHE_KEY = 'firebase-id-token-certificates';

    /**
     * Allowed clock difference between Google's servers and ours, in seconds.
     */
    private const LEEWAY_SECONDS = 60;

    /**
     * Returns who the token belongs to, or throws InvalidFirebaseToken.
     *
     * @throws InvalidFirebaseToken when the token fails a check
     * @throws RuntimeException when the project ID is missing or the keys can't be loaded
     */
    public function verify(string $idToken): FirebaseIdentity
    {
        $projectId = config('services.firebase.project_id');
        if (empty($projectId)) {
            throw new RuntimeException('FIREBASE_PROJECT_ID is not set.');
        }

        // One key per key ID ("kid"). Only RS256 is accepted, as Firebase requires.
        $keys = array_map(fn (string $certificate) => new Key($certificate, 'RS256'), $this->certificates());

        // php-jwt checks the signature with the key named by "kid" and the
        // algorithm. It checks the times only if they are present: "exp" in the
        // future, and "iat" in the past unless the token has "nbf". So the
        // checks below require both (review finding R4).
        // $leeway is a static setting of php-jwt, so it applies to every use of
        // the library in this PHP process; this app uses it only here.
        JWT::$leeway = self::LEEWAY_SECONDS;
        try {
            $claims = JWT::decode($idToken, $keys);
        } catch (Throwable $e) {
            throw new InvalidFirebaseToken('Token rejected: '.$e->getMessage(), previous: $e);
        }

        // The rest of Firebase's checklist, which php-jwt doesn't do.
        if (($claims->aud ?? null) !== $projectId) {
            throw new InvalidFirebaseToken('Token is for another project (aud).');
        }
        if (($claims->iss ?? null) !== 'https://securetoken.google.com/'.$projectId) {
            throw new InvalidFirebaseToken('Token has the wrong issuer (iss).');
        }
        if (! is_string($claims->sub ?? null) || $claims->sub === '') {
            throw new InvalidFirebaseToken('Token has no user ID (sub).');
        }
        if (! is_int($claims->exp ?? null)) {
            // Present means php-jwt has already checked it is in the future.
            throw new InvalidFirebaseToken('Token has no expiry time (exp).');
        }
        if (! is_int($claims->iat ?? null) || $claims->iat > time() + self::LEEWAY_SECONDS) {
            throw new InvalidFirebaseToken('Token has no valid issue time (iat).');
        }
        if (! is_int($claims->auth_time ?? null) || $claims->auth_time > time() + self::LEEWAY_SECONDS) {
            throw new InvalidFirebaseToken('Token has no valid sign-in time (auth_time).');
        }
        if (! is_string($claims->email ?? null) || $claims->email === '') {
            throw new InvalidFirebaseToken('Token has no email address.');
        }

        // Verified only if the claim is exactly true (source F19); a missing
        // or odd value counts as not verified.
        $emailVerified = ($claims->email_verified ?? false) === true;

        return new FirebaseIdentity($claims->sub, $claims->email, $emailVerified, $claims->auth_time);
    }

    /**
     * Firebase's certificates, cached for as long as Google says ("max-age").
     *
     * @return array<string, string>
     */
    private function certificates(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        // A timeout or DNS failure is a ConnectionException, which is not a
        // RuntimeException; turn it into one, so the caller handles every
        // "keys not available" case the same way (review finding R2).
        try {
            $response = Http::timeout(5)->get(self::CERTIFICATES_URL);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach Google for the Firebase certificates.', previous: $e);
        }

        $certificates = $response->json();
        if (! $response->successful() || ! is_array($certificates) || $certificates === []) {
            throw new RuntimeException('Could not load Firebase certificates (HTTP '.$response->status().').');
        }

        // Only cache an answer of the expected shape (key ID => certificate
        // text); a broken answer would otherwise break every sign-in for up to
        // max-age seconds (review finding R7).
        foreach ($certificates as $keyId => $certificate) {
            if (! is_string($keyId) || ! is_string($certificate) || $certificate === '') {
                throw new RuntimeException('Unexpected answer from Google for the Firebase certificates.');
            }
        }

        Cache::put(self::CACHE_KEY, $certificates, $this->maxAge($response->header('Cache-Control')));

        return $certificates;
    }

    /**
     * Reads the lifetime from a header like "public, max-age=19302, must-revalidate".
     * Without one, the keys are kept for 5 minutes.
     */
    private function maxAge(string $cacheControl): int
    {
        return preg_match('/max-age=(\d+)/', $cacheControl, $match) ? (int) $match[1] : 300;
    }
}
