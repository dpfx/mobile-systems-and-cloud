<x-layout title="Create an account">
    <h1 class="text-2xl font-semibold">Create an account</h1>
    <p class="mt-1 text-slate-600">
        Enter your email address and choose a password. You will get an email with a link to confirm your address,
        and the facility team approves the account before you can report faults.
    </p>

    {{-- Finding D2: where the account data go, said before they are entered. --}}
    <p class="mt-2 text-sm text-slate-600">
        Your email address and password are managed by Google Firebase in the USA. This is a student project:
        please use a test email address (it must be able to receive the confirmation email).
        <a href="{{ route('privacy') }}" class="text-blue-700 hover:underline">Privacy notice</a>
    </p>

    <x-firebase-form mode="register">
        <div>
            <label for="email" class="block font-medium">Email address</label>
            <input id="email" type="email" autocomplete="email" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
        </div>

        <div>
            <label for="password" class="block font-medium">Password</label>
            {{-- new-password: password managers offer to create one (review R8).
                 6 characters is Firebase's minimum. --}}
            <input id="password" type="password" autocomplete="new-password" required minlength="6"
                   aria-describedby="password-hint"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
            <p id="password-hint" class="mt-1 text-sm text-slate-600">At least 6 characters.</p>
        </div>

        <button type="submit" id="register" disabled
                class="w-full rounded-lg bg-blue-600 px-4 py-3 font-medium text-white hover:bg-blue-700 disabled:opacity-50">
            Create account
        </button>
    </x-firebase-form>

    <p class="mt-4 text-center">
        Already have an account? <a href="{{ route('login') }}" class="text-blue-700 hover:underline">Sign in</a>
    </p>
</x-layout>
