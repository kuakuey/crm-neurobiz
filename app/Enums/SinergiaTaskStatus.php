<?php

namespace App\Enums;

enum SinergiaTaskStatus: string
{
    case Pendiente = 'pendiente';
    case EnProgreso = 'en_progreso';
    case Hecha = 'hecha';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProgreso => 'En progreso',
            self::Hecha => 'Hecha',
        };
    }
}
