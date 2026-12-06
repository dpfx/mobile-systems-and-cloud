<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may approve or reject registrations: the facility team. Laravel finds
 * this policy by its name. Roles stay an admin task (php artisan user:role).
 */
class UserPolicy
{
    /**
     * The list of registrations waiting for approval.
     */
    public function viewAny(User $user): bool
    {
        return $user->isFacility();
    }

    /**
     * Approving or rejecting one registration, only while it is still pending:
     * a second click, or a colleague's, can't change a decision.
     */
    public function decide(User $user, User $account): Response
    {
        if (! $user->isFacility()) {
            return Response::deny();
        }

        return $account->status === UserStatus::Pending
            ? Response::allow()
            : Response::deny('This registration has already been decided.');
    }
}
