<?php

namespace App\Livewire\Agenda;

use App\Enums\GuestStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Calendar;
use App\Models\Meeting;
use App\Services\Agenda\MeetingService;
use App\Support\AgendaLabels;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Reunión')]
class MeetingShow extends Component
{
    public Meeting $meeting;

    public string $title = '';

    public ?int $calendar_id = null;

    public string $starts_at = '';

    public int $duration = 30;

    public string $location = '';

    public string $description = '';

    public string $kind = 'individual';

    public string $invite_name = '';

    public string $invite_email = '';

    public bool $canEdit = false;

    public function mount(Meeting $meeting): void
    {
        $this->meeting = $meeting->load('guests', 'person', 'calendar', 'organizer');
        $this->canEdit = (bool) auth()->user()?->canEditMeeting($this->meeting);
        $this->fillForm();
    }

    public function save(MeetingService $meetings): void
    {
        abort_unless($this->canEditMeeting(), 403);

        if ($this->meeting->status->value !== 'scheduled') {
            return;
        }

        $data = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'calendar_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'duration' => ['required', 'integer', 'min:5', 'max:480'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'kind' => ['required', 'in:'.implode(',', array_keys(AgendaLabels::kinds()))],
        ]);

        $calendar = Calendar::query()
            ->where('user_id', $this->meeting->user_id)
            ->findOrFail($data['calendar_id']);

        try {
            $meetings->update($this->meeting, $calendar, $data);
        } catch (SlotUnavailableException $exception) {
            $this->addError('starts_at', $exception->getMessage());

            return;
        }

        $this->reload();
        session()->flash('status', 'Reunión actualizada.');
    }

    public function invite(MeetingService $meetings): void
    {
        abort_unless($this->canEditMeeting(), 403);

        $this->validate([
            'invite_name' => ['nullable', 'string', 'max:120'],
            'invite_email' => ['required', 'email', 'max:255'],
        ]);

        try {
            $meetings->invite($this->meeting, $this->invite_name, $this->invite_email);
        } catch (ValidationException $exception) {
            throw $exception;
        }

        $this->invite_name = '';
        $this->invite_email = '';
        $this->reload();
        session()->flash('status', 'Invitación enviada.');
    }

    public function resend(int $guestId, MeetingService $meetings): void
    {
        abort_unless($this->canEditMeeting(), 403);
        $guest = $this->meeting->guests()->findOrFail($guestId);
        $meetings->resend($guest);
        session()->flash('status', 'Aviso reenviado.');
    }

    public function cancel(MeetingService $meetings): void
    {
        abort_unless($this->canEditMeeting(), 403);
        $meetings->cancel($this->meeting, 'Cancelada por el organizador.');
        $this->reload();
        session()->flash('status', 'Reunión cancelada.');
    }

    public function complete(MeetingService $meetings): void
    {
        abort_unless($this->canEditMeeting(), 403);
        $meetings->complete($this->meeting);
        $this->reload();
        session()->flash('status', 'Reunión marcada como realizada.');
    }

    public function render()
    {
        return view('livewire.agenda.meeting-show', [
            'calendars' => Calendar::query()
                ->where('user_id', $this->meeting->user_id)
                ->orderBy('name')
                ->get(),
            'kinds' => AgendaLabels::kinds(),
            'guestLabels' => GuestStatus::cases(),
            'canEdit' => $this->canEdit,
        ]);
    }

    private function canEditMeeting(): bool
    {
        return (bool) auth()->user()?->canEditMeeting($this->meeting);
    }

    private function fillForm(): void
    {
        $this->title = $this->meeting->title;
        $this->calendar_id = $this->meeting->calendar_id;
        $this->starts_at = $this->meeting->localStart()->format('Y-m-d\TH:i');
        $this->duration = max(5, (int) abs($this->meeting->starts_at->diffInMinutes($this->meeting->ends_at)));
        $this->location = $this->meeting->location ?? '';
        $this->description = $this->meeting->description ?? '';
        $this->kind = $this->meeting->kind;
    }

    private function reload(): void
    {
        $this->meeting->refresh()->load('guests', 'person', 'calendar', 'organizer');
        $this->canEdit = $this->canEditMeeting();
        $this->fillForm();
    }
}
