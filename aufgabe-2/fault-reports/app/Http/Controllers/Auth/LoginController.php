<?php

namespace App\Http\Controllers\Auth;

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
     * How old a sign-in with Firebase may be when its token arrives here
     * (review finding R12). The browser sends the token seconds after signing
     * in; an older token may have been copied from somewhere else. Firebase
     * recommends this check before turning an ID token into a session: "For
     * sensitive applications, the auth_time should be checked before issuing
     * the session cookie", with 5 minutes in its examples
     * (https://firebase.google.com/docs/auth/admin/manage-cookies).
     */
    private const MAX_SIGN_IN_AGE_SECONDS = 5 * 60;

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

        // Only a fresh sign-in counts (see MAX_SIGN_IN_AGE_SECONDS).
        if (time() - $identity->authTime > self::MAX_SIGN_IN_AGE_SECONDS) {
            Log::info('Sign-in refused: the Firebase sign-in is too old', ['firebase_uid' => $identity->uid]);

            return back()->withErrors(['login' => 'This sign-in has expired. Please sign in again.']);
        }

        // Every account needs an email address verified by Firebase: the
        // person clicks the link in Firebase's email before the first sign-in.
        // Checked before anything is stored, so nothing about an unverified
        // registration ends up in the database (only the log line below). The
        // browser checks this too, but only this check counts.
        if (! $identity->emailVerified) {
            Log::info('Sign-in refused: email address not verified', ['firebase_uid' => $identity->uid]);

            return back()->withErrors(['login' => 'Please verify your email address first: click the link we sent you, then sign in again.']);
        }

        // Find the account by its Firebase ID, or create it as a pending
        // reporter (the model's defaults). The email and whether it is
        // verified are taken from the token each time. (Verified is always
        // true here because of the check above; taking it from the token keeps
        // the stored value right if that check ever changes, review R2.)
        $user = User::firstOrNew(['firebase_uid' => $identity->uid]);
        $user->email = $identity->email;
        $user->email_verified = $identity->emailVerified;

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
