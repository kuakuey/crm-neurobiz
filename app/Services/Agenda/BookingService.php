<?php

namespace App\Services\Agenda;

use App\Enums\GuestStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\BookingLink;
use App\Models\Meeting;
use App\Models\User;
use App\Support\AgendaLabels;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private MeetingService $meetings,
    ) {}

    public function book(BookingLink $link, string $localStart, array $guest): Meeting
    {
        $link->loadMissing('calendar', 'user');

        if (! $link->is_active || ! $link->calendar?->is_active) {
            throw new SlotUnavailableException('Este enlace de reserva no está disponible.');
        }

        $start = Carbon::parse($localStart, $link->calendar->timezone);

        return DB::transaction(function () use ($link, $start, $guest) {
            User::query()->whereKey($link->user_id)->lockForUpdate()->first();

            $fresh = $link->fresh(['calendar.availabilities', 'calendar.overrides', 'user']);
            $end = $this->availability->assertPublicSlot($fresh, $start);

            return $this->meetings->schedule(
                $fresh->user,
                $fresh->calendar,
                $fresh->name,
                $start,
                $end,
                [
                    'description' => $fresh->description,
                    'guest_note' => $guest['note'] ?? null,
                    'location' => $fresh->location ?: AgendaLabels::locationType($fresh->location_type),
                    'kind' => $fresh->kind,
                    'source' => 'booking',
                    'booking_link_id' => $fresh->id,
                    'phone' => $guest['phone'] ?? null,
                ],
                [[
                    'name' => $guest['name'],
                    'email' => $guest['email'],
                    'status' => GuestStatus::Confirmed,
                ]],
            );
        });
    }
}
