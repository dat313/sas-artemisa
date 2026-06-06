<?php

namespace App\Enums;

enum AlertType: string
{
    case LowStock = 'low_stock';
    case Expiring = 'expiring';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::LowStock => 'Stock bajo',
            self::Expiring => 'Próximo a caducar',
            self::Expired => 'Caducado',
        };
    }
}
