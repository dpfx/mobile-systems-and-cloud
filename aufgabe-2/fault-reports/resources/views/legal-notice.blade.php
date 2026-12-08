{{-- The legal notice (Impressum) under § 18(1) Medienstaatsvertrag: the
     provider's name and address, easy to find, reachable from every page and
     not only after signing in (Part E, decision (c2); research.md topic 14).
     The details are the ones on the privacy page, from config/privacy.php
     (PRIVACY_CONTROLLER), set where the app is deployed. --}}

@php
    $controller = config('privacy.controller');
@endphp

<x-layout title="Legal notice">
    <article class="space-y-4 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        <h1 class="text-2xl font-semibold">Legal notice (Impressum)</h1>
        <p>Information under § 18(1) Medienstaatsvertrag (MStV):</p>
        <p class="whitespace-pre-line">{{ filled($controller) ? $controller : 'Not configured.' }}</p>
    </article>
</x-layout>
