<x-layout :title="$showReporter ? 'All reports' : 'Your reports'">
    <h1 class="text-2xl font-semibold">{{ $showReporter ? 'All reports' : 'Your reports' }}</h1>

    {{-- total(), not isEmpty(): a page past the last one is empty too, but
         there are reports (review R1 of step 5a). --}}
    @if ($reports->total() === 0)
        <p class="mt-4 text-slate-600">No faults have been reported yet.</p>
    @else
        <ul class="mt-4 space-y-3">
            @foreach ($reports as $report)
                <li>
                    <a href="{{ route('reports.show', $report) }}"
                       class="block rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:ring-blue-400">
                        <div class="flex items-start justify-between gap-3">
                            {{-- Long words wrap (U1 of step 5b, see show.blade.php). --}}
                            <h2 class="font-medium wrap-anywhere">{{ $report->title }}</h2>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                {{-- The facility team's priority, or the reporter's
                                     while none is set (finding Q2). --}}
                                @if ($report->priority)
                                    <x-priority-badge :priority="$report->priority" />
                                @else
                                    <span class="flex items-center gap-1 text-xs text-slate-500">
                                        Reported <x-priority-badge :priority="$report->reported_priority" />
                                    </span>
                                @endif
                                <x-status-badge :status="$report->status" />
                            </div>
                        </div>
                        <p class="mt-1 text-sm text-slate-600 wrap-anywhere">{{ $report->location }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $report->created_at->format('j M Y, H:i') }}
                            {{-- Only the facility team sees who reported it. --}}
                            @if ($showReporter)
                                · <span class="break-all">{{ $report->user->email }}</span>
                            @endif
                        </p>
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- Laravel's page links (finding A5). --}}
        <div class="mt-4">{{ $reports->links() }}</div>
    @endif
</x-layout>
