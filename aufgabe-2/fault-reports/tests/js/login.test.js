// Tests for the sign-in script (resources/js/login.js) in a simulated browser
// page (jsdom). Firebase is replaced by fakes, so nothing is sent anywhere and
// no account is needed.
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

// The fake Firebase functions. vi.hoisted() creates them before the vi.mock()
// calls below run, so the script and the tests share the same fakes.
const firebase = vi.hoisted(() => ({
    createUserWithEmailAndPassword: vi.fn(),
    initializeAuth: vi.fn(),
    sendEmailVerification: vi.fn(),
    sendPasswordResetEmail: vi.fn(),
    signInWithEmailAndPassword: vi.fn(),
    signOut: vi.fn(),
}));

vi.mock('firebase/app', () => ({ initializeApp: vi.fn(() => ({})) }));
vi.mock('firebase/auth', () => ({
    inMemoryPersistence: {},
    ...firebase,
}));

// The parts of the pages that the script uses: resources/views/auth/login.blade.php,
// register.blade.php and forgot-password.blade.php, all with
// components/firebase-form.blade.php.
const CONFIG = `data-api-key="test-api-key" data-auth-domain="test.firebaseapp.com"
    data-project-id="test-project" data-app-id="1:1:web:1"`;

const SIGN_IN_PAGE = `
    <div id="message" role="status"></div>
    <form id="credentials" data-mode="sign-in" ${CONFIG}>
        <input id="email" type="email" required>
        <input id="password" type="password" required>
        <button type="submit" id="sign-in" disabled>Sign in</button>
        <button type="button" id="resend" hidden disabled>Send the email again</button>
    </form>
    <form id="token-form" method="POST" action="/login" hidden>
        <input type="hidden" name="id_token" id="id_token">
    </form>`;

const REGISTER_PAGE = `
    <div id="message" role="status"></div>
    <form id="credentials" data-mode="register" ${CONFIG}>
        <input id="email" type="email" required>
        <input id="password" type="password" required minlength="6">
        <button type="submit" id="register" disabled>Create account</button>
    </form>`;

const RESET_PAGE = `
    <div id="message" role="status"></div>
    <form id="credentials" data-mode="reset" ${CONFIG}>
        <input id="email" type="email" required>
        <button type="submit" id="send-reset-link" disabled>Send reset link</button>
    </form>`;

let submit;
let sentToken; // the token field's value at the moment the form was sent
let warn;

beforeEach(() => {
    Object.values(firebase).forEach((fake) => fake.mockReset());
    firebase.initializeAuth.mockReturnValue({});
    firebase.signOut.mockResolvedValue();
    firebase.sendEmailVerification.mockResolvedValue();

    // jsdom can't navigate, so submitting the form is only recorded.
    sentToken = undefined;
    submit = vi.spyOn(HTMLFormElement.prototype, 'submit').mockImplementation(function () {
        sentToken = this.querySelector('#id_token')?.value;
    });

    // The script writes error codes to the console; the tests check them.
    warn = vi.spyOn(console, 'warn').mockImplementation(() => {});
});

afterEach(() => {
    vi.restoreAllMocks();
});

// Builds the page, runs the script on it (as the browser does when the page
// loads) and fills in valid values.
async function loadPage(page = SIGN_IN_PAGE) {
    document.body.innerHTML = page;
    vi.resetModules();
    await import('../../resources/js/login.js');
    element('email').value = 'person@example.com';
    if (element('password')) {
        element('password').value = 'secret-password';
    }
}

function element(id) {
    return document.getElementById(id);
}

// Clicks a button and waits until the script has finished: the fakes answer
// at once, and a timer runs only after all those answers are handled.
async function click(id) {
    element(id).click();
    await settle();
}

function settle() {
    return new Promise((resolve) => setTimeout(resolve, 0));
}

function firebaseError(code) {
    return Object.assign(new Error('Firebase error'), { code });
}

function verifiedUser() {
    return { emailVerified: true, getIdToken: vi.fn().mockResolvedValue('id-token-1') };
}

