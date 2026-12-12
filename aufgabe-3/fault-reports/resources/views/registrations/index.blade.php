<x-layout title="Registrations">
    <h1 class="text-2xl font-semibold">Registrations</h1>
    <p class="mt-1 text-slate-600">New accounts wait here until the facility team approves them.</p>

    @if ($accounts->isEmpty())
        <p class="mt-4 text-slate-600">No registrations are waiting.</p>
    @else
        <ul class="mt-4 space-y-3">
            @foreach ($accounts as $account)
                <li class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <p class="break-all font-medium">{{ $account->email }}</p>
                    {{-- The account row is created at the first sign-in with a confirmed
                         address, so this is when the wait began (review R8). --}}
                    <p class="mt-1 text-xs text-slate-500">Waiting since {{ $account->created_at->format('j M Y, H:i') }}</p>

                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <form method="POST" action="{{ route('registrations.approve', $account) }}">
                            @csrf
                            <button type="submit"
                                    class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                                Approve
                            </button>
                        </form>
                        <form method="POST" action="{{ route('registrations.reject', $account) }}">
                            @csrf
                            <button type="submit"
                                    class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                Reject
                            </button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
