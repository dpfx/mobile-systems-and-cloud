<?php

namespace App\Enums;

/**
 * What an account may do: reporters see their own reports, the facility team
 * sees all reports. Only the operator sets the role (php artisan user:role).
 */
enum UserRole: string
{
    case Reporter = 'reporter';
    case Facility = 'facility';
}
