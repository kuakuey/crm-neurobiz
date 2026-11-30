<?php

namespace App\Enums;

enum GuestStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de confirmación',
            self::Confirmed => 'Confirmado',
            self::Declined => 'Rechazado',
            self::Cancelled => 'Cancelado',
        };
    }
}