describe('sign-in page', () => {
    it('enables the buttons once the script has started', async () => {
        await loadPage();

        expect(element('sign-in').disabled).toBe(false);
        expect(element('resend').disabled).toBe(false);
    });

    it('signs in when the form is submitted, which is what Enter in a field does', async () => {
        // Review R8. jsdom has no keyboard behaviour, so the test submits the
        // form the way the browser does on Enter; the end-to-end test presses Enter.
        firebase.signInWithEmailAndPassword.mockReturnValue(new Promise(() => {}));
        await loadPage();

        element('credentials').requestSubmit();
        await settle();

        expect(firebase.signInWithEmailAndPassword).toHaveBeenCalledTimes(1);
    });

    it('hands the ID token of a verified sign-in to the server and signs out of Firebase', async () => {
        firebase.signInWithEmailAndPassword.mockResolvedValue({ user: verifiedUser() });
        await loadPage();

        await click('sign-in');

        expect(firebase.signInWithEmailAndPassword)
            .toHaveBeenCalledWith(expect.anything(), 'person@example.com', 'secret-password');
        expect(sentToken).toBe('id-token-1');
        expect(submit).toHaveBeenCalledTimes(1);
        expect(submit.mock.contexts[0].id).toBe('token-form');
        expect(firebase.signOut).toHaveBeenCalled();
    });

    it('clears the token and the password once the form has been sent', async () => {
        // Review R12: the page doesn't keep them, e.g. in the browser's history.
        firebase.signInWithEmailAndPassword.mockResolvedValue({ user: verifiedUser() });
        await loadPage();

        await click('sign-in');

        expect(sentToken).toBe('id-token-1');
        expect(element('id_token').value).toBe('');
        expect(element('password').value).toBe('');
    });

    it('keeps the buttons disabled after handing the token over', async () => {
        // Review R3: the browser is loading the next page; a second click must
        // not start another sign-in.
        firebase.signInWithEmailAndPassword.mockResolvedValue({ user: verifiedUser() });
        await loadPage();

        await click('sign-in');
        await click('sign-in');

        expect(element('sign-in').disabled).toBe(true);
        expect(element('resend').disabled).toBe(true);
        expect(firebase.signInWithEmailAndPassword).toHaveBeenCalledTimes(1);
    });

    it('never sends an unverified sign-in to the server and offers to send the email again', async () => {
        const user = { emailVerified: false, getIdToken: vi.fn() };
        firebase.signInWithEmailAndPassword.mockResolvedValue({ user });
        await loadPage();

        await click('sign-in');

        expect(user.getIdToken).not.toHaveBeenCalled();
        expect(submit).not.toHaveBeenCalled();
        expect(element('resend').hidden).toBe(false);
        expect(element('message').textContent).toContain('Please verify your email address first');
        expect(firebase.signOut).toHaveBeenCalled();
    });

    it('sends the verification email again on request', async () => {
        const user = { email: 'person@example.com', emailVerified: false };
        firebase.signInWithEmailAndPassword.mockResolvedValue({ user });
        await loadPage();

        await click('resend');

        expect(firebase.sendEmailVerification).toHaveBeenCalledWith(user);
        expect(element('message').textContent).toBe('We sent the link again to person@example.com.');
        expect(firebase.signOut).toHaveBeenCalled();
    });

    it('sends no email again when the address is already confirmed', async () => {
        firebase.signInWithEmailAndPassword.mockResolvedValue({ user: { emailVerified: true } });
        await loadPage();

        await click('resend');

        expect(firebase.sendEmailVerification).not.toHaveBeenCalled();
        expect(element('message').textContent).toBe('Your address is already confirmed. Please sign in.');
    });

    it('shows Firebase errors as plain sentences and enables the buttons again', async () => {
        firebase.signInWithEmailAndPassword.mockRejectedValue(firebaseError('auth/invalid-credential'));
        await loadPage();

        await click('sign-in');

        expect(element('message').textContent).toBe('Wrong email address or password.');
        expect(element('sign-in').disabled).toBe(false);
        expect(firebase.signOut).toHaveBeenCalled();
    });

    it('shows a general message for errors it does not know', async () => {
        firebase.signInWithEmailAndPassword.mockRejectedValue(firebaseError('auth/something-new'));
        await loadPage();

        await click('sign-in');

        expect(element('message').textContent).toBe('Sign-in failed. Please try again.');
    });

    it('says when an account has been disabled', async () => {
        // Review R6: "try again" would not help here.
        firebase.signInWithEmailAndPassword.mockRejectedValue(firebaseError('auth/user-disabled'));
        await loadPage();

        await click('sign-in');

        expect(element('message').textContent).toBe('This account has been disabled. Please contact the facility team.');
    });

    it('has its own message for unknown errors when sending the email again', async () => {
        firebase.signInWithEmailAndPassword.mockResolvedValue({ user: { email: 'person@example.com', emailVerified: false } });
        firebase.sendEmailVerification.mockRejectedValue(firebaseError('auth/something-new'));
        await loadPage();

        await click('resend');

        expect(element('message').textContent).toBe('The email could not be sent. Please try again.');
    });

    it('writes only the error code to the console', async () => {
        // Review R6: Firebase errors can carry the email address in other fields.
        const error = Object.assign(firebaseError('auth/internal-error'), { customData: { email: 'person@example.com' } });
        firebase.signInWithEmailAndPassword.mockRejectedValue(error);
        await loadPage();

        await click('sign-in');

        expect(warn).toHaveBeenCalledWith('Firebase error:', 'auth/internal-error');
        expect(JSON.stringify(warn.mock.calls)).not.toContain('person@example.com');
    });

    it('ignores clicks while an action is running', async () => {
        firebase.signInWithEmailAndPassword.mockReturnValue(new Promise(() => {})); // never answers
        await loadPage();

        await click('sign-in');
        await click('sign-in');

        expect(firebase.signInWithEmailAndPassword).toHaveBeenCalledTimes(1);
    });

    it('does nothing while a field is empty or invalid', async () => {
        await loadPage();
        element('email').value = '';

        await click('sign-in');

        expect(firebase.signInWithEmailAndPassword).not.toHaveBeenCalled();
    });

    it('puts every message into a new element, errors in red', async () => {
        // Review R7: a new element makes screen readers announce the message,
        // even the same text twice.
        firebase.signInWithEmailAndPassword.mockRejectedValue(firebaseError('auth/invalid-credential'));
        await loadPage();

        await click('sign-in');
        const first = element('message').firstElementChild;
        await click('sign-in');
        const second = element('message').firstElementChild;

        expect(second).not.toBe(first);
        expect(second.textContent).toBe(first.textContent);
        expect(second.className).toContain('text-red-800');
        expect(element('message').children).toHaveLength(1);
    });
});

