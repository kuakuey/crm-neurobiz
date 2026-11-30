<?php

namespace App\Services\Agenda;

use App\Enums\GuestStatus;
use App\Mail\AgendaMessage;
use App\Models\Meeting;
use App\Models\MeetingGuest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AgendaNotifier
{
    public function booked(Meeting $meeting, MeetingGuest $guest, bool $tellOrganizer = true): void
    {
        $meeting->loadMissing('organizer', 'calendar');
        $when = $this->when($meeting);

        $this->send(
            $guest->email,
            'Reserva confirmada',
            'Tu reunión con '.$meeting->organizer->name.' quedó agendada.',
            $this->lines($meeting, $when),
            $guest->responseUrl(),
            'Ver o cancelar reserva',
        );

        if ($tellOrganizer && strcasecmp($meeting->organizer->email, $guest->email) !== 0) {
            $this->send(
                $meeting->organizer->email,
                'Nueva reserva: '.$meeting->title,
                $guest->name.' reservó un horario en tu agenda.',
                $this->lines($meeting, $when),
                route('agenda.meetings.show', $meeting),
                'Abrir reunión',
            );
        }
    }

    public function invited(Meeting $meeting, MeetingGuest $guest): void
    {
        $meeting->loadMissing('organizer');

        $this->send(
            $guest->email,
            'Invitación: '.$meeting->title,
            $meeting->organizer->name.' te invitó a una reunión.',
            $this->lines($meeting, $this->when($meeting)),
            $guest->responseUrl(),
            'Confirmar o rechazar',
        );
    }

    public function responded(Meeting $meeting, MeetingGuest $guest): void
    {
        $meeting->loadMissing('organizer');

        $this->send(
            $meeting->organizer->email,
            $guest->name.' '.$guest->status->label(),
            'Hubo una respuesta a '.$meeting->title.'.',
            array_merge(
                [$guest->name.' · '.$guest->email.' · '.$guest->status->label()],
                $this->lines($meeting, $this->when($meeting)),
            ),
            route('agenda.meetings.show', $meeting),
            'Abrir reunión',
        );
    }

    public function cancelled(Meeting $meeting, array $recipients, ?string $reason = null): void
    {
        $meeting->loadMissing('organizer');
        $lines = $this->lines($meeting, $this->when($meeting));
        if ($reason) {
            $lines[] = 'Motivo: '.$reason;
        }

        foreach (array_unique($recipients) as $email) {
            $this->send(
                $email,
                'Reunión cancelada: '.$meeting->title,
                'Esta reunión ya no se realizará.',
                $lines,
            );
        }
    }

    private function when(Meeting $meeting): string
    {
        return $meeting->whenLabel().' ('.$meeting->timezone.')';
    }

    private function lines(Meeting $meeting, string $when): array
    {
        $lines = [
            $meeting->title,
            $when,
        ];

        if ($meeting->location) {
            $lines[] = 'Lugar: '.$meeting->location;
        }

        if ($meeting->description) {
            $lines[] = $meeting->description;
        }

        return $lines;
    }

    private function send(
        string $email,
        string $headline,
        string $intro,
        array $lines,
        ?string $actionUrl = null,
        string $actionText = 'Abrir',
    ): void {
        if ($email === '') {
            return;
        }

        try {
            Mail::to($email)->send(new AgendaMessage($headline, $intro, $lines, $actionUrl, $actionText));
        } catch (Throwable $exception) {
            Log::warning('agenda.mail_failed', [
                'email' => $email,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function shouldNotify(GuestStatus $status): bool
    {
        return in_array($status, [GuestStatus::Pending, GuestStatus::Confirmed], true);
    }
}
