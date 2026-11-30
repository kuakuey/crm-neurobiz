@php
    $compact = $compact ?? false;
    $swatch = $meeting->calendar?->swatch() ?? '#7c3aed';
    $start = $meeting->localStart();
    $end = $meeting->localEnd();
    $today = now($meeting->timezone);
    $relative = match (true) {
        $start->isSameDay($today) => 'Hoy',
        $start->isSameDay($today->copy()->addDay()) => 'Mañana',
        default => null,
    };
    $statusClass = match ($meeting->status->value) {
        'completed' => 'bg-emerald-100 text-emerald-800',
        'cancelled' => 'bg-rose-100 text-rose-700',
        default => 'bg-teal-100 text-teal-800',
    };
@endphp
<li class="group relative flex items-center gap-3 rounded-2xl border border-white/70 bg-white p-3 shadow-sm transition hover:-translate-y-0.5 hover:shadow-glass sm:gap-4 sm:p-4 {{ $meeting->status->value === 'cancelled' ? 'opacity-70' : '' }}">
    <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl text-white shadow-inner" style="background: {{ $swatch }}">
        @if ($compact)
            <span class="text-base font-semibold leading-none">{{ $start->format('H:i') }}</span>
            <span class="mt-1 text-[10px] leading-none text-white/80">{{ $end->format('H:i') }}</span>
        @else
            <span class="text-[10px] font-medium uppercase leading-none tracking-wide text-white/80">{{ \App\Support\AgendaLabels::shortWeekdays()[$start->dayOfWeekIso] }}</span>
            <span class="mt-0.5 text-xl font-semibold leading-none">{{ $start->day }}</span>
            <span class="mt-0.5 text-[10px] uppercase leading-none text-white/80">{{ mb_substr(\App\Support\AgendaLabels::monthName($start->month), 0, 3) }}</span>
        @endif
    </div>

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="$dispatch('open-meeting-detail', { id: {{ $meeting->id }} })" class="truncate text-left font-semibold text-navy after:absolute after:inset-0 after:rounded-2xl hover:text-teal-700">{{ $meeting->title }}</button>
            @if ($relative && ! $compact)
                <span class="rounded-full bg-teal-600/10 px-2 py-0.5 text-[11px] font-medium text-teal-700">{{ $relative }}</span>
            @endif
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
            @unless ($compact)
                <span class="inline-flex items-center gap-1">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                    {{ $start->format('H:i') }} – {{ $end->format('H:i') }}
                </span>
            @endunless
            @if ($meeting->calendar)
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full" style="background: {{ $swatch }}"></span>{{ $meeting->calendar->name }}
                </span>
            @endif
            @if ($meeting->person)
                <span class="inline-flex items-center gap-1">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" d="M5 21a7 7 0 0114 0"/></svg>
                    {{ $meeting->person->name }}
                </span>
            @endif
            @if (isset($guestCount) && $guestCount > 0)
                <span>{{ $guestCount }} {{ $guestCount === 1 ? 'invitado' : 'invitados' }}</span>
            @endif
        </div>
    </div>

    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ $meeting->status->label() }}</span>
</li>
