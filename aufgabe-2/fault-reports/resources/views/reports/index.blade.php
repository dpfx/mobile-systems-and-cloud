<x-layout :title="$showReporter ? 'All reports' : 'Your reports'">
    <h1 class="text-2xl font-semibold">{{ $showReporter ? 'All reports' : 'Your reports' }}</h1>

    @if ($reports->isEmpty())
        <p class="mt-4 text-slate-600">No faults have been reported yet.</p>
    @else
        <ul class="mt-4 space-y-3">
            @foreach ($reports as $report)
                <li>
                    <a href="{{ route('reports.show', $report) }}"
                       class="block rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 hover:ring-blue-400">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="font-medium">{{ $report->title }}</h2>
                            <x-priority-badge :priority="$report->priority" />
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $report->location }}</p>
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
    @endif
</x-layout>
