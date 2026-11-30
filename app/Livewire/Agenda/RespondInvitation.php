<?php

namespace App\Livewire\Agenda;

use App\Enums\GuestStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\MeetingGuest;
use App\Services\Agenda\MeetingService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Invitación')]
class RespondInvitation extends Component
{
    public MeetingGuest $guest;

    public function mount(string $token): void
    {
        $this->guest = MeetingGuest::query()
            ->with('meeting.organizer')
            ->where('token', $token)
            ->firstOrFail();
    }

    public function confirm(MeetingService $meetings): void
    {
        $this->answer($meetings, GuestStatus::Confirmed);
    }

    public function decline(MeetingService $meetings): void
    {
        $this->answer($meetings, GuestStatus::Declined);
    }

    public function cancelBooking(MeetingService $meetings): void
    {
        $this->answer($meetings, GuestStatus::Cancelled);
    }

    public function render()
    {
        $this->guest->loadMissing('meeting.organizer');

        return view('livewire.agenda.respond');
    }

    private function answer(MeetingService $meetings, GuestStatus $status): void
    {
        try {
            $meetings->respond($this->guest, $status);
        } catch (SlotUnavailableException $exception) {
            $this->addError('guest', $exception->getMessage());

            return;
        }

        $this->guest->refresh()->load('meeting.organizer');
        session()->flash('status', 'Tu respuesta quedó registrada.');
    }
}
