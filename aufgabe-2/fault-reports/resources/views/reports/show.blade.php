<x-layout :title="$report->title">
    <a href="{{ route('reports.index') }}" class="text-sm text-blue-700 hover:underline">
        ← {{ $showReporter ? 'All reports' : 'Your reports' }}
    </a>

    <article class="mt-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        <div class="flex items-start justify-between gap-3">
            {{-- wrap-anywhere: a long word without spaces wraps instead of running
                 out of the card (U1 of step 5b); in a flex row only "anywhere"
                 lets the title shrink. --}}
            <h1 class="text-xl font-semibold wrap-anywhere">{{ $report->title }}</h1>
            <x-status-badge :status="$report->status" />
        </div>
        <p class="mt-1 text-sm text-slate-500">Reported on {{ $report->created_at->format('j M Y, H:i') }}</p>

        <dl class="mt-5 space-y-4">
            <div>
                <dt class="text-sm font-medium text-slate-500">Location</dt>
                <dd class="mt-0.5 wrap-anywhere">{{ $report->location }}</dd>
            </div>
            <div>
                <dt class="text-sm font-medium text-slate-500">Description</dt>
                <dd class="mt-0.5 whitespace-pre-line wrap-anywhere">{{ $report->description }}</dd>
            </div>
            {{-- Only the facility team sees who reported it (finding S1). --}}
            @if ($showReporter)
                <div>
                    <dt class="text-sm font-medium text-slate-500">Reported by</dt>
                    <dd class="mt-0.5 break-all">{{ $report->user->email }}</dd>
                </div>
            @endif
            {{-- The facility team decides the priority; the reporter's choice is
                 kept next to it (finding Q2). --}}
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <dt class="text-sm font-medium text-slate-500">Priority (facility team)</dt>
                    <dd class="mt-1"><x-priority-badge :priority="$report->priority" /></dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-slate-500">Reported priority</dt>
                    <dd class="mt-1"><x-priority-badge :priority="$report->reported_priority" /></dd>
                </div>
            </div>
        </dl>

        <section class="mt-6 rounded-lg bg-slate-50 p-4 ring-1 ring-slate-200">
            <h2 class="font-medium">AI suggestion</h2>
            @if ($report->ai_priority)
                <p class="mt-2 text-sm">Suggested priority: <x-priority-badge :priority="$report->ai_priority" /></p>
                {{-- The reason marked as AI output for machines (Art. 50(2) AI
                     Act; Part E, decision (b)). Without the model: only the
                     facility team sees which model made it (finding K4). --}}
                <p data-ai-generated="true" class="mt-2 text-sm text-slate-700 wrap-anywhere">{{ $report->ai_reason }}</p>
                {{-- For the facility team: which model and prompt made it (finding K4). --}}
                @if ($showReporter && $report->ai_model)
                    <p class="mt-2 text-xs text-slate-500">
                        {{ $report->ai_model }}, prompt version {{ $report->ai_prompt_version }}
                    </p>
                @endif
            @else
                <p class="mt-2 text-sm text-slate-600">No AI suggestion was saved with this report.</p>
            @endif
        </section>

        {{-- Only the facility team sets the final priority and the status
             (FaultReportPolicy::update). --}}
        @can('update', $report)
            <form method="POST" action="{{ route('reports.update', $report) }}"
                  class="mt-6 space-y-4 border-t border-slate-200 pt-5">
                @csrf
                @method('PATCH')
                <h2 class="font-medium">Facility team</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="priority" class="block text-sm font-medium">Priority</label>
                        <select id="priority" name="priority" required
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
                            {{-- No preselected value while none is set: a conscious choice. --}}
                            <option value="" disabled @selected(old('priority', $report->priority?->value) === null)>Choose…</option>
                            @foreach (\App\Enums\Priority::cases() as $priority)
                                <option value="{{ $priority->value }}" @selected(old('priority', $report->priority?->value) === $priority->value)>
                                    {{ $priority->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('priority') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-medium">Status</label>
                        <select id="status" name="status" required
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
                            @foreach (\App\Enums\ReportStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $report->status->value) === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('status') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-3 font-medium text-white hover:bg-blue-700">
                    Save priority and status
                </button>
            </form>
        @endcan
    </article>
</x-layout>
