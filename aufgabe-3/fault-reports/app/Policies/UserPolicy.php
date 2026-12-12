<?php

namespace App\Policies;

use App\Enums\UserRole;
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
     * Approving or rejecting one registration: only a reporter's, and only
     * while it is still pending, so a later click can't change a decision.
     * Two clicks at the same moment are caught by the conditional write in
     * RegistrationController (review R2).
     */
    public function decide(User $user, User $account): Response
    {
        if (! $user->isFacility()) {
            return Response::deny();
        }

        // Giving a facility-team account access again is a role decision,
        // which stays with the operator (review R1).
        if ($account->role !== UserRole::Reporter) {
            return Response::deny('Facility-team accounts are managed by the operator, not in this list.');
        }

        return $account->status === UserStatus::Pending
            ? Response::allow()
            : Response::deny('This registration has already been decided.');
    }
}
