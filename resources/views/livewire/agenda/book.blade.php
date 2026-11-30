@php
    $swatch = $link->calendar?->swatch() ?? '#7c3aed';
    $selectedLabel = $selectedDate
        ? \Carbon\Carbon::parse($selectedDate)->locale('es')->isoFormat('dddd D [de] MMMM')
        : null;
@endphp
<div class="overflow-hidden rounded-3xl border border-white/70 bg-white shadow-glass">
    <div class="grid lg:grid-cols-2 lg:divide-x lg:divide-slate-200/70">
        {{-- Izquierda: título, encargado y calendario --}}
        <section class="p-6 sm:p-8">
            <div class="text-xs font-medium uppercase tracking-[0.18em] text-slate-500">Encargado</div>
            <div class="mt-1 inline-flex items-center gap-2">
                <span class="h-3 w-3 rounded-full" style="background: {{ $swatch }}"></span>
                <span class="text-base font-semibold text-navy">{{ $link->calendar?->name ?? $link->user->name }}</span>
            </div>

            <h1 class="mt-4 text-2xl font-semibold text-navy">{{ $link->name }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $link->duration_minutes }} minutos · {{ \App\Support\AgendaLabels::locationType($link->location_type) }}</p>
            @if ($link->description)
                <p class="mt-3 text-sm leading-6 text-slate-600">{{ $link->description }}</p>
            @endif
            @if ($link->location)
                <p class="mt-2 break-all text-sm text-teal-800">{{ $link->location }}</p>
            @endif

            <div class="mt-6 border-t border-slate-200/70 pt-6">
                <div class="mb-4 flex items-center justify-between">
                    <button type="button" wire:click="previousMonth" class="rounded-lg px-3 py-1 text-lg leading-none text-slate-600 hover:bg-slate-100" aria-label="Mes anterior">‹</button>
                    <h2 class="font-semibold capitalize text-navy">{{ $monthLabel }}</h2>
                    <button type="button" wire:click="nextMonth" class="rounded-lg px-3 py-1 text-lg leading-none text-slate-600 hover:bg-slate-100" aria-label="Mes siguiente">›</button>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-xs text-slate-500">
                    @foreach ($weekdayLabels as $weekday)
                        <div class="py-1">{{ $weekday }}</div>
                    @endforeach
                </div>
                <div class="mt-1 grid grid-cols-7 gap-1">
                    @foreach ($days as $day)
                        <button type="button" wire:click="selectDay('{{ $day['date'] }}')" @disabled(! $day['open'])
                                class="aspect-square rounded-full text-sm {{ $selectedDate === $day['date'] ? 'bg-navy font-semibold text-white' : ($day['open'] ? 'bg-teal-50 font-semibold text-teal-800 hover:bg-teal-100' : 'text-slate-300') }} {{ $day['inMonth'] ? '' : 'opacity-50' }}">
                            {{ $day['label'] }}
                        </button>
                    @endforeach
                </div>
                <p class="mt-4 text-xs text-slate-500">Los horarios se muestran en {{ $timezone }}.</p>
            </div>
        </section>

        {{-- Derecha: horas --}}
        <section class="border-t border-slate-200/70 p-6 sm:p-8 lg:border-t-0">
            @if ($booked)
                <div class="flex h-full flex-col justify-center py-8 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-teal-100 text-teal-700">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <h2 class="mt-4 text-xl font-semibold text-navy">Reserva confirmada</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ $whenLabel }}</p>
                    <p class="mt-2 text-sm text-slate-600">Enviamos el detalle a {{ $guestEmail }}. Desde ese correo puedes cancelar si cambia tu plan.</p>
                </div>
            @elseif ($selectedSlot)
                <div class="flex h-full flex-col">
                    <button type="button" wire:click="clearSlot"
                            class="inline-flex w-fit items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-navy">
                        <span aria-hidden="true">←</span> Cambiar hora
                    </button>

                    <h3 class="mt-4 text-xs font-medium uppercase tracking-[0.18em] text-slate-500">Completa tu reserva</h3>
                    @if ($selectedLabel)
                        <p class="mt-1 text-lg font-semibold text-navy first-letter:uppercase">{{ $selectedLabel }}</p>
                    @endif
                    <p class="mt-1 text-sm text-teal-800">Hora seleccionada: <span class="font-semibold">{{ \Carbon\Carbon::parse($selectedSlot)->format('H:i') }}</span></p>
                    @error('selectedSlot') <p class="mt-2 text-xs text-rose-600">{{ $message }}</p> @enderror

                    <form wire:submit="confirm" class="mt-6 flex flex-1 flex-col space-y-3">
                        <label class="block text-sm">
                            <span class="text-slate-600">Nombre</span>
                            <input type="text" wire:model="guestName" class="mt-1 w-full">
                            @error('guestName') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm">
                            <span class="text-slate-600">Correo</span>
                            <input type="email" wire:model="guestEmail" class="mt-1 w-full">
                            @error('guestEmail') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm">
                            <span class="text-slate-600">Teléfono</span>
                            <input type="tel" wire:model="guestPhone" class="mt-1 w-full">
                        </label>
                        <label class="block text-sm">
                            <span class="text-slate-600">Nota</span>
                            <textarea wire:model="guestNote" rows="3" class="mt-1 w-full"></textarea>
                        </label>
                        <button class="mt-auto w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-medium text-white" wire:loading.attr="disabled">Confirmar reserva</button>
                    </form>
                </div>
            @else
                <h3 class="text-xs font-medium uppercase tracking-[0.18em] text-slate-500">Horarios disponibles</h3>
                @if ($selectedLabel)
                    <p class="mt-1 text-lg font-semibold text-navy first-letter:uppercase">{{ $selectedLabel }}</p>
                @endif
                @error('selectedSlot') <p class="mt-2 text-xs text-rose-600">{{ $message }}</p> @enderror

                <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @forelse ($slots as $slot)
                        <button type="button" wire:click="$set('selectedSlot', '{{ $slot['start'] }}')"
                                class="rounded-xl border border-slate-200 bg-white px-2 py-3 text-sm font-semibold text-navy hover:border-teal-400">
                            {{ $slot['label'] }}
                        </button>
                    @empty
                        <p class="col-span-full rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">No hay horarios libres este día. Elige otro día del calendario.</p>
                    @endforelse
                </div>
            @endif
        </section>
    </div>
</div>
