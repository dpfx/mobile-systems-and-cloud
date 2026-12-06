<x-layout title="Sign in">
    <h1 class="text-2xl font-semibold">Sign in</h1>
    <p class="mt-1 text-slate-600">
        Sign in to report faults. New here? Create an account: you will get an email with a link to confirm your
        address, and the facility team approves the account before you can start.
    </p>

    {{-- "login" holds our own messages. An "id_token" error means the browser
         sent no usable token; its technical text is replaced (review R8). --}}
    @if ($errors->has('login') || $errors->has('id_token'))
        <p class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-800">
            {{ $errors->first('login') ?: 'Sign-in failed. Please try again.' }}
        </p>
    @endif

    {{-- Messages from the sign-in script (resources/js/login.js). --}}
    <p id="message" role="status" hidden
       class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-blue-900"></p>

    {{-- Email and password go to Firebase in the browser, never to this server.
         The form therefore has no action, and its buttons are plain buttons
         ("type=button"), so even without JavaScript nothing is sent anywhere.
         The script enables them. The data- attributes hold Firebase's public
         web config (not secret, research.md topic 9, F11). --}}
    <form id="credentials" class="mt-4 space-y-5 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6"
          data-api-key="{{ config('services.firebase.api_key') }}"
          data-auth-domain="{{ config('services.firebase.auth_domain') }}"
          data-project-id="{{ config('services.firebase.project_id') }}"
          data-app-id="{{ config('services.firebase.app_id') }}">
        <div>
            <label for="email" class="block font-medium">Email address</label>
            <input id="email" type="email" autocomplete="email" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
        </div>

        <div>
            <label for="password" class="block font-medium">Password</label>
            <input id="password" type="password" autocomplete="current-password" required minlength="6"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
        </div>

        <div class="grid grid-cols-2 gap-2">
            <button type="button" id="sign-in" disabled
                    class="rounded-lg bg-blue-600 px-4 py-3 font-medium text-white hover:bg-blue-700 disabled:opacity-50">
                Sign in
            </button>
            <button type="button" id="register" disabled
                    class="rounded-lg border border-blue-600 px-4 py-3 font-medium text-blue-700 hover:bg-blue-50 disabled:opacity-50">
                Create account
            </button>
        </div>

        {{-- Shown by the script when someone signs in before confirming the address. --}}
        <button type="button" id="resend" hidden disabled
                class="w-full rounded-lg border border-slate-300 px-4 py-3 font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50">
            Send the email again
        </button>

        <noscript><p class="text-sm text-red-700">Signing in needs JavaScript.</p></noscript>
    </form>

    {{-- Only the ID token from Firebase is sent to this server. --}}
    <form id="token-form" method="POST" action="{{ route('login.store') }}" hidden>
        @csrf
        <input type="hidden" name="id_token" id="id_token">
    </form>

    @vite('resources/js/login.js')
</x-layout>
