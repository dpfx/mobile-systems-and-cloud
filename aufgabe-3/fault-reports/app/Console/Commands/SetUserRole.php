<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Admin task (roles are set only with artisan): makes an account a
 * facility-team member or a reporter again. Facility-team members are approved as well, and
 * their email address must be verified.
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

        // Only someone who proved control of the address may see every report
        // (review finding R1): otherwise anyone could register a staff
        // member's address first and be promoted by mistake. Sign-in already
        // requires a verified address, so this is the second line of defence,
        // in case that rule is ever loosened.
        if ($role === UserRole::Facility && ! $user->email_verified) {
            $this->error('The email address is not verified. The person must click the link in Firebase\'s email and sign in again.');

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
