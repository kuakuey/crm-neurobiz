<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Colaborador = 'colaborador';
    case Equipo = 'equipo';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Colaborador => 'Colaborador',
            self::Equipo => 'Equipo',
        };
    }

    public function canManageSettings(): bool
    {
        return $this === self::Admin;
    }

    public function canEditAnyRecord(): bool
    {
        return in_array($this, [self::Admin, self::Colaborador], true);
    }

    public function canViewUnassignedLeads(): bool
    {
        return in_array($this, [self::Admin, self::Colaborador], true);
    }
}
