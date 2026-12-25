# Specification of `FirebaseTokenVerifier`

The input for Suite B of the experiment (Task 3, Part C, decision 8.5). Every statement names its source:

- **[F8]** Firebase's documentation, "Verify ID tokens using a third-party JWT library", https://firebase.google.com/docs/auth/admin/verify-id-tokens (read 2026-12-20), quoted verbatim.
- **[Contract]** The public interface of the three classes: their public members, types and doc comments.
- **[App]** Rules of this application that are not in Firebase's checklist. Each one names where it comes from.

## 1. Purpose

After a sign-in with Firebase Authentication, the browser sends the user's Firebase ID token to the application's server. The server checks the token itself before it trusts it: "If your backend is in a language not supported by the Firebase Admin SDK, you can still verify ID tokens." [F8]

## 2. Interface [Contract]

```php
namespace App\Services;

class FirebaseTokenVerifier
{
    /**
     * Firebase's public keys for ID tokens, as X.509 certificates keyed by key ID.
     */
    public const CERTIFICATES_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    /**
     * Returns who the token belongs to, or throws InvalidFirebaseToken.
     *
     * @throws InvalidFirebaseToken when the token fails a check
     * @throws RuntimeException when the project ID is missing or the keys can't be loaded
     */
    public function verify(string $idToken): FirebaseIdentity;
}
```

```php
namespace App\Services;

/**
 * Who a valid Firebase ID token belongs to, whether Firebase confirmed that
 * this person controls the email address, and when they signed in.
 */
final readonly class FirebaseIdentity
{
    public function __construct(
        public string $uid,
        public string $email,
        public bool $emailVerified,
        // The time of the sign-in with Firebase (the token's "auth_time"
        // claim), in seconds since 1970 like PHP's time().
        public int $authTime,
    ) {}
}
```

```php
namespace App\Exceptions;

use Exception;

/**
 * The ID token failed one of Firebase's checks (expired, wrong project, bad
 * signature, …). Expected when someone sends a forged or old token, so it is
 * logged as a warning, not as an error.
 */
class InvalidFirebaseToken extends Exception {}
```

- `FirebaseTokenVerifier` has no constructor parameters; the application gets it from Laravel's service container, e.g. `app(FirebaseTokenVerifier::class)`. [Contract: the class declares no constructor]

## 3. How the class gets its inputs [App]

These are not requirements but facts about the application that a test needs. They come from the code.

- The Firebase project ID is the configuration value `services.firebase.project_id` (set from the environment variable `FIREBASE_PROJECT_ID` in `config/services.php`).
- The class downloads the certificates from `CERTIFICATES_URL` with Laravel's HTTP client (the `Http` facade) and keeps them in Laravel's cache (the `Cache` facade).

## 4. Firebase's checklist [F8, verbatim]

"Verify the ID token's header conforms to the following constraints:"

| Claim | Constraint |
|---|---|
| `alg` (Algorithm) | "RS256" |
| `kid` (Key ID) | "Must correspond to one of the public keys listed at https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com" |

"Verify the ID token's payload conforms to the following constraints:"

| Claim | Constraint |
|---|---|
| `exp` (Expiration time) | "Must be in the future. The time is measured in seconds since the UNIX epoch." |
| `iat` (Issued-at time) | "Must be in the past. The time is measured in seconds since the UNIX epoch." |
| `aud` (Audience) | "Must be your Firebase project ID, the unique identifier for your Firebase project, which can be found in the URL of that project's console." |
| `iss` (Issuer) | "Must be "https://securetoken.google.com/<projectId>", where <projectId> is the same project ID used for aud above." |
| `sub` (Subject) | "Must be a non-empty string and must be the uid of the user or device." |
| `auth_time` (Authentication time) | "Must be in the past. The time when the user authenticated." |

"Finally, ensure that the ID token was signed by the private key corresponding to the token's kid claim. Grab the public key from https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com and use a JWT library to verify the signature. Use the value of max-age in the Cache-Control header of the response from that endpoint to know when to refresh the public keys."

"If all the above verifications are successful, you can use the subject (sub) of the ID token as the uid of the corresponding user or device."

## 5. The application's own rules [App]

1. **Clock leeway.** The time checks allow 60 seconds of difference between Google's clock and the server's: a token still counts as not expired for 60 seconds after `exp`, and `iat` and `auth_time` may lie up to 60 seconds in the future. *Origin:* Task 2's code: the 60 seconds since the first AI-generated version (commit `2006730`); Task 2's review fix R4 (commit `13c053a`) made `exp` and `iat` required and added the class's own check of `iat`.
2. **An email address is required.** A token whose `email` claim is missing, not a string or empty is rejected. *Origin:* Task 2's code, from the first AI-generated version (commit `2006730`). Task 2's product requirement says "every account needs an email address verified by Firebase" (`aufgabe-2/docs/implementation.md`).
3. **`email_verified` counts only if it is exactly `true`.** `emailVerified` in the result is `true` only if the token's `email_verified` claim is the boolean `true`; if the claim is missing or has any other value, `emailVerified` is `false`. This alone doesn't reject the token. *Origin:* Task 2's review fix R1 (commit `d3f68c5`).

## 6. The result and the errors

- If every check passes, `verify()` returns a `FirebaseIdentity` with `uid` = the `sub` claim [F8, last sentence], `email` = the `email` claim [App, rule 2], `emailVerified` per rule 3 [App], and `authTime` = the `auth_time` claim [Contract: `FirebaseIdentity`'s comment].
- A token that fails any check of sections 4 and 5 leads to an `InvalidFirebaseToken` exception. [Contract: `@throws`]
- A missing project ID, or certificates that can't be loaded, lead to a `RuntimeException`. [Contract: `@throws`]
- The certificates are downloaded again only when the time given by `max-age` has passed. [F8: "Use the value of max-age in the Cache-Control header of the response from that endpoint to know when to refresh the public keys."]
