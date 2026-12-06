<?php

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
