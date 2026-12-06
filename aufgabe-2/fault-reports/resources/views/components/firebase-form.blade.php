@props(['mode'])

{{-- The form for signing in or registering with Firebase. The script
     resources/js/login.js runs it in the mode given here ("sign-in" or
     "register").

     Email and password go to Firebase in the browser, never to this server:
     the form has no action and its fields have no name attribute, so even a
     submit without JavaScript sends neither. The buttons start disabled and
     the script enables them. The data- attributes hold Firebase's public web
     config (not secret, research.md topic 9, F11). --}}

{{-- Messages from the script. Always on the page and empty at first, so that
     screen readers announce what the script puts in (review finding R7). --}}
<div id="message" role="status"></div>

<form id="credentials" data-mode="{{ $mode }}"
      data-api-key="{{ config('services.firebase.api_key') }}"
      data-auth-domain="{{ config('services.firebase.auth_domain') }}"
      data-project-id="{{ config('services.firebase.project_id') }}"
      data-app-id="{{ config('services.firebase.app_id') }}"
      class="mt-4 space-y-5 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
    {{ $slot }}

    <noscript><p class="text-sm text-red-700">This page needs JavaScript.</p></noscript>
</form>

@vite('resources/js/login.js')
