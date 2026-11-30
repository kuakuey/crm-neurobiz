<?php

namespace App\Support;

use App\Enums\GuestStatus;
use App\Enums\MeetingStatus;

class AgendaLabels
{
    public static function weekdays(): array
    {
        return [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];
    }

    public static function shortWeekdays(): array
    {
        return [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];
    }

    public static function monthName(int $month): string
    {
        $names = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];

        return $names[$month] ?? '';
    }

    public static function kinds(): array
    {
        return [
            'individual' => 'Reunión individual',
            'group' => 'Reunión grupal',
            'work' => 'Sesión de trabajo',
            'consultation' => 'Consulta o asesoría',
            'private' => 'Evento privado',
        ];
    }

    public static function kind(string $kind): string
    {
        return self::kinds()[$kind] ?? $kind;
    }

    public static function locationTypes(): array
    {
        return [
            'video' => 'Videollamada',
            'phone' => 'Teléfono',
            'place' => 'Presencial',
            'custom' => 'Otro',
        ];
    }

    public static function locationType(string $type): string
    {
        return self::locationTypes()[$type] ?? $type;
    }

    public static function timezones(): array
    {
        return [
            'America/Guayaquil' => 'Ecuador (Guayaquil)',
            'America/Bogota' => 'Colombia (Bogotá)',
            'America/Lima' => 'Perú (Lima)',
            'America/Mexico_City' => 'México (Ciudad de México)',
            'America/New_York' => 'Este de EE.UU.',
            'America/Santiago' => 'Chile (Santiago)',
            'Europe/Madrid' => 'España (Madrid)',
            'UTC' => 'UTC',
        ];
    }

    public static function colors(): array
    {
        return [
            '#7c3aed' => 'Violeta',
            '#c026d3' => 'Fucsia',
            '#4f46e5' => 'Índigo',
            '#6d28d9' => 'Púrpura',
            '#0f766e' => 'Verde',
            '#0f2744' => 'Azul',
            '#b45309' => 'Ámbar',
            '#be123c' => 'Rosa',
            '#047857' => 'Esmeralda',
        ];
    }

    public static function meetingStatus(MeetingStatus $status): string
    {
        return $status->label();
    }

    public static function guestStatus(GuestStatus $status): string
    {
        return $status->label();
    }
}
