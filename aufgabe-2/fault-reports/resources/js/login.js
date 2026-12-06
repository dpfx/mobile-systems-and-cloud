// Sign-in, registration and password reset with Firebase Authentication in the
// browser (Task 2, Part C, step 2b). The page says which one through data-mode
// on the form (resources/views/components/firebase-form.blade.php).
//
// Email and password go only to Firebase. After a successful sign-in with a
// verified email address, the browser sends the ID token once to our server
// (POST /login) and signs out of Firebase again: from then on, Laravel's own
// session keeps the person signed in. The server checks the token itself and
// refuses unverified addresses too; the checks here only give quick feedback.

import { initializeApp } from 'firebase/app';
import {
    createUserWithEmailAndPassword,
    inMemoryPersistence,
    initializeAuth,
    sendEmailVerification,
    sendPasswordResetEmail,
    signInWithEmailAndPassword,
    signOut,
} from 'firebase/auth';

// Tailwind classes for the two kinds of messages.
const MESSAGE_STYLES = {
    info: 'mt-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-blue-900',
    error: 'mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-800',
};

// Firebase reports problems as error codes; known codes become plain
// sentences, others get the given message. With Firebase's email enumeration
// protection, a wrong email and a wrong password give the same code, so the
// message can't tell them apart either.
const ERROR_MESSAGES = {
    'auth/invalid-credential': 'Wrong email address or password.',
    'auth/invalid-email': 'Please enter a valid email address.',
    'auth/email-already-in-use': 'There is already an account with this email address. Please sign in, or reset your password if you forgot it.',
    'auth/weak-password': 'Please choose a longer password (at least 6 characters).',
    'auth/password-does-not-meet-requirements': 'This password does not meet the requirements. Please choose a stronger one.',
    'auth/user-disabled': 'This account has been disabled. Please contact the facility team.',
    'auth/too-many-requests': 'Too many attempts. Please wait a moment and try again.',
    'auth/network-request-failed': 'No connection to the sign-in service. Please try again.',
};

const form = document.getElementById('credentials');
if (form) {
    try {
        start(form);
    } catch (error) {
        // E.g. Firebase's web config is broken. (When it is missing, the
        // server shows a message instead of the form.) The buttons stay
        // disabled, and the page says why (review R1).
        console.warn('Sign-in could not start:', error?.code ?? error?.name);
        show('Sign-in is not available right now. Please try again later.', 'error');
    }
}

function start(form) {
    // Firebase's public web config, written into the page by Laravel.
    const app = initializeApp({
        apiKey: form.dataset.apiKey,
        authDomain: form.dataset.authDomain,
        projectId: form.dataset.projectId,
        appId: form.dataset.appId,
    });

    // In-memory: Firebase keeps no user and no token in the browser's storage
    // (the SDK calls this persistence type "NONE"), so no long-lived Firebase
    // token stays on the device. (Firebase's app package still stores a daily
    // usage note, the date and SDK version, in IndexedDB; review R5.) Without a
    // popup/redirect helper, it loads no iframe.
    const auth = initializeAuth(app, { persistence: inMemoryPersistence });

    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const buttons = form.querySelectorAll('button');
    const resend = document.getElementById('resend'); // only on the sign-in page

    // True once the ID token is on its way to the server (see signIn).
    let handedOver = false;

    function setBusy(busy) {
        buttons.forEach((button) => (button.disabled = busy));
    }

    // Runs one action: checks the fields, disables the buttons meanwhile, shows
    // errors as plain text, and always ends signed out of Firebase. "fallback"
    // is the message for errors without a sentence of their own.
    async function run(action, fallback) {
        if (!form.reportValidity()) {
            return;
        }
        setBusy(true);
        try {
            await action();
        } catch (error) {
            showError(error, fallback);
        } finally {
            await signOut(auth);
            // After the hand-over the browser is loading the next page: the
            // buttons stay disabled, so a second click can't start another
            // sign-in (review R3).
            if (!handedOver) {
                setBusy(false);
            }
        }
    }

    async function signIn() {
        const { user } = await signInWithEmailAndPassword(auth, email.value, password.value);

        if (!user.emailVerified) {
            resend.hidden = false;
            show('Please verify your email address first: click the link in the email we sent you, then sign in again.', 'error');
            return;
        }

        const token = await user.getIdToken();
        await signOut(auth);
        const tokenField = document.getElementById('id_token');
        tokenField.value = token;
        handedOver = true;
        document.getElementById('token-form').submit();

        // submit() has already read the form. Clear the token and the password,
        // so the page doesn't keep them, e.g. in the browser's history (review R12).
        tokenField.value = '';
        password.value = '';
    }

    async function register() {
        const { user } = await createUserWithEmailAndPassword(auth, email.value, password.value);

        try {
            await sendEmailVerification(user);
        } catch (error) {
            // The account exists now; only the email is missing. Say so whatever
            // the error, so the person signs in instead of registering again
            // (review R6).
            logError(error);
            show('Your account was created, but the email could not be sent. Please sign in to have it sent again.', 'error');
            return;
        }

        show(`We sent a link to ${user.email}. Click it to confirm your address, then sign in.`);
    }

    async function sendEmailAgain() {
        const { user } = await signInWithEmailAndPassword(auth, email.value, password.value);

        if (user.emailVerified) {
            show('Your address is already confirmed. Please sign in.');
            return;
        }

        await sendEmailVerification(user);
        show(`We sent the link again to ${user.email}.`);
    }

    async function sendResetLink() {
        try {
            await sendPasswordResetEmail(auth, email.value);
        } catch (error) {
            // With Firebase's email enumeration protection (on by default), an
            // unknown address raises no error. Without it, the page still gives
            // the same answer, so it doesn't tell which addresses have an
            // account (review R13).
            if (error?.code !== 'auth/user-not-found') {
                throw error;
            }
        }

        show(`If there is an account for ${email.value}, we sent it a link to choose a new password.`);
    }

    // The submit button, or Enter in a field, runs the page's action. The
    // browser checks the fields first (required, type, minlength).
    const actions = {
        'sign-in': () => run(signIn, 'Sign-in failed. Please try again.'),
        register: () => run(register, 'The account could not be created. Please try again.'),
        reset: () => run(sendResetLink, 'The email could not be sent. Please try again.'),
    };
    form.addEventListener('submit', (event) => {
        event.preventDefault(); // email and password never go to our server
        actions[form.dataset.mode]();
    });

    resend?.addEventListener('click', () => run(sendEmailAgain, 'The email could not be sent. Please try again.'));

    // The page loaded with JavaScript: the buttons can be used now.
    setBusy(false);
}

// Puts a message into the message area. A new element each time, so that
// screen readers announce every message, even the same text twice (review R7).
// textContent, never innerHTML: messages contain the typed address.
function show(text, kind = 'info') {
    const box = document.createElement('p');
    box.className = MESSAGE_STYLES[kind];
    box.textContent = text;
    document.getElementById('message').replaceChildren(box);
}

function showError(error, fallback) {
    logError(error);
    show(ERROR_MESSAGES[error?.code] ?? fallback, 'error');
}

// Only the code goes to the console: Firebase errors can carry the email
// address in their other fields (review R6).
function logError(error) {
    console.warn('Firebase error:', error?.code ?? error?.name);
}