describe('registration page', () => {
    it('creates the account and sends the verification email', async () => {
        const user = { email: 'person@example.com' };
        firebase.createUserWithEmailAndPassword.mockResolvedValue({ user });
        await loadPage(REGISTER_PAGE);

        await click('register');

        expect(firebase.createUserWithEmailAndPassword)
            .toHaveBeenCalledWith(expect.anything(), 'person@example.com', 'secret-password');
        expect(firebase.sendEmailVerification).toHaveBeenCalledWith(user);
        expect(element('message').textContent).toBe(
            'We sent a link to person@example.com. Click it to confirm your address, then sign in.',
        );
        expect(element('message').firstElementChild.className).toContain('text-blue-900');
        expect(firebase.signInWithEmailAndPassword).not.toHaveBeenCalled();
        expect(submit).not.toHaveBeenCalled();
        expect(firebase.signOut).toHaveBeenCalled();
    });

    it('points to the password reset when the address already has an account', async () => {
        // Review R13: e.g. someone forgot they registered, or another person
        // registered the address first.
        firebase.createUserWithEmailAndPassword.mockRejectedValue(firebaseError('auth/email-already-in-use'));
        await loadPage(REGISTER_PAGE);

        await click('register');

        expect(element('message').textContent).toBe(
            'There is already an account with this email address. Please sign in, or reset your password if you forgot it.',
        );
    });

    it('has its own message for unknown errors', async () => {
        // Review R6: not "Sign-in failed" on the registration page.
        firebase.createUserWithEmailAndPassword.mockRejectedValue(firebaseError('auth/something-new'));
        await loadPage(REGISTER_PAGE);

        await click('register');

        expect(element('message').textContent).toBe('The account could not be created. Please try again.');
    });

    it('says that the account exists when only the email could not be sent', async () => {
        // Review R6: whatever the error, so the person signs in instead of
        // registering again.
        firebase.createUserWithEmailAndPassword.mockResolvedValue({ user: { email: 'person@example.com' } });
        firebase.sendEmailVerification.mockRejectedValue(firebaseError('auth/too-many-requests'));
        await loadPage(REGISTER_PAGE);

        await click('register');

        expect(element('message').textContent).toBe(
            'Your account was created, but the email could not be sent. Please sign in to have it sent again.',
        );
        expect(warn).toHaveBeenCalledWith('Firebase error:', 'auth/too-many-requests');
    });

    it('shows text as text, never as HTML', async () => {
        firebase.createUserWithEmailAndPassword.mockResolvedValue({ user: { email: '<img src=x>@example.com' } });
        await loadPage(REGISTER_PAGE);

        await click('register');

        expect(element('message').querySelector('img')).toBeNull();
        expect(element('message').textContent).toContain('<img src=x>@example.com');
    });

    it('does nothing while a field is empty or invalid', async () => {
        await loadPage(REGISTER_PAGE);
        element('email').value = '';

        await click('register');

        expect(firebase.createUserWithEmailAndPassword).not.toHaveBeenCalled();
    });
});

