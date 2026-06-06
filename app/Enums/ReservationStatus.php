<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Pendiente = 'pendiente';
    case Confirmada = 'confirmada';
    case Cancelada = 'cancelada';
    case Completada = 'completada';
    case NoAsistio = 'no_asistio';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Confirmada => 'Confirmada',
            self::Cancelada => 'Cancelada',
            self::Completada => 'Completada',
            self::NoAsistio => 'No asistió',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pendiente => 'amber',
            self::Confirmada => 'blue',
            self::Cancelada => 'zinc',
            self::Completada => 'green',
            self::NoAsistio => 'red',
        };
    }

    /**
     * Statuses that still occupy the time slot (block other reservations).
     */
    public function occupiesSlot(): bool
    {
        return in_array($this, [self::Pendiente, self::Confirmada, self::Completada], true);
    }
}
