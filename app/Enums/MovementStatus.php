<?php

namespace App\Enums;

enum MovementStatus: string
{
    case Aplicado = 'aplicado';
    case Revertido = 'revertido';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Aplicado => 'Aplicado',
            self::Revertido => 'Revertido',
            self::Cancelado => 'Cancelado',
        };
    }
}
