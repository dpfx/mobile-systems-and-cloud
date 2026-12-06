<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Exceptions\InvalidFirebaseToken;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebaseTokenVerifier;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

/**
 * Sign-in in two halves: the browser signs in with Firebase (email and
 * password never reach this server) and sends the resulting ID token here once.
 * After checking it, Laravel's own session keeps the person signed in.
 */
class LoginController extends Controller
{
    /**
     * The sign-in and registration page.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Checks the Firebase ID token and signs the person in.
     */
    public function store(Request $request, FirebaseTokenVerifier $verifier): RedirectResponse
    {
        // Firebase ID tokens are about 1 KB; anything much longer isn't one.
        $request->validate(['id_token' => ['required', 'string', 'max:4096']]);

        try {
            $identity = $verifier->verify($request->input('id_token'));
        } catch (InvalidFirebaseToken $e) {
            // Expected for forged or expired tokens: a warning without stack trace.
            Log::warning('Firebase sign-in rejected', ['reason' => $e->getMessage()]);

            return back()->withErrors(['login' => 'Sign-in failed. Please try again.']);
        } catch (RuntimeException $e) {
            // Our side failed (configuration, Google's keys unreachable).
            report($e);

            return back()->withErrors(['login' => 'Sign-in is not available right now. Please try again later.']);
        }

        // Find the account by its Firebase ID, or create it as a pending
        // reporter (the model's defaults). Email and verification are
        // refreshed each time.
        $user = User::firstOrNew(['firebase_uid' => $identity->uid]);
        $user->email = $identity->email;
        $user->email_verified = $identity->emailVerified;

        // The facility role needs a verified email (review finding R1). If an
        // address is no longer verified, e.g. after a change of address, the
        // account falls back to reporter until the operator grants it again.
        if ($user->isFacility() && ! $user->email_verified) {
            $user->role = UserRole::Reporter;
            Log::warning('Facility role removed: email address not verified', ['user_id' => $user->id]);
        }

        // Each email belongs to one account in the app. A new Firebase account
        // with an address an older account still uses (e.g. after an account was
        // deleted in Firebase and registered again) is not linked to it
        // automatically: that would hand over the old account's role and reports
        // (review finding R3). The operator has to resolve it.
        $emailTaken = User::where('email', $identity->email)
            ->where('firebase_uid', '!=', $identity->uid)
            ->exists();
        if ($emailTaken) {
            return $this->refuseTakenEmail($identity->uid);
        }

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            // The same conflict, if two sign-ins arrive at the same moment.
            return $this->refuseTakenEmail($identity->uid);
        }

        // Auth::login() also gives the session a new ID, so an ID known before
        // the sign-in can't be reused (session fixation; Laravel's SessionGuard
        // calls regenerate() itself, review finding R5).
        Auth::login($user);

        return redirect()->intended(route('reports.index'));
    }

    private function refuseTakenEmail(string $firebaseUid): RedirectResponse
    {
        Log::warning('Sign-in refused: email already linked to another account', ['firebase_uid' => $firebaseUid]);

        return back()->withErrors(['login' => 'This email address is already linked to another account. Please contact the facility team.']);
    }

    /**
     * Signs out and ends the session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
