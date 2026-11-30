<div>
    @if ($open && $meeting)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex h-dvh min-h-full items-center justify-center overflow-y-auto p-4" wire:keydown.escape.window="close">
            <button type="button" class="fixed inset-0 bg-slate-900/50" wire:click="close" aria-label="Cerrar"></button>
            <div class="relative z-10 my-auto flex max-h-[min(90dvh,100%)] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl" role="dialog" aria-modal="true" aria-labelledby="meeting-detail-title">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <div class="min-w-0">
                        <h2 id="meeting-detail-title" class="truncate text-lg font-semibold text-navy">{{ $meeting->title }}</h2>
                        <p class="mt-0.5 text-sm text-slate-500">{{ $meeting->whenLabel() }} · {{ $meeting->status->label() }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if ($canEdit && $meeting->status->value === 'scheduled')
                            <button type="button" wire:click="complete" class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm">Realizada</button>
                            <button type="button" wire:click="cancel" wire:confirm="¿Cancelar esta reunión?" class="rounded-lg px-3 py-1.5 text-sm text-rose-700">Cancelar</button>
                        @elseif (! $canEdit)
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Solo lectura</span>
                        @endif
                        <button type="button" wire:click="close" class="text-sm text-slate-500">Cerrar</button>
                    </div>
                </div>

                <div class="grid gap-6 overflow-y-auto px-6 py-4 lg:grid-cols-5">
                    @php $locked = ! $canEdit || $meeting->status->value !== 'scheduled'; @endphp
                    <form wire:submit="save" class="space-y-3 lg:col-span-3">
                        <label class="block text-sm">
                            <span class="text-slate-600">Título</span>
                            <input type="text" wire:model="title" class="mt-1 w-full" @disabled($locked)>
                        </label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="block text-sm">
                                <span class="text-slate-600">Calendario</span>
                                <select wire:model="calendar_id" class="mt-1 w-full" @disabled($locked)>
                                    @foreach ($calendars as $calendar)
                                        <option value="{{ $calendar->id }}">{{ $calendar->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Tipo</span>
                                <select wire:model="kind" class="mt-1 w-full" @disabled($locked)>
                                    @foreach ($kinds as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Inicio</span>
                                <input type="datetime-local" wire:model="starts_at" class="mt-1 w-full" @disabled($locked)>
                                @error('starts_at') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </label>
                            <label class="block text-sm">
                                <span class="text-slate-600">Duración (min)</span>
                                <input type="number" wire:model="duration" class="mt-1 w-full" @disabled($locked)>
                            </label>
                        </div>
                        <label class="block text-sm">
                            <span class="text-slate-600">Lugar o enlace</span>
                            <input type="text" wire:model="location" class="mt-1 w-full" @disabled($locked)>
                        </label>
                        <label class="block text-sm">
                            <span class="text-slate-600">Descripción</span>
                            <textarea wire:model="description" rows="3" class="mt-1 w-full" @disabled($locked)></textarea>
                        </label>
                        @if ($meeting->guest_note)
                            <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">Nota del invitado: {{ $meeting->guest_note }}</p>
                        @endif
                        @if ($meeting->person)
                            <p class="text-sm">Contacto: <a href="{{ route('people.show', $meeting->person) }}" wire:navigate class="text-teal-700">{{ $meeting->person->name }}</a></p>
                        @endif
                        @if ($canEdit && $meeting->status->value === 'scheduled')
                            <button class="rounded-lg bg-navy px-4 py-2 text-sm text-white">Guardar cambios</button>
                        @endif
                    </form>

                    <section class="lg:col-span-2">
                        <h3 class="font-semibold text-navy">Participantes</h3>
                        <ul class="mt-3 divide-y divide-slate-100 text-sm">
                            @forelse ($meeting->guests as $guest)
                                <li class="py-3">
                                    <div class="font-medium">{{ $guest->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $guest->email }} · {{ $guest->status->label() }}</div>
                                    @if ($canEdit && $meeting->status->value === 'scheduled')
                                        <button type="button" wire:click="resend({{ $guest->id }})" class="mt-1 text-xs text-teal-700">Reenviar</button>
                                    @endif
                                </li>
                            @empty
                                <li class="py-3 text-slate-500">Todavía no hay invitados.</li>
                            @endforelse
                        </ul>
                        @if ($canEdit && $meeting->status->value === 'scheduled')
                            <form wire:submit="invite" class="mt-4 space-y-2">
                                <input type="text" wire:model="invite_name" placeholder="Nombre" class="w-full">                                <input type="email" wire:model="invite_email" placeholder="Correo" class="w-full">
                                @error('invite_email') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                                <button class="w-full rounded-lg bg-teal-600 py-2 text-sm text-white">Invitar</button>
                            </form>
                        @endif
                    </section>
                </div>
            </div>
        </div>
        @endteleport
    @endif
</div>
