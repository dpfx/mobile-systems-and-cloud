<x-layout title="Report a fault">
    <h1 class="text-2xl font-semibold">Report a fault</h1>

    <form method="POST" action="{{ route('reports.store') }}"
          class="mt-4 space-y-5 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:p-6">
        @csrf

        <div>
            <label for="title" class="block font-medium">What is wrong?</label>
            <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="255"
                   placeholder="e.g. Ceiling light flickering"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
            @error('title') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="location" class="block font-medium">Where? (building and room)</label>
            <input id="location" name="location" type="text" value="{{ old('location') }}" required maxlength="255"
                   placeholder="e.g. Building B, Room 1.21"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
            @error('location') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="block font-medium">Description</label>
            <textarea id="description" name="description" rows="4" required maxlength="5000"
                      placeholder="What exactly happens, and since when?"
                      class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">{{ old('description') }}</textarea>
            @error('description') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="reporter_name" class="block font-medium">Your name</label>
            <input id="reporter_name" name="reporter_name" type="text" value="{{ old('reporter_name') }}" required
                   maxlength="255" autocomplete="name"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
            @error('reporter_name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="reporter_email" class="block font-medium">Your email address</label>
            <input id="reporter_email" name="reporter_email" type="email" value="{{ old('reporter_email') }}" required
                   maxlength="255" autocomplete="email"
                   class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-base">
            @error('reporter_email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-4 border-t border-slate-200 pt-5">
            <div>
                <p class="font-medium">Priority</p>
                <p class="text-sm text-slate-600">Let the AI suggest a priority, then keep it or choose another one.</p>
            </div>

            {{-- This button sends the same form to a different URL. "formnovalidate" stops
                 the browser from asking for the name, email and priority first. --}}
            <button type="submit" formaction="{{ route('reports.suggest') }}" formnovalidate
                    class="w-full rounded-lg border border-blue-600 px-4 py-3 font-medium text-blue-700 hover:bg-blue-50">
                Suggest priority
            </button>
            @error('suggestion') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

            @if ($suggestion)
                <div class="rounded-lg bg-blue-50 p-3 ring-1 ring-blue-200">
                    <p class="text-sm font-medium">
                        Suggested priority: <x-priority-badge :priority="$suggestion['priority']" />
                    </p>
                    <p class="mt-1 text-sm text-slate-700">{{ $suggestion['reason'] }}</p>
                </div>
            @endif

            <fieldset>
                <legend class="sr-only">Priority</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (\App\Models\FaultReport::PRIORITIES as $priority)
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 px-3 py-3
                                      has-checked:border-blue-600 has-checked:bg-blue-50 has-checked:ring-1 has-checked:ring-blue-600">
                            <input type="radio" name="priority" value="{{ $priority }}" required
                                   @checked(old('priority', $suggestion['priority'] ?? null) === $priority)>
                            {{ ucfirst($priority) }}
                        </label>
                    @endforeach
                </div>
                @error('priority') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </fieldset>
        </div>

        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-3 font-medium text-white hover:bg-blue-700">
            Save report
        </button>
    </form>
</x-layout>
