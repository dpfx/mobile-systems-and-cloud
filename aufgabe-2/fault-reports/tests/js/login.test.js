// Tests for the sign-in script (resources/js/login.js) in a simulated browser
// page (jsdom). Firebase is replaced by fakes, so nothing is sent anywhere and
// no account is needed.
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

// The fake Firebase functions. vi.hoisted() creates them before the vi.mock()
// calls below run, so the script and the tests share the same fakes.
const firebase = vi.hoisted(() => ({
    createUserWithEmailAndPassword: vi.fn(),
    sendEmailVerification: vi.fn(),
    signInWithEmailAndPassword: vi.fn(),
    signOut: vi.fn(),
}));

vi.mock('firebase/app', () => ({ initializeApp: vi.fn(() => ({})) }));
vi.mock('firebase/auth', () => ({
    initializeAuth: vi.fn(() => ({})),
    inMemoryPersistence: {},
    ...firebase,
}));

// The parts of resources/views/auth/login.blade.php that the script uses.
const PAGE = `
    <p id="message" role="status" hidden></p>
    <form id="credentials" data-api-key="test-api-key" data-auth-domain="test.firebaseapp.com"
          data-project-id="test-project" data-app-id="1:1:web:1">
        <input id="email" type="email" required>
        <input id="password" type="password" required minlength="6">
        <button type="button" id="sign-in" disabled>Sign in</button>
        <button type="button" id="register" disabled>Create account</button>
        <button type="button" id="resend" hidden disabled>Send the email again</button>
    </form>
    <form id="token-form" method="POST" action="/login" hidden>
        <input type="hidden" name="id_token" id="id_token">
    </form>`;

let submit;

beforeEach(() => {
    Object.values(firebase).forEach((fake) => fake.mockReset());
    firebase.signOut.mockResolvedValue();
    firebase.sendEmailVerification.mockResolvedValue();

    // jsdom can't navigate, so submitting the form is only recorded.
    submit = vi.spyOn(HTMLFormElement.prototype, 'submit').mockImplementation(() => {});
});

afterEach(() => {
    vi.restoreAllMocks();
});

// Builds the page, runs the script on it (as the browser does when the page
// loads) and fills in valid values.
async function loadPage() {
    document.body.innerHTML = PAGE;
    vi.resetModules();
    await import('../../resources/js/login.js');
    element('email').value = 'person@example.com';
    element('password').value = 'secret-password';
}

function element(id) {
    return document.getElementById(id);
}

// Clicks a button and waits until the script has finished: the fakes answer
// at once, and a timer runs only after all those answers are handled.
async function click(id) {
    element(id).click();
    await new Promise((resolve) => setTimeout(resolve, 0));
}

function firebaseError(code) {
    return Object.assign(new Error('Firebase error'), { code });
}

describe('sign-in page', () => {
    it('enables the buttons once the script has started', async () => {
        await loadPage();

        expect(element('sign-in').disabled).toBe(false);
        expect(element('register').disabled).toBe(false);
    });

    it('hands the ID token of a verified sign-in to the server and signs out of Firebase', async () => {
        const user = { emailVerified: true, getIdToken: vi.fn().mockResolvedValue('id-token-1') };
        firebase.signInWithEmailAndPassword.mockResolvedValue({ user });
        await loadPage();

        await click('sign-in');

        expect(firebase.signInWithEmailAndPassword)
            .toHaveBeenCalledWith(expect.anything(), 'person@example.com', 'secret-password');
        expect(element('id_token').value).toBe('id-token-1');
        expect(submit).toHaveBeenCalledTimes(1);
        expect(submit.mock.contexts[0].id).toBe('token-form');
        expect(firebase.signOut).toHaveBeenCalled();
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

    it('sends the verification email after registration', async () => {
        const user = { email: 'person@example.com' };
        firebase.createUserWithEmailAndPassword.mockResolvedValue({ user });
        await loadPage();

        await click('register');

        expect(firebase.sendEmailVerification).toHaveBeenCalledWith(user);
        expect(element('message').textContent).toBe(
            'We sent a link to person@example.com. Click it to confirm your address, then sign in here.',
        );
        expect(submit).not.toHaveBeenCalled();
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

    it('shows text as text, never as HTML', async () => {
        firebase.createUserWithEmailAndPassword.mockResolvedValue({ user: { email: '<img src=x>@example.com' } });
        await loadPage();

        await click('register');

        expect(element('message').querySelector('img')).toBeNull();
        expect(element('message').textContent).toContain('<img src=x>@example.com');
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

        await click('register');

        expect(firebase.createUserWithEmailAndPassword).not.toHaveBeenCalled();
    });
});
