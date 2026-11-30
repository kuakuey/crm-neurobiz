<div>
    <livewire:agenda.calendar-modal />

    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-navy">Enlaces públicos</h2>
            <button type="button" wire:click="createNew" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white">Nuevo enlace</button>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            @forelse ($links as $link)
                <button type="button" wire:click="edit({{ $link->id }})" class="block w-full rounded-2xl border bg-white p-4 text-left shadow-sm {{ $showForm && $editingId === $link->id ? 'border-teal-500' : 'border-slate-200' }}">
                    <div class="font-medium">{{ $link->name }}</div>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">
                            <span class="h-2 w-2 rounded-full" style="background: {{ $link->calendar?->swatch() ?? '#7c3aed' }}"></span>
                            {{ $link->calendar?->name ?? 'Sin calendario' }}
                        </span>
                        <span>{{ $link->duration_minutes }} min</span>
                        <span>{{ $link->is_active ? 'Activo' : 'Inactivo' }}</span>
                    </div>
                </button>
            @empty
                <p class="text-sm text-slate-500">Crea un enlace para que otras personas reserven en tu agenda.</p>
            @endforelse
        </div>
    </div>

    @if ($showForm)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="cancel">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="cancel" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="link-modal-title">
                <form wire:submit="save" class="flex min-h-0 flex-1 flex-col">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                        <h2 id="link-modal-title" class="text-lg font-semibold text-navy">{{ $editingId ? 'Editar enlace' : 'Nuevo enlace' }}</h2>
                        <button type="button" wire:click="cancel" class="text-sm text-slate-500">Cerrar</button>
                    </div>
                    <div class="space-y-4 overflow-y-auto px-6 py-4">
                        <label class="block text-sm">
                            <span class="text-slate-600">Nombre</span>
                            <input type="text" wire:model="name" class="mt-1 w-full">
                            @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm">
                            <span class="text-slate-600">Dirección pública</span>
                            <input type="text" wire:model="slug" placeholder="se genera sola si la dejas vacía" class="mt-1 w-full">
                            @error('slug') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm">
                            <span class="text-slate-600">Descripción para el invitado</span>
                            <textarea wire:model="description" rows="2" class="mt-1 w-full"></textarea>
                        </label>
                        <div>
                            <span class="text-sm text-slate-600">Persona / calendario</span>
                            <p class="mt-0.5 text-xs text-slate-500">El enlace usa el horario y la disponibilidad de este calendario.</p>
                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                @forelse ($calendars->where('is_active', true) as $calendar)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 text-sm {{ (string) $calendar_id === (string) $calendar->id ? 'border-teal-500 bg-teal-50' : 'border-slate-200 bg-white' }}">
                                        <input type="radio" wire:model.live="calendar_id" value="{{ $calendar->id }}" class="sr-only">
                                        <span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $calendar->swatch() }}"></span>
                                        <span class="min-w-0">
                                            <span class="block font-medium text-navy">{{ $calendar->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $calendar->timezone }}</span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-sm text-rose-600">No hay calendarios activos. Crea uno antes de publicar un enlace.</p>
                                @endforelse
                            </div>
                            @error('calendar_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="block text-sm">
                                <span class="text-slate-600">Duración</span>
                                <select wire:model="duration_minutes" class="mt-1 w-full">
                                    @foreach ([15, 30, 45, 60, 90] as $minutes)
                                        <option value="{{ $minutes }}">{{ $minutes }} min</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Tipo</span>
                                <select wire:model="kind" class="mt-1 w-full">
                                    @foreach ($kinds as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Modalidad</span>
                                <select wire:model="location_type" class="mt-1 w-full">
                                    @foreach ($locationTypes as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <label class="block text-sm">
                            <span class="text-slate-600">Enlace o dirección</span>
                            <input type="text" wire:model="location" class="mt-1 w-full" placeholder="https://meet.google.com/...">
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-teal-600">
                            Enlace activo
                        </label>
                        @if ($editingId && $slug)
                            <div class="rounded-xl bg-slate-50 p-3 text-sm" x-data="{ copied: false }">
                                <div class="text-slate-500">Comparte este enlace. Solo muestra horarios libres, nunca el detalle de otras reuniones.</div>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <code class="break-all text-navy">{{ route('agenda.book', $slug) }}</code>
                                    <button type="button" class="text-teal-700" @click="navigator.clipboard.writeText(@js(route('agenda.book', $slug))); copied = true">
                                        <span x-show="!copied">Copiar</span>
                                        <span x-show="copied" x-cloak>Copiado</span>
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-6 py-4">
                        <button type="button" wire:click="cancel" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancelar</button>
                        @if ($editingId)
                            <button type="button" wire:click="toggle({{ $editingId }})" class="rounded-lg border border-slate-200 px-4 py-2 text-sm">{{ $is_active ? 'Desactivar' : 'Activar' }}</button>
                            <button type="button" wire:click="delete({{ $editingId }})" wire:confirm="¿Eliminar este enlace?" class="rounded-lg px-4 py-2 text-sm text-rose-700">Eliminar</button>
                        @endif
                        <button class="rounded-lg bg-navy px-4 py-2 text-sm text-white">Guardar enlace</button>
                    </div>
                </form>
            </div>
        </div>
        @endteleport
    @endif
</div>
