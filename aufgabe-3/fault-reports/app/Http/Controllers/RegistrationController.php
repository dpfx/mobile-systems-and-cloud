<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * The facility team's list of registrations waiting for approval (UserPolicy).
 * Roles and later changes of a decision stay admin tasks (artisan).
 */
class RegistrationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('registrations.index', [
            // Oldest first: whoever has waited longest comes first.
            'accounts' => User::awaitingApproval()->oldest()->get(),
        ]);
    }

    public function approve(#[CurrentUser] User $user, User $account): RedirectResponse
    {
        return $this->decide($user, $account, UserStatus::Approved);
    }

    public function reject(#[CurrentUser] User $user, User $account): RedirectResponse
    {
        return $this->decide($user, $account, UserStatus::Rejected);
    }

    /**
     * $user is the signed-in facility-team member (#[CurrentUser]); $account
     * is the registration decided on.
     */
    private function decide(User $user, User $account, UserStatus $status): RedirectResponse
    {
        Gate::authorize('decide', $account);

        // Changes the account only if it is still waiting at this moment. If two
        // colleagues click at once, both pass the check above, but the second
        // write finds nothing left to change (review R2).
        $changed = User::awaitingApproval()->whereKey($account->id)->update(['status' => $status]);
        if ($changed === 0) {
            abort(403, 'This registration has already been decided.');
        }

        // Who decided about whom, as IDs only: no email address in the log.
        Log::info('Registration decided', [
            'status' => $status->value,
            'account_id' => $account->id,
            'by_user_id' => $user->id,
        ]);

        return redirect()->route('registrations.index')
            ->with('status', "{$account->email}: registration {$status->value}.");
    }
}
