<x-layout :title="$report->title">
    <a href="{{ route('reports.index') }}" class="text-sm text-blue-700 hover:underline">← All reports</a>

    <article class="mt-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            <h1 class="text-xl font-semibold">{{ $report->title }}</h1>
            <x-priority-badge :priority="$report->priority" />
        </div>
        <p class="mt-1 text-sm text-slate-500">Reported on {{ $report->created_at->format('j M Y, H:i') }}</p>

        <dl class="mt-5 space-y-4">
            <div>
                <dt class="text-sm font-medium text-slate-500">Location</dt>
                <dd class="mt-0.5">{{ $report->location }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Description</dt>
                <dd class="mt-0.5 whitespace-pre-line">{{ $report->description }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Reported by</dt>
                <dd class="mt-0.5">
                    {{ $report->reporter_name }}<br>
                    <a href="mailto:{{ $report->reporter_email }}" class="break-all text-blue-700 hover:underline">
                        {{ $report->reporter_email }}
                    </a>
                </dd>
            </div>
        </dl>

        <section class="mt-6 rounded-lg bg-slate-50 p-4 ring-1 ring-slate-200">
            <h2 class="font-medium">AI suggestion</h2>
            @if ($report->ai_priority)
                <p class="mt-2 text-sm">Suggested priority: <x-priority-badge :priority="$report->ai_priority" /></p>
                <p class="mt-2 text-sm text-slate-700">{{ $report->ai_reason }}</p>
            @else
                <p class="mt-2 text-sm text-slate-600">No suggestion was requested for this report.</p>
            @endif
        </section>
    </article>
</x-layout>
