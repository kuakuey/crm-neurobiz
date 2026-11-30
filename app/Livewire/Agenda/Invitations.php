<?php

namespace App\Livewire\Agenda;

use App\Enums\GuestStatus;
use App\Enums\MeetingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\MeetingGuest;
use App\Services\Agenda\MeetingService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Invitaciones')]
class Invitations extends Component
{
    public string $tab = 'received';

    public function confirm(int $id, MeetingService $meetings): void
    {
        $this->answer($id, GuestStatus::Confirmed, $meetings);
    }

    public function decline(int $id, MeetingService $meetings): void
    {
        $this->answer($id, GuestStatus::Declined, $meetings);
    }

    public function render()
    {
        $user = auth()->user();

        $received = MeetingGuest::query()
            ->with('meeting.organizer')
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)->orWhere('email', strtolower($user->email));
            })
            ->whereHas('meeting', fn ($query) => $query->where('user_id', '!=', $user->id))
            ->latest()
            ->limit(40)
            ->get();

        $sent = MeetingGuest::query()
            ->with('meeting')
            ->whereHas('meeting', fn ($query) => $query->where('user_id', $user->id)->where('status', MeetingStatus::Scheduled))
            ->latest()
            ->limit(40)
            ->get();

        return view('livewire.agenda.invitations', [
            'received' => $received,
            'sent' => $sent,
        ]);
    }

    private function answer(int $id, GuestStatus $status, MeetingService $meetings): void
    {
        $user = auth()->user();
        $guest = MeetingGuest::query()
            ->whereKey($id)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)->orWhere('email', strtolower($user->email));
            })
            ->firstOrFail();

        try {
            $meetings->respond($guest, $status);
        } catch (SlotUnavailableException $exception) {
            $this->addError('tab', $exception->getMessage());

            return;
        }

        session()->flash('status', 'Respuesta registrada.');
    }
}
