<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Admin task (artisan is the admin area): makes an account a facility-team
 * member or a reporter again. Facility-team members are approved as well.
 */
class SetUserRole extends Command
{
    protected $signature = 'user:role
        {email : The email address of the account (the person must have signed in once)}
        {role : reporter or facility}';

    protected $description = 'Set the role of an account; "facility" also approves it';

    public function handle(): int
    {
        $role = UserRole::tryFrom($this->argument('role'));
        if ($role === null) {
            $this->error('The role must be "reporter" or "facility".');

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();
        if ($user === null) {
            $this->error('No account with this email. The person must sign in once first.');

            return self::FAILURE;
        }

        $user->role = $role;
        if ($role === UserRole::Facility) {
            $user->status = UserStatus::Approved;
        }
        $user->save();

        $this->info("{$user->email}: role {$user->role->value}, status {$user->status->value}.");

        return self::SUCCESS;
    }
}
