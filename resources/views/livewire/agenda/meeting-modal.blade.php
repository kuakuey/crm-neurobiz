<div>
    @if ($open)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="cancel">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="cancel" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="meeting-modal-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 id="meeting-modal-title" class="text-lg font-semibold text-navy">Nueva reunión</h2>
                    <button type="button" wire:click="cancel" class="text-sm text-slate-500">Cerrar</button>
                </div>
                <form wire:submit="save" class="grid gap-3 overflow-y-auto px-6 py-4 md:grid-cols-2">
                    <label class="block text-sm md:col-span-2">
                        <span class="text-slate-600">Título</span>
                        <input type="text" wire:model="title" class="mt-1 w-full">
                        @error('title') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Calendario</span>
                        <select wire:model="calendar_id" class="mt-1 w-full">
                            @foreach ($calendars as $calendar)
                                <option value="{{ $calendar->id }}">{{ $calendar->name }}</option>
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
                        <span class="text-slate-600">Inicio</span>
                        <input type="datetime-local" wire:model="starts_at" class="mt-1 w-full">
                        @error('starts_at') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Duración (min)</span>
                        <input type="number" wire:model="duration" min="5" class="mt-1 w-full">
                    </label>
                    <label class="block text-sm md:col-span-2">
                        <span class="text-slate-600">Lugar o enlace</span>
                        <input type="text" wire:model="location" class="mt-1 w-full" placeholder="https:// o dirección">
                    </label>
                    <label class="block text-sm md:col-span-2">
                        <span class="text-slate-600">Descripción</span>
                        <textarea wire:model="description" rows="2" class="mt-1 w-full"></textarea>
                    </label>
                    <div class="md:col-span-2">
                        <div class="text-sm text-slate-600">Contacto del CRM</div>
                        @if ($person_id)
                            <div class="mt-1 flex items-center gap-2 text-sm">
                                <span class="font-medium">{{ $personLabel }}</span>
                                <button type="button" wire:click="clearPerson" class="text-teal-700">Quitar</button>
                            </div>
                        @else
                            <input type="search" wire:model.live.debounce.300ms="personQuery" placeholder="Buscar por nombre o correo" class="mt-1 w-full">
                            @if ($people->isNotEmpty())
                                <ul class="mt-1 overflow-hidden rounded-lg border border-slate-200">
                                    @foreach ($people as $person)
                                        <li>
                                            <button type="button" wire:click="pickPerson({{ $person->id }})" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50">
                                                {{ $person->name }} <span class="text-slate-500">{{ $person->email }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                    </div>
                    <label class="block text-sm">
                        <span class="text-slate-600">Invitar a</span>
                        <input type="text" wire:model="invite_name" placeholder="Nombre" class="mt-1 w-full">
                    </label>
                    <label class="block text-sm">
                        <span class="text-slate-600">Correo del invitado</span>
                        <input type="email" wire:model="invite_email" class="mt-1 w-full">
                        @error('invite_email') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                    </label>
                    <div class="flex justify-end gap-2 md:col-span-2">
                        <button type="button" wire:click="cancel" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancelar</button>
                        <button class="rounded-lg bg-navy px-4 py-2 text-sm text-white">Crear reunión</button>
                    </div>
                </form>
            </div>
        </div>
        @endteleport
    @endif
</div>
