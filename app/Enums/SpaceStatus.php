<?php

namespace App\Enums;

enum SpaceStatus: string
{
    case Activo = 'activo';
    case Inactivo = 'inactivo';
    case Mantenimiento = 'mantenimiento';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Inactivo => 'Inactivo',
            self::Mantenimiento => 'En mantenimiento',
        };
    }

    /**
     * Whether the space can accept reservations in this status.
     */
    public function isBookable(): bool
    {
        return $this === self::Activo;
    }
}
