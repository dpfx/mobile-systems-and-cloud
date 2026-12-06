// Sign-in and registration with Firebase Authentication in the browser (Task 2,
// Part C, step 2b). The page says which one through data-mode on the form
// (resources/views/components/firebase-form.blade.php).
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
    signInWithEmailAndPassword,
    signOut,
} from 'firebase/auth';

// Tailwind classes for the two kinds of messages.
const MESSAGE_STYLES = {
    info: 'mt-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-blue-900',
    error: 'mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-800',
};

const form = document.getElementById('credentials');
if (form) {
    start(form);
}

function start(form) {
    // Firebase's public web config, written into the page by Laravel.
    const app = initializeApp({
        apiKey: form.dataset.apiKey,
        authDomain: form.dataset.authDomain,
        projectId: form.dataset.projectId,
        appId: form.dataset.appId,
    });

    // In-memory: Firebase keeps nothing in the browser's storage (the SDK
    // calls this persistence type "NONE"), so no long-lived Firebase token
    // stays on the device. Without a popup/redirect helper, it loads no iframe.
    const auth = initializeAuth(app, { persistence: inMemoryPersistence });

    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const message = document.getElementById('message');
    const buttons = form.querySelectorAll('button');
    const resend = document.getElementById('resend'); // only on the sign-in page

    // Puts a message into the message area. A new element each time, so that
    // screen readers announce every message, even the same text twice (review
    // R7). textContent, never innerHTML: messages contain the typed address.
    function show(text, kind = 'info') {
        const box = document.createElement('p');
        box.className = MESSAGE_STYLES[kind];
        box.textContent = text;
        message.replaceChildren(box);
    }

    function setBusy(busy) {
        buttons.forEach((button) => (button.disabled = busy));
    }

    // Runs one action: checks the fields, disables the buttons meanwhile, shows
    // errors as plain text, and always ends signed out of Firebase.
    async function run(action) {
        if (!form.reportValidity()) {
            return;
        }
        setBusy(true);
        try {
            await action();
        } catch (error) {
            show(describe(error), 'error');
        } finally {
            await signOut(auth);
            setBusy(false);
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
        document.getElementById('id_token').value = token;
        document.getElementById('token-form').submit();
    }

    async function register() {
        const { user } = await createUserWithEmailAndPassword(auth, email.value, password.value);
        await sendEmailVerification(user);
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

    // The submit button, or Enter in a field, runs the page's action. The
    // browser checks the fields first (required, type, minlength).
    const actions = { 'sign-in': signIn, register };
    form.addEventListener('submit', (event) => {
        event.preventDefault(); // email and password never go to our server
        run(actions[form.dataset.mode]);
    });

    resend?.addEventListener('click', () => run(sendEmailAgain));

    // The page loaded with JavaScript: the buttons can be used now.
    setBusy(false);
}

// Firebase reports problems as error codes; these become plain sentences.
// With Firebase's email enumeration protection, a wrong email and a wrong
// password give the same code, so the message can't tell them apart either.
function describe(error) {
    const messages = {
        'auth/invalid-credential': 'Wrong email address or password.',
        'auth/invalid-email': 'Please enter a valid email address.',
        'auth/email-already-in-use': 'There is already an account with this email address. Please sign in.',
        'auth/weak-password': 'Please choose a longer password (at least 6 characters).',
        'auth/too-many-requests': 'Too many attempts. Please wait a moment and try again.',
        'auth/network-request-failed': 'No connection to the sign-in service. Please try again.',
    };

    return messages[error?.code] ?? 'Sign-in failed. Please try again.';
}
