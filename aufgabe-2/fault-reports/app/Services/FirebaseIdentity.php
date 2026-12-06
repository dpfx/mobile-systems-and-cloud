<?php

namespace App\Services;

/**
 * Who a valid Firebase ID token belongs to, and whether Firebase confirmed
 * that this person controls the email address.
 */
final readonly class FirebaseIdentity
{
    public function __construct(
        public string $uid,
        public string $email,
        public bool $emailVerified,
    ) {}
}
