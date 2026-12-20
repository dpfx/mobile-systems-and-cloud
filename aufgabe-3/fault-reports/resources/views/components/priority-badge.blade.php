@props(['priority'])

@php
    $colors = [
        'high' => 'bg-red-100 text-red-800',
        'medium' => 'bg-amber-100 text-amber-800',
        'low' => 'bg-green-100 text-green-800',
    ];
@endphp

<span class="inline-block shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $colors[$priority] }}">
    {{ ucfirst($priority) }}
</span>
