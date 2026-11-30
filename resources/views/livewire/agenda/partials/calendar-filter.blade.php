<div class="flex flex-wrap items-center gap-2">
    <button type="button" wire:click="$set('calendarId', 'all')"
            class="rounded-full px-3 py-1 text-sm {{ $calendarId === 'all' ? 'bg-navy text-white' : 'border border-slate-200 bg-white text-slate-600' }}">
        Todos los calendarios
    </button>
    @foreach ($calendars as $calendar)
        @php $selected = (string) $calendarId === (string) $calendar->id; @endphp
        <button type="button" wire:click="$set('calendarId', '{{ $calendar->id }}')"
                class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-sm {{ $selected ? 'border-transparent text-white' : 'border-slate-200 bg-white text-slate-700' }}"
                @if ($selected) style="background: {{ $calendar->swatch() }}" @endif>
            <span class="h-2.5 w-2.5 rounded-full {{ $selected ? 'bg-white' : '' }}" @unless ($selected) style="background: {{ $calendar->swatch() }}" @endunless></span>
            {{ $calendar->name }}
        </button>
    @endforeach
    <button type="button" wire:click="$dispatch('open-calendar')"
            class="rounded-full border border-dashed border-slate-300 px-3 py-1 text-sm text-teal-700">
        Nuevo calendario
    </button>
</div>
