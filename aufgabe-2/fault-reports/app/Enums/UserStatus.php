<?php

namespace App\Enums;

/**
 * Anyone can register, but a new account is pending until the facility team
 * approves it. Only approved accounts can see and create reports.
 */
enum UserStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
