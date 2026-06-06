<?php

namespace App\Enums;

enum ProductType: string
{
    case Insumo = 'insumo';
    case Medicamento = 'medicamento';
    case Equipo = 'equipo';
    case MaterialDental = 'material_dental';
    case Limpieza = 'limpieza';
    case Papeleria = 'papeleria';
    case Refaccion = 'refaccion';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Insumo => 'Insumo',
            self::Medicamento => 'Medicamento',
            self::Equipo => 'Equipo',
            self::MaterialDental => 'Material dental',
            self::Limpieza => 'Limpieza',
            self::Papeleria => 'Papelería',
            self::Refaccion => 'Refacción',
            self::Otro => 'Otro',
        };
    }
}
