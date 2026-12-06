<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'accounts' => User::pending()->oldest()->get(),
        ]);
    }

    public function approve(Request $request, User $account): RedirectResponse
    {
        return $this->decide($request, $account, UserStatus::Approved);
    }

    public function reject(Request $request, User $account): RedirectResponse
    {
        return $this->decide($request, $account, UserStatus::Rejected);
    }

    private function decide(Request $request, User $account, UserStatus $status): RedirectResponse
    {
        Gate::authorize('decide', $account);

        $account->status = $status;
        $account->save();

        // Who decided about whom, as IDs only: no email address in the log.
        Log::info('Registration decided', [
            'status' => $status->value,
            'account_id' => $account->id,
            'by_user_id' => $request->user()->id,
        ]);

        return redirect()->route('registrations.index')
            ->with('status', "{$account->email}: registration {$status->value}.");
    }
}
