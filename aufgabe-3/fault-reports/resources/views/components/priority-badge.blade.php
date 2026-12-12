@props(['priority'])

{{-- $priority is a Priority enum, or null while no priority is set. Unknown
     values can't come from the database: its check constraints refuse them,
     and the model reads every stored value as an enum (finding Q3). The last
     branches only keep the badge from failing if a page ever passes something
     else (review R4). --}}
@php
    $color = match ($priority) {
        \App\Enums\Priority::High => 'bg-red-100 text-red-800',
        \App\Enums\Priority::Medium => 'bg-amber-100 text-amber-800',
        \App\Enums\Priority::Low => 'bg-green-100 text-green-800',
        default => 'bg-slate-100 text-slate-600',
    };

    $label = match (true) {
        $priority instanceof \App\Enums\Priority => $priority->label(),
        $priority === null => 'Not set yet',
        default => 'Unknown',
    };
@endphp

<span class="inline-block shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $color }}">
    {{ $label }}
</span>
