<div class="space-y-6">
    <livewire:agenda.calendar-modal />
    <livewire:agenda.meeting-modal />
    <livewire:agenda.meeting-detail-modal />

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2">
            @foreach (['upcoming' => 'Próximas', 'past' => 'Pasadas', 'cancelled' => 'Canceladas'] as $key => $label)
                <button type="button" wire:click="$set('filter', '{{ $key }}')" class="rounded-full px-3 py-1 text-sm {{ $filter === $key ? 'bg-navy text-white' : 'border border-slate-200 bg-white text-slate-600' }}">{{ $label }}</button>
            @endforeach
        </div>
        <button type="button" wire:click="$dispatchTo('agenda.meeting-modal', 'open-meeting')" class="rounded-lg bg-teal-600 px-3 py-2 text-sm font-medium text-white">Nueva reunión</button>
    </div>

    @include('livewire.agenda.partials.calendar-filter')

    <ul class="space-y-3">
        @forelse ($meetings as $meeting)
            @include('livewire.agenda.partials.meeting-card', ['meeting' => $meeting, 'guestCount' => $meeting->guests->count()])
        @empty
            <li class="rounded-2xl border border-white/70 bg-white px-4 py-12 text-center shadow-sm">
                <div class="font-medium text-navy">No hay reuniones en este filtro</div>
                <p class="mt-1 text-sm text-slate-500">Prueba con otra pestaña o crea una nueva reunión.</p>
            </li>
        @endforelse
    </ul>
    @if ($meetings->hasPages())
        <div class="rounded-2xl border border-white/70 bg-white px-4 py-3 shadow-sm">{{ $meetings->links() }}</div>
    @endif
</div>
