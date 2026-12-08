@props(['title' => null])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title . ' – ' : '' }}{{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-2xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('reports.index') }}" class="text-lg font-semibold">
                {{ config('app.name') }}
            </a>
            @auth
                @if (auth()->user()->isApproved())
                    <div class="flex items-center gap-4">
                        {{-- The facility team's approval list, with the number waiting (UserPolicy). --}}
                        @can('viewAny', \App\Models\User::class)
                            <a href="{{ route('registrations.index') }}" class="text-sm font-medium text-blue-700 hover:underline">
                                Registrations ({{ \App\Models\User::awaitingApproval()->count() }})
                            </a>
                        @endcan
                        <a href="{{ route('reports.create') }}"
                           class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                            Report a fault
                        </a>
                    </div>
                @endif
            @endauth
        </div>
        @auth
            <div class="mx-auto flex max-w-2xl items-center justify-between gap-4 px-4 pb-2 text-sm text-slate-600">
                <span class="break-all">Signed in as {{ auth()->user()->email }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-blue-700 hover:underline">Sign out</button>
                </form>
            </div>
        @endauth
    </header>

    <main class="mx-auto max-w-2xl px-4 py-6">
        @if (session('status'))
            {{-- wrap-anywhere: messages can contain an email address (review R13 of step 5b). --}}
            <p class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-green-800 wrap-anywhere">
                {{ session('status') }}
            </p>
        @endif

        {{ $slot }}
    </main>

    {{-- On every page, also before signing in (finding D2; the legal notice:
         § 18(1) MStV, Part E). --}}
    <footer class="mx-auto flex max-w-2xl gap-4 px-4 pb-8 text-sm">
        <a href="{{ route('privacy') }}" class="text-blue-700 hover:underline">Privacy</a>
        <a href="{{ route('legal-notice') }}" class="text-blue-700 hover:underline">Legal notice (Impressum)</a>
    </footer>
</body>
</html>
