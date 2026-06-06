<?php

namespace App\Enums;

enum InstrumentType: string
{
    case Exploracion = 'exploracion';
    case Cirugia = 'cirugia';
    case Ortodoncia = 'ortodoncia';
    case Endodoncia = 'endodoncia';
    case Profilaxis = 'profilaxis';
    case General = 'general';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Exploracion => 'Exploración',
            self::Cirugia => 'Cirugía',
            self::Ortodoncia => 'Ortodoncia',
            self::Endodoncia => 'Endodoncia',
            self::Profilaxis => 'Profilaxis',
            self::General => 'General',
            self::Otro => 'Otro',
        };
    }
}