describe('password reset page', () => {
    const ANSWER = 'If there is an account for person@example.com, we sent it a link to choose a new password.';

    it('asks Firebase to send the reset link', async () => {
        firebase.sendPasswordResetEmail.mockResolvedValue();
        await loadPage(RESET_PAGE);

        await click('send-reset-link');

        expect(firebase.sendPasswordResetEmail).toHaveBeenCalledWith(expect.anything(), 'person@example.com');
        expect(element('message').textContent).toBe(ANSWER);
        expect(firebase.signInWithEmailAndPassword).not.toHaveBeenCalled();
    });

    it('gives the same answer for an address without an account', async () => {
        // Review R13: the page doesn't tell anyone which addresses have an
        // account (Firebase's email enumeration protection gives no error).
        firebase.sendPasswordResetEmail.mockRejectedValue(firebaseError('auth/user-not-found'));
        await loadPage(RESET_PAGE);

        await click('send-reset-link');

        expect(element('message').textContent).toBe(ANSWER);
        expect(element('message').firstElementChild.className).toContain('text-blue-900');
    });

    it('shows other errors', async () => {
        firebase.sendPasswordResetEmail.mockRejectedValue(firebaseError('auth/too-many-requests'));
        await loadPage(RESET_PAGE);

        await click('send-reset-link');

        expect(element('message').textContent).toBe('Too many attempts. Please wait a moment and try again.');
    });

    it('has its own message for unknown errors', async () => {
        firebase.sendPasswordResetEmail.mockRejectedValue(firebaseError('auth/something-new'));
        await loadPage(RESET_PAGE);

        await click('send-reset-link');

        expect(element('message').textContent).toBe('The email could not be sent. Please try again.');
    });

    it('sends nothing while the email field is empty', async () => {
        await loadPage(RESET_PAGE);
        element('email').value = '';

        await click('send-reset-link');

        expect(firebase.sendPasswordResetEmail).not.toHaveBeenCalled();
    });
});

describe('when Firebase cannot start', () => {
    it('says that sign-in is not available and keeps the buttons disabled', async () => {
        // Review R1, e.g. a broken API key in the config.
        firebase.initializeAuth.mockImplementation(() => {
            throw firebaseError('auth/invalid-api-key');
        });
        await loadPage();

        expect(element('message').textContent).toBe('Sign-in is not available right now. Please try again later.');
        expect(element('sign-in').disabled).toBe(true);
        expect(warn).toHaveBeenCalledWith('Sign-in could not start:', 'auth/invalid-api-key');
    });
});
