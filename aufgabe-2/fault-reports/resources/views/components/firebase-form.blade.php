@props(['mode'])

{{-- The form for signing in, registering or resetting a password with
     Firebase. The script resources/js/login.js runs it in the mode given here
     ("sign-in", "register" or "reset").

     Email and password go to Firebase in the browser, never to this server:
     the form has no action and its fields have no name attribute, so even a
     submit without JavaScript sends neither. The buttons start disabled and
     the script enables them. The data- attributes hold Firebase's public web
     config (not secret, research.md topic 9, F11). --}}

@php
    // Firebase's script can't start without all four values (review R1).
    $firebase = config('services.firebase');
    $configured = filled($firebase['api_key'] ?? null) && filled($firebase['auth_domain'] ?? null)
        && filled($firebase['project_id'] ?? null) && filled($firebase['app_id'] ?? null);
@endphp

@if (! $configured)
    <p class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-800">
        Sign-in is not available right now. Please try again later.
    </p>
@else
    {{-- Messages from the script. Always on the page and empty at first, so
         that screen readers announce what the script puts in (review R7). --}}
    <div id="message" role="status"></div>

    <form id="credentials" data-mode="{{ $mode }}"
          data-api-key="{{ $firebase['api_key'] }}"
          data-auth-domain="{{ $firebase['auth_domain'] }}"
          data-project-id="{{ $firebase['project_id'] }}"
          data-app-id="{{ $firebase['app_id'] }}"
          class="mt-4 space-y-5 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        {{ $slot }}

        <noscript><p class="text-sm text-red-700">This page needs JavaScript.</p></noscript>
    </form>

    @vite('resources/js/login.js')
@endif
