<?php

namespace App\Services\Agenda;

use App\Models\Calendar;
use App\Models\User;

class AgendaProvisioner
{
    public const DEFAULT_TIMEZONE = 'America/Guayaquil';

    /**
     * Devuelve el primer calendario del usuario o crea uno con el nombre indicado.
     * No crea "Agenda principal": el usuario debe nombrar su calendario en la UI.
     */
    public function ensure(User $user, string $name = 'Calendario'): Calendar
    {
        $existing = $user->calendars()->oldest('id')->first();
        if ($existing) {
            return $existing;
        }

        $calendar = $user->calendars()->create([
            'name' => $name,
            'description' => null,
            'color' => '#7c3aed',
            'timezone' => self::DEFAULT_TIMEZONE,
            'is_active' => true,
            'buffer_before_minutes' => 0,
            'buffer_after_minutes' => 10,
            'min_notice_minutes' => 60,
            'slot_interval_minutes' => 30,
        ]);

        foreach (range(1, 5) as $weekday) {
            $calendar->availabilities()->create([
                'weekday' => $weekday,
                'starts_at' => '09:00',
                'ends_at' => '17:00',
            ]);
        }

        return $calendar;
    }
}
