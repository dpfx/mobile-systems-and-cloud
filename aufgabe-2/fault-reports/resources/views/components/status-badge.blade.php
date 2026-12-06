@props(['status'])

{{-- $status is a ReportStatus enum. Square corners, so it doesn't look like a
     priority badge. --}}
@php
    $color = match ($status) {
        \App\Enums\ReportStatus::Open => 'bg-sky-100 text-sky-800',
        \App\Enums\ReportStatus::InProgress => 'bg-violet-100 text-violet-800',
        \App\Enums\ReportStatus::Resolved => 'bg-slate-200 text-slate-700',
        default => 'bg-slate-100 text-slate-600',
    };
@endphp

<span class="inline-block shrink-0 rounded px-2 py-0.5 text-xs font-semibold {{ $color }}">
    {{ $status instanceof \App\Enums\ReportStatus ? $status->label() : 'Unknown' }}
</span>
