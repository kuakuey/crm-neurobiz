<div class="space-y-4" wire:poll.60s.visible>
    <style>
        .contacts-layout {
            display: grid;
            gap: 1rem;
            align-items: start;
        }
        @media (min-width: 1024px) {
            .contacts-layout {
                grid-template-columns: minmax(0, 22rem) minmax(0, 1fr);
            }
        }
        @media (min-width: 1280px) {
            .contacts-layout {
                grid-template-columns: minmax(0, 24rem) minmax(0, 1fr);
            }
        }
    </style>

    <livewire:people.person-modal wire:key="person-modal" />

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-navy">Contactos</h1>
            <p class="mt-1 text-sm text-slate-500">Elige un contacto para ver su ficha e historial.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input
                type="search"
                wire:model.live.debounce.300ms="q"
                placeholder="Buscar…"
                class="w-44 rounded-lg border-slate-300 text-sm sm:w-56"
            >
            <button type="button" wire:click="$dispatchTo('people.person-modal', 'open-person')" class="rounded-lg bg-navy px-3 py-2 text-sm font-medium text-white">
                Nueva persona
            </button>
        </div>
    </div>

    <div class="flex flex-wrap gap-2 text-sm">
        <button type="button" wire:click="$set('filtro', '')"
                class="rounded-full px-3 py-1.5 {{ $filtro === '' ? 'bg-navy text-white' : 'border border-slate-200 bg-white text-slate-700' }}">
            Todos
        </button>
        <button type="button" wire:click="$set('filtro', 'clientes')"
                class="rounded-full px-3 py-1.5 {{ $filtro === 'clientes' ? 'bg-navy text-white' : 'border border-slate-200 bg-white text-slate-700' }}">
            Clientes
        </button>
        <button type="button" wire:click="$set('filtro', 'seguimiento')"
                class="rounded-full px-3 py-1.5 {{ $filtro === 'seguimiento' ? 'bg-navy text-white' : 'border border-slate-200 bg-white text-slate-700' }}">
            En seguimiento
        </button>
        @if ($canViewUnassigned)
            <button type="button" wire:click="$set('filtro', 'sin-asignar')"
                    class="rounded-full px-3 py-1.5 {{ $filtro === 'sin-asignar' ? 'bg-navy text-white' : 'border border-slate-200 bg-white text-slate-700' }}">
                Leads sin asignar
            </button>
        @endif
    </div>

    @if ($assignError)
        <p class="text-sm text-red-600">{{ $assignError }}</p>
    @endif

    <div class="contacts-layout">
        {{-- Lista --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <ul class="max-h-[70vh] space-y-2 overflow-y-auto p-3">
                @forelse ($people as $person)
                    @php
                        $isSelected = $selectedPerson && $selectedPerson->id === $person->id;
                        $orgName = $person->primaryOrganization()?->name;
                        $status = $person->crmStatusLabel();
                    @endphp
                    <li>
                        <button
                            type="button"
                            wire:click="selectPerson({{ $person->id }})"
                            class="flex w-full items-center justify-between gap-3 rounded-xl px-3.5 py-3 text-left transition
                                {{ $isSelected
                                    ? 'bg-teal-50 ring-2 ring-teal-500/50'
                                    : 'bg-slate-50/80 hover:bg-slate-100' }}"
                        >
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-navy">{{ $person->name }}</span>
                                <span class="mt-0.5 block truncate text-xs text-slate-500">{{ $orgName ?: 'Sin empresa' }}</span>
                                @if ($person->requiresResponse())
                                    <span class="mt-1.5 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800">Por responder</span>
                                @endif
                            </span>
                            <span class="shrink-0 text-xs text-slate-500">{{ $status }}</span>
                        </button>
                    </li>
                @empty
                    <li class="px-3 py-10 text-center text-sm text-slate-500">No hay contactos en esta vista.</li>
                @endforelse
            </ul>
            @if ($people->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">{{ $people->links() }}</div>
            @endif
        </section>

        {{-- Ficha --}}
        <section class="min-h-[28rem] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($selectedPerson)
                @php
                    $org = $selectedPerson->primaryOrganization();
                    $role = $selectedPerson->primaryRole();
                    $subtitle = collect([$role, $org?->name])->filter()->implode(' · ') ?: 'Sin empresa asociada';
                    $status = $selectedPerson->crmStatusLabel();
                    $lastDeal = $selectedPerson->latestDeal();
                    $lastDealLabel = $lastDeal
                        ? collect([
                            $lastDeal->amount !== null ? '$'.number_format((float) $lastDeal->amount, 0, ',', '.') : null,
                            $lastDeal->owner?->name,
                        ])->filter()->implode(' · ')
                        : '—';
                    $isClientBadge = $status === 'Cliente';
                @endphp

                <div class="flex h-full flex-col p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-teal-100 text-sm font-semibold text-teal-800">
                                {{ $selectedPerson->initials() }}
                            </div>
                            <div class="min-w-0 pt-0.5">
                                <h2 class="truncate text-xl font-semibold text-navy">{{ $selectedPerson->name }}</h2>
                                <p class="mt-1 truncate text-sm text-slate-500">{{ $subtitle }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $isClientBadge ? 'bg-teal-100 text-teal-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $status }}
                        </span>
                    </div>

                    <dl class="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-slate-500">Correo</dt>
                            <dd class="mt-1 break-all text-sm text-slate-800">{{ $selectedPerson->email ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Teléfono</dt>
                            <dd class="mt-1 text-sm text-slate-800">{{ $selectedPerson->phone_e164 ?: ($selectedPerson->phone_raw ?: '—') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Ciudad</dt>
                            <dd class="mt-1 text-sm text-slate-800">{{ $org?->city ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Último negocio</dt>
                            <dd class="mt-1 text-sm text-slate-800">{{ $lastDealLabel }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Fuente</dt>
                            <dd class="mt-1 text-sm text-slate-800">{{ $selectedPerson->sourceLabel() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Gestor</dt>
                            <dd class="mt-1 text-sm text-slate-800">{{ $selectedPerson->owner?->name ?: 'Sin gestor' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Próxima acción</dt>
                            <dd class="mt-1 text-sm text-slate-800">
                                {{ $selectedPerson->next_action ?: '—' }}
                                @if ($selectedPerson->next_action_at)
                                    <span class="text-slate-500"> · {{ $selectedPerson->next_action_at->format('d/m/Y H:i') }}</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($filtro === 'sin-asignar' && $canViewUnassigned && ! $selectedPerson->owner_id)
                        <form wire:submit="assignOwner({{ $selectedPerson->id }})" class="mt-5 flex flex-wrap items-center gap-2">
                            <select wire:model="assignee.{{ $selectedPerson->id }}" class="rounded-lg border-slate-300 text-xs">
                                <option value="">Elegir gestor</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                            <button class="rounded-lg bg-navy px-2 py-1 text-xs text-white">Asignar</button>
                        </form>
                    @endif

                    <div class="mt-6 flex-1 border-t border-slate-100 pt-5">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-navy">Historial</h3>
                            <a href="{{ route('people.show', $selectedPerson) }}" wire:navigate class="text-xs font-medium text-teal-700 hover:underline">
                                Ver ficha completa
                            </a>
                        </div>

                        <ol class="relative space-y-4 border-l border-slate-200 pl-4">
                            @forelse ($selectedPerson->activities as $activity)
                                <li class="relative">
                                    <span class="absolute -left-[1.34rem] top-1.5 h-2.5 w-2.5 rounded-full bg-teal-500 ring-4 ring-white"></span>
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="text-sm text-slate-800">{{ $activity->title }}</p>
                                        <time class="shrink-0 text-xs text-slate-500">
                                            {{ $this->formatHistoryAt($activity->created_at) }}
                                        </time>
                                    </div>
                                    @if ($activity->body)
                                        <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $activity->body }}</p>
                                    @endif
                                </li>
                            @empty
                                <li class="text-sm text-slate-500">Sin actividades registradas.</li>
                            @endforelse
                        </ol>
                    </div>
                </div>
            @else
                <div class="flex h-full min-h-[28rem] items-center justify-center p-8 text-sm text-slate-500">
                    Elige un contacto para ver su ficha e historial.
                </div>
            @endif
        </section>
    </div>
</div>
