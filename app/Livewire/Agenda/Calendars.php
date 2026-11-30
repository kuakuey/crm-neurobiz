<?php

namespace App\Livewire\Agenda;

use App\Models\Calendar;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Calendarios')]
class Calendars extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function createNew(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->dispatch('open-calendar');
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->canEditCalendar(Calendar::query()->findOrFail($id)), 403);
        $this->dispatch('open-calendar', id: $id);
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()?->canDeleteCalendar(), 403);

        $calendar = Calendar::query()->findOrFail($id);
        if ($calendar->meetings()->exists()) {
            session()->flash('status', 'Este calendario tiene reuniones. Cancélalas antes de eliminarlo.');

            return;
        }

        $calendar->bookingLinks()->delete();
        $calendar->availabilities()->delete();
        $calendar->overrides()->delete();
        $calendar->delete();
        session()->flash('status', 'Calendario eliminado.');
    }

    #[On('calendar-saved')]
    public function refreshList(): void
    {
        // Re-render list after modal save/delete.
    }

    public function render()
    {
        return view('livewire.agenda.calendars', [
            'calendars' => Calendar::query()
                ->with('user')
                ->withCount('meetings')
                ->orderBy('name')
                ->get(),
            'canDelete' => (bool) auth()->user()?->canDeleteCalendar(),
        ]);
    }
}
