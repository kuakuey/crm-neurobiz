<?php

namespace App\Services\Agenda;

use App\Enums\GuestStatus;
use App\Enums\MeetingStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Activity;
use App\Models\Calendar;
use App\Models\Meeting;
use App\Models\MeetingGuest;
use App\Models\Person;
use App\Models\User;
use App\Services\PersonMatcher;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MeetingService
{
    public function __construct(
        private AvailabilityService $availability,
        private AgendaNotifier $notifier,
        private PersonMatcher $people,
    ) {}

    public function schedule(
        User $organizer,
        Calendar $calendar,
        string $title,
        CarbonInterface $start,
        CarbonInterface $end,
        array $options = [],
        array $guests = [],
    ): Meeting {
        if ($calendar->user_id !== $organizer->id) {
            throw new SlotUnavailableException('No puedes agendar en un calendario de otra persona.');
        }

        return DB::transaction(function () use ($organizer, $calendar, $title, $start, $end, $options, $guests) {
            User::query()->whereKey($organizer->id)->lockForUpdate()->first();
            $this->availability->assertRange($calendar, $start, $end);

            $primary = $guests[0] ?? null;
            $createContact = ($options['source'] ?? 'manual') === 'booking';
            $person = $this->resolvePerson(
                $organizer,
                $options['person_id'] ?? null,
                $primary['name'] ?? null,
                $primary['email'] ?? null,
                $options['phone'] ?? null,
                $createContact,
            );

            if ($person) {
                foreach ($guests as $index => $guest) {
                    $guests[$index]['person_id'] = $guest['person_id'] ?? $person->id;
                }
            }

            $meeting = Meeting::query()->create([
                'user_id' => $organizer->id,
                'calendar_id' => $calendar->id,
                'booking_link_id' => $options['booking_link_id'] ?? null,
                'person_id' => $person?->id,
                'title' => $title,
                'description' => $options['description'] ?? null,
                'guest_note' => $options['guest_note'] ?? null,
                'location' => $options['location'] ?? null,
                'kind' => $options['kind'] ?? 'individual',
                'source' => $options['source'] ?? 'manual',
                'status' => MeetingStatus::Scheduled,
                'timezone' => $calendar->timezone,
                'starts_at' => $start,
                'ends_at' => $end,
            ]);

            if ($person) {
                $activity = Activity::query()->create([
                    'person_id' => $person->id,
                    'user_id' => $organizer->id,
                    'type' => 'meeting',
                    'title' => $title,
                    'body' => $options['description'] ?? null,
                    'due_at' => $start,
                ]);
                $meeting->activity_id = $activity->id;
                $meeting->save();
            }

            foreach ($guests as $guest) {
                $this->attachGuest($meeting, $guest, true);
            }

            return $meeting->load('guests', 'person');
        });
    }

    public function update(Meeting $meeting, Calendar $calendar, array $attributes): Meeting
    {
        if ($calendar->user_id !== $meeting->user_id) {
            throw new SlotUnavailableException('El calendario no pertenece al organizador.');
        }

        $start = Carbon::parse($attributes['starts_at'], $calendar->timezone);
        $end = $start->copy()->addMinutes(max(5, (int) $attributes['duration']));
        $this->availability->assertRange($calendar, $start, $end, $meeting->id);

        $meeting->fill([
            'calendar_id' => $calendar->id,
            'title' => $attributes['title'],
            'description' => $attributes['description'] ?? null,
            'location' => $attributes['location'] ?? null,
            'kind' => $attributes['kind'] ?? $meeting->kind,
            'timezone' => $calendar->timezone,
            'starts_at' => $start,
            'ends_at' => $end,
        ])->save();

        if ($meeting->activity) {
            $meeting->activity->fill([
                'title' => $meeting->title,
                'due_at' => $meeting->starts_at,
            ])->save();
        }

        return $meeting->refresh();
    }

    public function invite(Meeting $meeting, string $name, string $email, ?int $personId = null): MeetingGuest
    {
        $email = strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'invite_email' => 'Escribe un correo válido.',
            ]);
        }

        if ($meeting->guests()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'invite_email' => 'Esa persona ya está en la reunión.',
            ]);
        }

        $meeting->loadMissing('organizer');
        $person = $this->resolvePerson($meeting->organizer, $personId, $name, $email, null, true);

        if (! $meeting->person_id && $person) {
            $meeting->person_id = $person->id;
            $meeting->save();
        }

        return $this->attachGuest($meeting, [
            'name' => $name,
            'email' => $email,
            'person_id' => $person?->id,
            'status' => GuestStatus::Pending,
        ], true);
    }

    public function resend(MeetingGuest $guest): void
    {
        $guest->loadMissing('meeting.organizer');

        if ($guest->status === GuestStatus::Confirmed) {
            $this->notifier->booked($guest->meeting, $guest, false);

            return;
        }

        $this->notifier->invited($guest->meeting, $guest);
    }

    public function respond(MeetingGuest $guest, GuestStatus $status): void
    {
        if (! in_array($status, [GuestStatus::Confirmed, GuestStatus::Declined, GuestStatus::Cancelled], true)) {
            throw new SlotUnavailableException('Esa respuesta no es válida.');
        }

        $meeting = $guest->meeting()->with('guests')->firstOrFail();
        if ($meeting->status !== MeetingStatus::Scheduled) {
            throw new SlotUnavailableException('Esta reunión ya no admite respuestas.');
        }

        $guest->status = $status;
        $guest->responded_at = now();
        $guest->save();

        $stillGoing = $meeting->guests()
            ->whereKeyNot($guest->id)
            ->whereIn('status', [GuestStatus::Pending, GuestStatus::Confirmed])
            ->exists();

        if ($meeting->source === 'booking' && in_array($status, [GuestStatus::Declined, GuestStatus::Cancelled], true) && ! $stillGoing) {
            $this->cancel($meeting, 'El invitado canceló la reserva.', $guest);

            return;
        }

        $this->notifier->responded($meeting, $guest->fresh());
    }

    public function cancel(Meeting $meeting, ?string $reason = null, ?MeetingGuest $except = null): void
    {
        if ($meeting->status === MeetingStatus::Cancelled) {
            return;
        }

        $recipients = $meeting->guests()
            ->whereIn('status', [GuestStatus::Pending, GuestStatus::Confirmed])
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->pluck('email')
            ->all();

        $meeting->forceFill([
            'status' => MeetingStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ])->save();

        $meeting->guests()
            ->whereIn('status', [GuestStatus::Pending, GuestStatus::Confirmed])
            ->update([
                'status' => GuestStatus::Cancelled->value,
                'responded_at' => now(),
            ]);

        $activity = $meeting->activity;
        if ($activity && ! $activity->is_done) {
            $activity->body = trim(($activity->body ? $activity->body."\n" : '').'Reunión cancelada.');
            $activity->save();
        }

        $this->notifier->cancelled($meeting, $recipients, $reason);
    }

    public function complete(Meeting $meeting): void
    {
        $meeting->forceFill(['status' => MeetingStatus::Completed])->save();
        $meeting->activity?->markDone();
    }

    private function attachGuest(Meeting $meeting, array $guest, bool $notify): MeetingGuest
    {
        $email = strtolower(trim((string) $guest['email']));
        $status = $guest['status'] ?? GuestStatus::Pending;
        if (! $status instanceof GuestStatus) {
            $status = GuestStatus::from($status);
        }

        $account = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        $record = $meeting->guests()->create([
            'person_id' => $guest['person_id'] ?? null,
            'user_id' => $account?->id,
            'name' => trim((string) ($guest['name'] ?? '')) ?: $email,
            'email' => $email,
            'status' => $status,
            'responded_at' => $status === GuestStatus::Confirmed ? now() : null,
        ]);

        if (! $notify) {
            return $record;
        }

        if ($status === GuestStatus::Confirmed) {
            $this->notifier->booked($meeting->loadMissing('organizer'), $record);
        } elseif ($status === GuestStatus::Pending) {
            $this->notifier->invited($meeting->loadMissing('organizer'), $record);
        }

        return $record;
    }

    private function resolvePerson(
        User $organizer,
        ?int $personId,
        ?string $name,
        ?string $email,
        ?string $phone,
        bool $create,
    ): ?Person {
        if ($personId) {
            return Person::query()->find($personId);
        }

        $email = $email ? strtolower(trim($email)) : null;
        $phone = $phone ? trim($phone) : null;
        $found = ($email || $phone) ? $this->people->find([
            'email' => $email,
            'phone' => $phone,
        ]) : null;

        if ($found || ! $create || (! $email && ! $name)) {
            return $found;
        }

        return Person::query()->create([
            'owner_id' => $organizer->id,
            'name' => $name ?: 'Invitado',
            'email' => $email,
            'phone_raw' => $phone,
            'source' => 'reserva',
        ]);
    }
}
