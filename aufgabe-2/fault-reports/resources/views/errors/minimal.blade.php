{{-- The layout of Laravel's built-in error pages (401, 403, 404, 419, 429,
     500, 503, …). Each of them uses @extends('errors::minimal') and fills
     "title", "code" and "message"; Laravel looks for that layout in this
     folder before its own. Laravel's version has inline styles without the
     nonce of our Content Security Policy, so the browser blocked them and the
     pages showed unstyled (review finding E1).

     No sign-in state, session or database on purpose: the page must also work
     when the error is that the database is down. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') – {{ config('app.name') }}</title>
    @fonts
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <main class="mx-auto max-w-2xl px-4 py-16 text-center">
        <p class="text-5xl font-semibold text-slate-400">@yield('code')</p>
        <h1 class="mt-2 text-2xl font-semibold">@yield('message')</h1>
        <a href="{{ url('/') }}" class="mt-6 inline-block text-blue-700 hover:underline">Back to the start page</a>
    </main>

    {{-- The privacy notice and the legal notice from every page, the error
         pages too (§ 18(1) MStV; review R2 of the Part E code step). Plain
         URLs: no route lookup or session needed. --}}
    <footer class="mx-auto flex max-w-2xl justify-center gap-4 px-4 pb-8 text-sm">
        <a href="{{ url('/privacy') }}" class="text-blue-700 hover:underline">Privacy</a>
        <a href="{{ url('/legal-notice') }}" class="text-blue-700 hover:underline">Legal notice (Impressum)</a>
    </footer>
</body>
</html>
