<?php

namespace App\Enums;

enum RentalType: string
{
    case Hora = 'hora';
    case Dia = 'dia';
    case Ambos = 'ambos';

    /**
     * Human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Hora => 'Por hora',
            self::Dia => 'Por día',
            self::Ambos => 'Por hora y día',
        };
    }

    /**
     * Whether this rental type allows hourly rental.
     */
    public function allowsHourly(): bool
    {
        return $this === self::Hora || $this === self::Ambos;
    }

    /**
     * Whether this rental type allows daily rental.
     */
    public function allowsDaily(): bool
    {
        return $this === self::Dia || $this === self::Ambos;
    }
}
