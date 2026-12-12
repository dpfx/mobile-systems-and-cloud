<x-layout title="Your account">
    <h1 class="text-2xl font-semibold">Your account</h1>

    <div class="mt-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        @if ($user->status === \App\Enums\UserStatus::Pending)
            <p>Your registration is waiting for approval by the facility team.</p>
            <p class="mt-2 text-sm text-slate-600">
                Once it is approved, you can report faults here. Please check back later.
            </p>
        @elseif ($user->status === \App\Enums\UserStatus::Rejected)
            <p>Your registration was declined.</p>
            <p class="mt-2 text-sm text-slate-600">
                If you think this is a mistake, please contact the facility team.
            </p>
        @else
            <p>Your account is approved.</p>
            <p class="mt-2"><a href="{{ route('reports.index') }}" class="text-blue-700 hover:underline">Go to your reports</a></p>
        @endif
    </div>
</x-layout>
