<?php

namespace App\Enums;

enum Dedication: string
{
    case Total = 'total';
    case Parcial = 'parcial';

    /**
     * Human readable label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Total => 'Tiempo completo',
            self::Parcial => 'Tiempo parcial',
        };
    }
}
