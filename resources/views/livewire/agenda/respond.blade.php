<section class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="text-sm text-slate-500">{{ $guest->meeting->organizer?->name }}</div>
    <h1 class="mt-1 text-2xl font-semibold text-navy">{{ $guest->meeting->title }}</h1>
    <p class="mt-3 text-sm text-slate-600">{{ $guest->meeting->whenLabel() }}</p>
    @if ($guest->meeting->location)
        <p class="mt-2 break-all text-sm text-teal-800">{{ $guest->meeting->location }}</p>
    @endif
    @if ($guest->meeting->description)
        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $guest->meeting->description }}</p>
    @endif

    <p class="mt-4 text-sm">Tu estado: <span class="font-medium">{{ $guest->status->label() }}</span></p>
    @error('guest') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror

    @if ($guest->meeting->status->value === 'scheduled')
        <div class="mt-5 flex flex-wrap gap-2">
            @if ($guest->status->value === 'pending')
                <button type="button" wire:click="confirm" class="rounded-lg bg-teal-600 px-4 py-2 text-sm text-white">Confirmar asistencia</button>
                <button type="button" wire:click="decline" class="rounded-lg border border-slate-200 px-4 py-2 text-sm">Rechazar</button>
            @elseif ($guest->status->value === 'confirmed')
                <button type="button" wire:click="cancelBooking" wire:confirm="¿Cancelar tu lugar en esta reunión?" class="rounded-lg border border-rose-200 px-4 py-2 text-sm text-rose-700">Cancelar mi reserva</button>
            @endif
        </div>
    @else
        <p class="mt-4 text-sm text-slate-500">Esta reunión está {{ strtolower($guest->meeting->status->label()) }}.</p>
    @endif
</section>
