<?php

namespace App\Console\Commands;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Admin task (artisan is the admin area): approves, declines or blocks an
 * account, e.g. "rejected" to block a reporter who was approved before.
 */
class SetUserStatus extends Command
{
    protected $signature = 'user:status
        {email : The email address of the account}
        {status : pending, approved or rejected}';

    protected $description = 'Set the approval status of an account';

    public function handle(): int
    {
        $status = UserStatus::tryFrom($this->argument('status'));
        if ($status === null) {
            $this->error('The status must be "pending", "approved" or "rejected".');

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();
        if ($user === null) {
            $this->error('No account with this email.');

            return self::FAILURE;
        }

        $user->status = $status;
        $user->save();

        $this->info("{$user->email}: status {$user->status->value}.");

        return self::SUCCESS;
    }
}
