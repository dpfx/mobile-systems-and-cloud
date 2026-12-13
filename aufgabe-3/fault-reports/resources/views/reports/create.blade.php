<x-layout title="Report a fault">
    <h1 class="text-2xl font-semibold">Report a fault</h1>

    {{-- Finding K3: an acute danger must not wait for the facility team. --}}
    <p class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-amber-900">
        <strong>Emergency?</strong> If people are in danger (fire, smoke, a smell of gas, flooding or an injury),
        get to safety and call <strong>112</strong>. This form is not an emergency channel.
    </p>

    <form method="POST" action="{{ route('reports.store') }}"
          class="mt-4 space-y-5 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        @csrf

        <div>
            <label for="title" class="block font-medium">What is wrong?</label>
            <input id="title" name="title" type="text" value="{{ $oldText['title'] }}" required
                   maxlength="{{ \App\Models\FaultReport::MAX_TITLE_LENGTH }}"
                   placeholder="e.g. Ceiling light flickering"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
            @error('title') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="location" class="block font-medium">Where? (building and room)</label>
            <input id="location" name="location" type="text" value="{{ $oldText['location'] }}" required
                   maxlength="{{ \App\Models\FaultReport::MAX_LOCATION_LENGTH }}"
                   placeholder="e.g. Building B, Room 1.21"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
            @error('location') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="block font-medium">Description</label>
            <textarea id="description" name="description" rows="4" required
                      maxlength="{{ \App\Models\FaultReport::MAX_DESCRIPTION_LENGTH }}"
                      placeholder="What exactly happens, and since when?"
                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">{{ $oldText['description'] }}</textarea>
            @error('description') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-4 border-t border-slate-200 pt-5">
            <div>
                <p class="font-medium">Your priority</p>
                <p class="text-sm text-slate-600">
                    @if ($aiEnabled)
                        Let the AI suggest a priority, then keep it or choose another one.
                        The AI's suggestion can be wrong; check it before you keep it.
                        A click sends title, location and description to Anthropic, outside the EU
                        (<a href="{{ route('privacy') }}" class="text-blue-700 hover:underline">privacy notice</a>).
                    @else
                        AI suggestions are switched off right now, so please choose a priority yourself.
                    @endif
                    The facility team sets the final priority.
                </p>
            </div>

            {{-- Only while the AI is switched on (php artisan ai:on). This button sends the
                 same form to a different URL. "formnovalidate" stops the browser from asking
                 for the priority first. --}}
            @if ($aiEnabled)
                <button type="submit" formaction="{{ route('reports.suggest') }}" formnovalidate
                        class="w-full rounded-lg border border-blue-600 px-4 py-3 font-medium text-blue-700 hover:bg-blue-50">
                    Suggest priority
                </button>
            @endif
            @error('suggestion') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

            @if ($suggestion)
                {{-- Labelled as AI output for people (Art. 50(1) AI Act), and the
                     reason marked for machines (Art. 50(2); Part E, decision (b)). --}}
                <div class="rounded-lg bg-blue-50 p-3 ring-1 ring-blue-200">
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">AI suggestion</p>
                    <p class="mt-1 text-sm font-medium">
                        Suggested priority: <x-priority-badge :priority="\App\Enums\Priority::tryFrom($suggestion['priority'])" />
                    </p>
                    <p data-ai-generated="true" class="mt-1 text-sm text-slate-700 wrap-anywhere">{{ $suggestion['reason'] }}</p>
                </div>
            @endif

            <fieldset>
                <legend class="sr-only">Your priority</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (\App\Enums\Priority::cases() as $priority)
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 px-3 py-3
                                      has-checked:border-blue-600 has-checked:bg-blue-50 has-checked:ring-1 has-checked:ring-blue-600">
                            <input type="radio" name="reported_priority" value="{{ $priority->value }}" required
                                   @checked(old('reported_priority', $suggestion['priority'] ?? null) === $priority->value)>
                            {{ $priority->label() }}
                        </label>
                    @endforeach
                </div>
                @error('reported_priority') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </fieldset>
        </div>

        {{-- The save limit (AppServiceProvider::defineRateLimits()). --}}
        @error('save') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-3 font-medium text-white hover:bg-blue-700">
            Save report
        </button>
    </form>
</x-layout>
