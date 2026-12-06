<x-layout title="Forgot your password?">
    <h1 class="text-2xl font-semibold">Forgot your password?</h1>
    <p class="mt-1 text-slate-600">
        Enter your email address. Firebase sends you a link to choose a new password; then sign in with it.
    </p>

    <x-firebase-form mode="reset">
        <div>
            <label for="email" class="block font-medium">Email address</label>
            <input id="email" type="email" autocomplete="email" required
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
        </div>

        <button type="submit" id="send-reset-link" disabled
                class="w-full rounded-lg bg-blue-600 px-4 py-3 font-medium text-white hover:bg-blue-700 disabled:opacity-50">
            Send reset link
        </button>
    </x-firebase-form>

    <p class="mt-4 text-center">
        <a href="{{ route('login') }}" class="text-blue-700 hover:underline">Back to sign-in</a>
    </p>
</x-layout>
