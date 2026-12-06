<?php

namespace App\Services;

/**
 * Who a valid Firebase ID token belongs to.
 */
final readonly class FirebaseIdentity
{
    public function __construct(
        public string $uid,
        public string $email,
    ) {}
}
