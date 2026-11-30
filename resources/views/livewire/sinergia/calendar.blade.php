<div class="flex h-[calc(100dvh-5.5rem)] xl:h-[calc(100dvh-3rem)] flex-col gap-3">
    <div class="shrink-0">
        <h2 class="text-xl font-semibold text-navy">Calendario</h2>
        <p class="text-sm text-slate-500">Tus tareas con fecha de vencimiento.</p>
    </div>

    <div class="sinergia-calendar-layout flex min-h-0 flex-1 gap-4">
        <section class="sinergia-calendar-month flex min-h-0 min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="mb-3 flex shrink-0 items-center justify-between">
                <button type="button" wire:click="previousMonth" class="rounded-lg px-2 py-1 text-sm text-slate-600 hover:bg-slate-100" aria-label="Mes anterior">‹</button>
                <h3 class="font-semibold capitalize text-navy">{{ $monthLabel }}</h3>
                <button type="button" wire:click="nextMonth" class="rounded-lg px-2 py-1 text-sm text-slate-600 hover:bg-slate-100" aria-label="Mes siguiente">›</button>
            </div>
            <div class="grid shrink-0 grid-cols-7 gap-1 text-center text-xs text-slate-500">
                @foreach ($weekdayLabels as $weekday)
                    <div class="py-1">{{ $weekday }}</div>
                @endforeach
            </div>
            <div class="mt-1 grid min-h-0 flex-1 grid-cols-7 gap-1 content-stretch">
                @foreach ($days as $day)
                    <button type="button" wire:click="selectDay('{{ $day['date'] }}')"
                            class="flex min-h-0 w-full min-w-0 flex-col items-center justify-center gap-1 overflow-hidden rounded-lg text-sm {{ $selectedDate === $day['date'] ? 'bg-navy text-white' : 'hover:bg-slate-50' }} {{ $day['inMonth'] ? '' : 'opacity-40' }}">
                        <span class="leading-none">{{ $day['label'] }}</span>
                        @if ($day['count'] > 0)
                            <span class="h-1.5 w-1.5 rounded-full {{ $selectedDate === $day['date'] ? 'bg-white' : 'bg-teal-600' }}"></span>
                        @endif
                    </button>
                @endforeach
            </div>
        </section>

        <section class="sinergia-calendar-tasks flex min-h-0 min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="shrink-0 border-b border-slate-100 px-6 py-4">
                <h3 class="font-semibold text-navy first-letter:uppercase">{{ $selectedLabel }}</h3>
            </div>
            <ul class="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain px-5 py-4">
                @forelse ($selectedTasks as $task)
                    <li class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                        <a href="{{ route('sinergia.tasks.show', $task) }}" wire:navigate class="font-medium text-slate-800 hover:text-teal-700">{{ $task->title }}</a>
                        <div class="mt-0.5 text-xs text-slate-500">
                            {{ $task->project->name }} · {{ $task->status->label() }}
                        </div>
                    </li>
                @empty
                    <li class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">No hay tareas este día.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
