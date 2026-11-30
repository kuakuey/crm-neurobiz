<div class="space-y-6" wire:poll.60s.visible>
    <livewire:agenda.meeting-modal />
    <livewire:agenda.meeting-detail-modal />
    <livewire:agenda.calendar-modal />

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-navy">Agenda</h2>
            <p class="text-sm text-slate-500">Puedes ver todos los calendarios; solo editas los que creaste. Horarios en {{ $timezone }}.</p>
        </div>
        <div class="flex gap-2">
            @if ($canCreate)
                <button type="button" wire:click="$dispatchTo('agenda.meeting-modal', 'open-meeting', { date: '{{ $selectedDate }}' })" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">Nueva reunión</button>
                <a href="{{ route('agenda.links') }}" wire:navigate class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Compartir enlace</a>
            @else
                <button type="button" wire:click="$dispatch('open-calendar')" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Nuevo calendario</button>
            @endif
        </div>
    </div>

    @if (! $hasCalendars)
        <div class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-center">
            <p class="text-sm text-slate-600">Todavía no hay calendarios. Crea el primero con el nombre que quieras.</p>
            <button type="button" wire:click="$dispatch('open-calendar')" class="mt-3 inline-flex rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white hover:bg-teal-700">Nuevo calendario</button>
        </div>
    @else
        @include('livewire.agenda.partials.calendar-filter')
        @unless ($hasOwnCalendar)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Puedes ver estos calendarios, pero para crear reuniones necesitas
                <button type="button" wire:click="$dispatch('open-calendar')" class="font-medium underline">crear el tuyo</button>.
            </div>
        @endunless
    @endif

    
    @if ($pendingInvites > 0)
        <a href="{{ route('agenda.invitations') }}" wire:navigate class="block rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Tienes {{ $pendingInvites }} {{ $pendingInvites === 1 ? 'invitación pendiente' : 'invitaciones pendientes' }}.
        </a>
    @endif

    <div class="grid gap-6 lg:grid-cols-5 lg:items-stretch">
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:col-span-3">
            <div class="mb-3 flex items-center justify-between">
                <button type="button" wire:click="previousMonth" class="rounded-lg px-2 py-1 text-sm text-slate-600 hover:bg-slate-100" aria-label="Mes anterior">‹</button>
                <h3 class="font-semibold capitalize text-navy">{{ $monthLabel }}</h3>
                <button type="button" wire:click="nextMonth" class="rounded-lg px-2 py-1 text-sm text-slate-600 hover:bg-slate-100" aria-label="Mes siguiente">›</button>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center text-xs text-slate-500">
                @foreach ($weekdayLabels as $weekday)
                    <div class="py-1">{{ $weekday }}</div>
                @endforeach
            </div>
            <div class="mt-1 grid grid-cols-7 gap-1">
                @foreach ($days as $day)
                    <button type="button" wire:click="selectDay('{{ $day['date'] }}')"
                            class="flex aspect-square w-full min-w-0 flex-col items-center justify-center gap-1 overflow-hidden rounded-lg text-sm {{ $selectedDate === $day['date'] ? 'bg-navy text-white' : 'hover:bg-slate-50' }} {{ $day['inMonth'] ? '' : 'opacity-40' }}">
                        <span class="leading-none">{{ $day['label'] }}</span>
                        <span class="flex h-2.5 max-w-full items-center justify-center gap-0.5 overflow-hidden px-0.5">
                            @foreach ($day['dots'] as $color)
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $selectedDate === $day['date'] ? 'ring-1 ring-white/80' : '' }}" style="background-color: {{ $color }}"></span>
                            @endforeach
                        </span>
                    </button>
                @endforeach
            </div>
        </section>

        <section class="flex min-h-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2 lg:h-full">
            <div class="shrink-0 border-b border-slate-100 px-6 py-4">
                <h3 class="font-semibold text-navy first-letter:uppercase">{{ $selectedLabel }}</h3>
            </div>
            <ul class="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain px-5 py-4">
                @forelse ($selectedMeetings as $meeting)
                    @include('livewire.agenda.partials.meeting-card', ['meeting' => $meeting, 'compact' => true])
                @empty
                    <li class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">No hay reuniones este día.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="font-semibold text-navy">Próximas reuniones</h3>
        <ul class="mt-4 grid gap-3 md:grid-cols-2">
            @forelse ($upcoming as $meeting)
                @include('livewire.agenda.partials.meeting-card', ['meeting' => $meeting])
            @empty
                <li class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500 md:col-span-2">Todavía no tienes reuniones por delante.</li>
            @endforelse
        </ul>
    </section>

   
</div>

