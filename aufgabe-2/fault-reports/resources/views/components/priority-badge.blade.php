@props(['priority'])

{{-- $priority is a Priority enum, or empty while no priority is set. Anything
     else gets the grey "not set" look instead of an error (finding Q3). --}}
@php
    $color = match ($priority) {
        \App\Enums\Priority::High => 'bg-red-100 text-red-800',
        \App\Enums\Priority::Medium => 'bg-amber-100 text-amber-800',
        \App\Enums\Priority::Low => 'bg-green-100 text-green-800',
        default => 'bg-slate-100 text-slate-600',
    };
@endphp

<span class="inline-block shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $color }}">
    {{ $priority instanceof \App\Enums\Priority ? $priority->label() : 'Not set yet' }}
</span>
