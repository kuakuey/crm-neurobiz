<div class="space-y-3" @if (request()->boolean('nuevo')) wire:init="$dispatch('open-calendar')" @endif>
    <livewire:agenda.calendar-modal />

    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-semibold text-navy">Calendarios</h2>
            <p class="text-sm text-slate-500">Administración de calendarios: ver, gestionar y eliminar.</p>
        </div>
        <button type="button" wire:click="createNew" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white">Nuevo calendario</button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        @forelse ($calendars as $calendar)
            @php $canEditCalendar = auth()->user()?->canEditCalendar($calendar); @endphp
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2">
                    <span class="h-3 w-3 rounded-full" style="background: {{ $calendar->color }}"></span>
                    <span class="font-medium">{{ $calendar->name }}</span>
                </div>
                <div class="mt-1 space-y-0.5 text-xs text-slate-500">
                    <div>Propietario: {{ $calendar->user?->name ?? 'Sin asignar' }}</div>
                    <div>
                        {{ $calendar->is_active ? 'Activo' : 'Inactivo' }}
                        · {{ $calendar->meetings_count }} {{ $calendar->meetings_count === 1 ? 'evento' : 'eventos' }}
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    @if ($canEditCalendar)
                        <button type="button" wire:click="edit({{ $calendar->id }})" class="text-sm text-teal-700">Editar</button>
                    @else
                        <span class="text-xs font-medium text-slate-500">Solo lectura</span>
                    @endif
                    @if ($canDelete)
                        <button type="button" wire:click="delete({{ $calendar->id }})" wire:confirm="¿Eliminar este calendario?" class="text-sm text-rose-700">Eliminar</button>
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center sm:col-span-2">
                <p class="text-sm text-slate-600">Crea un calendario y elige el nombre que quieras.</p>
                <button type="button" wire:click="createNew" class="mt-3 rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white">Nuevo calendario</button>
            </div>
        @endforelse
    </div>
</div>
