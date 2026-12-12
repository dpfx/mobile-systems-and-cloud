<x-layout title="Sign in">
    <h1 class="text-2xl font-semibold">Sign in</h1>
    <p class="mt-1 text-slate-600">Sign in to report faults.</p>

    {{-- "login" holds our own messages. An "id_token" error means the browser
         sent no usable token; its technical text is replaced (review R8). --}}
    @if ($errors->has('login') || $errors->has('id_token'))
        <p class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-800">
            {{ $errors->first('login') ?: 'Sign-in failed. Please try again.' }}
        </p>
    @endif

    <x-firebase-form mode="sign-in">
        <div>
            <label for="email" class="block font-medium">Email address</label>
            <input id="email" type="email" autocomplete="email" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
        </div>

        <div>
            <label for="password" class="block font-medium">Password</label>
            <input id="password" type="password" autocomplete="current-password" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
            <a href="{{ route('password.request') }}" class="mt-1 inline-block text-sm text-blue-700 hover:underline">
                Forgot your password?
            </a>
        </div>

        <button type="submit" id="sign-in" disabled
                class="w-full rounded-lg bg-blue-600 px-4 py-3 font-medium text-white hover:bg-blue-700 disabled:opacity-50">
            Sign in
        </button>

        {{-- Shown by the script when someone signs in before confirming the address. --}}
        <button type="button" id="resend" hidden disabled
                class="w-full rounded-lg border border-slate-300 px-4 py-3 font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50">
            Send the email again
        </button>
    </x-firebase-form>

    <p class="mt-4 text-center">
        New here? <a href="{{ route('register') }}" class="text-blue-700 hover:underline">Create an account</a>
    </p>

    {{-- Only the ID token from Firebase is sent to this server. --}}
    <form id="token-form" method="POST" action="{{ route('login.store') }}" hidden>
        @csrf
        <input type="hidden" name="id_token" id="id_token">
    </form>
</x-layout>
