<div>
    @if ($open)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="cancel">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="cancel" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="calendar-modal-title">
                <form wire:submit="save" class="flex min-h-0 flex-1 flex-col">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                        <h2 id="calendar-modal-title" class="text-lg font-semibold text-navy">{{ $editingId ? 'Editar calendario' : 'Nuevo calendario' }}</h2>
                        <div class="flex items-center gap-3">
                            @if ($editingId)
                                <button type="button" wire:click="toggle({{ $editingId }})" class="text-sm text-slate-600">{{ $is_active ? 'Desactivar' : 'Activar' }}</button>
                            @endif
                            <button type="button" wire:click="cancel" class="text-sm text-slate-500">Cerrar</button>
                        </div>
                    </div>

                    <div class="space-y-4 overflow-y-auto px-6 py-4">
                        <label class="block text-sm">
                            <span class="text-slate-600">Nombre</span>
                            <input type="text" wire:model="name" class="mt-1 w-full" placeholder="Ej. Comercial, Coaching…">
                            @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </label>
                        <label class="block text-sm">
                            <span class="text-slate-600">Descripción</span>
                            <textarea wire:model="description" rows="2" class="mt-1 w-full"></textarea>
                        </label>

                        <div>
                            <div class="text-sm text-slate-600">Color</div>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($colors as $hex => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" wire:model="color" value="{{ $hex }}" class="peer sr-only">
                                        <span class="block h-7 w-7 rounded-full ring-offset-2 peer-checked:ring-2 peer-checked:ring-navy" style="background: {{ $hex }}" title="{{ $label }}"></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="block text-sm">
                                <span class="text-slate-600">Zona horaria</span>
                                <select wire:model="timezone" class="mt-1 w-full">
                                    @foreach ($timezones as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Intervalo de reservas</span>
                                <select wire:model="slot_interval_minutes" class="mt-1 w-full">
                                    @foreach ([15, 20, 30, 60] as $minutes)
                                        <option value="{{ $minutes }}">{{ $minutes }} min</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Anticipación mínima (min)</span>
                                <input type="number" wire:model="min_notice_minutes" min="0" class="mt-1 w-full">
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Máximo por día</span>
                                <input type="number" wire:model="maxMeetings" min="1" placeholder="Sin límite" class="mt-1 w-full">
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Descanso antes (min)</span>
                                <input type="number" wire:model="buffer_before_minutes" min="0" class="mt-1 w-full">
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Descanso después (min)</span>
                                <input type="number" wire:model="buffer_after_minutes" min="0" class="mt-1 w-full">
                            </label>
                        </div>

                        <div>
                            <div class="text-sm font-medium text-navy">Horario semanal</div>
                            <p class="mt-1 text-xs text-slate-500">Los días apagados no aceptan reservas públicas.</p>
                            @error('hours') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            <div class="mt-3 space-y-2">
                                @foreach ($weekdays as $number => $label)
                                    <div class="grid grid-cols-[1fr_auto_auto] items-center gap-2 text-sm">
                                        <label class="flex items-center gap-2">
                                            <input type="checkbox" wire:model="hours.{{ $number }}.enabled" class="rounded border-slate-300 text-teal-600">
                                            {{ $label }}
                                        </label>
                                        <input type="time" wire:model="hours.{{ $number }}.starts_at">
                                        <input type="time" wire:model="hours.{{ $number }}.ends_at">
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        @if ($editingId)
                            <div class="border-t border-slate-100 pt-4">
                                <h3 class="font-semibold text-navy">Fechas especiales</h3>
                                <p class="mt-1 text-sm text-slate-500">Bloquea un día o reemplaza el horario solo en esa fecha. Afecta a los enlaces públicos.</p>
                                <div class="mt-4 grid gap-3 md:grid-cols-5">
                                    <input type="date" wire:model="overrideDate">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" wire:model="overrideBlocked" class="rounded border-slate-300 text-teal-600">
                                        Bloquear día
                                    </label>
                                    <input type="time" wire:model="overrideStart">
                                    <input type="time" wire:model="overrideEnd">
                                    <button type="button" wire:click="addOverride" class="rounded-lg bg-teal-600 px-3 py-2 text-sm text-white">Agregar</button>
                                    <input type="text" wire:model="overrideReason" placeholder="Motivo" class="md:col-span-5">
                                    @error('overrideDate') <span class="text-xs text-rose-600 md:col-span-5">{{ $message }}</span> @enderror
                                    @error('overrideEnd') <span class="text-xs text-rose-600 md:col-span-5">{{ $message }}</span> @enderror
                                </div>
                                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                                    @forelse ($overrides as $override)
                                        <li class="flex items-center justify-between py-2">
                                            <span>
                                                {{ $override->date->format('d/m/Y') }}
                                                · {{ $override->is_blocked ? 'Bloqueado' : $override->startsLabel().'–'.$override->endsLabel() }}
                                                @if ($override->reason) · {{ $override->reason }} @endif
                                            </span>
                                            <button type="button" wire:click="removeOverride({{ $override->id }})" class="text-rose-700">Quitar</button>
                                        </li>
                                    @empty
                                        <li class="py-3 text-slate-500">Sin excepciones.</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-6 py-4">
                        <button type="button" wire:click="cancel" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancelar</button>
                        @if ($editingId && $canDelete)
                            <button type="button" wire:click="delete({{ $editingId }})" wire:confirm="¿Eliminar este calendario?" class="rounded-lg px-4 py-2 text-sm text-rose-700">Eliminar</button>
                        @endif
                        <button class="rounded-lg bg-navy px-4 py-2 text-sm text-white">Guardar calendario</button>
                    </div>
                </form>
            </div>
        </div>
        @endteleport
    @endif
</div>
