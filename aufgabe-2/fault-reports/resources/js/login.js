// Sign-in with Firebase Authentication in the browser (Task 2, Part C, step 2b).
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
    const buttons = {
        signIn: document.getElementById('sign-in'),
        register: document.getElementById('register'),
        resend: document.getElementById('resend'),
    };

    // textContent, never innerHTML: messages contain the typed email address.
    function show(text) {
        message.textContent = text;
        message.hidden = false;
    }

    function setBusy(busy) {
        Object.values(buttons).forEach((button) => (button.disabled = busy));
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
            show(describe(error));
        } finally {
            await signOut(auth);
            setBusy(false);
        }
    }

    buttons.signIn.addEventListener('click', () => run(async () => {
        const { user } = await signInWithEmailAndPassword(auth, email.value, password.value);

        if (!user.emailVerified) {
            buttons.resend.hidden = false;
            show('Please verify your email address first: click the link in the email we sent you, then sign in again.');
            return;
        }

        const token = await user.getIdToken();
        await signOut(auth);
        document.getElementById('id_token').value = token;
        document.getElementById('token-form').submit();
    }));

    buttons.register.addEventListener('click', () => run(async () => {
        const { user } = await createUserWithEmailAndPassword(auth, email.value, password.value);
        await sendEmailVerification(user);
        show(`We sent a link to ${user.email}. Click it to confirm your address, then sign in here.`);
    }));

    buttons.resend.addEventListener('click', () => run(async () => {
        const { user } = await signInWithEmailAndPassword(auth, email.value, password.value);

        if (user.emailVerified) {
            show('Your address is already confirmed. Please sign in.');
            return;
        }

        await sendEmailVerification(user);
        show(`We sent the link again to ${user.email}.`);
    }));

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
