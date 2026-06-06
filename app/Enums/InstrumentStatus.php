<?php

namespace App\Enums;

enum InstrumentStatus: string
{
    case Disponible = 'disponible';
    case Reservado = 'reservado';
    case EnUso = 'en_uso';
    case PendienteLimpieza = 'pendiente_limpieza';
    case EnLimpieza = 'en_limpieza';
    case Esterilizado = 'esterilizado';
    case Danado = 'danado';
    case Perdido = 'perdido';
    case DadoDeBaja = 'dado_de_baja';

    public function label(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Reservado => 'Reservado',
            self::EnUso => 'En uso',
            self::PendienteLimpieza => 'Pendiente de limpieza',
            self::EnLimpieza => 'En limpieza',
            self::Esterilizado => 'Esterilizado',
            self::Danado => 'Dañado',
            self::Perdido => 'Perdido',
            self::DadoDeBaja => 'Dado de baja',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Disponible, self::Esterilizado => 'green',
            self::Reservado, self::EnUso => 'blue',
            self::PendienteLimpieza, self::EnLimpieza => 'amber',
            self::Danado, self::Perdido, self::DadoDeBaja => 'red',
        };
    }

    /**
     * Whether the instrument may be used in a procedure. Damaged, lost,
     * decommissioned or in-cleaning instruments cannot be used.
     */
    public function canBeUsed(): bool
    {
        return ! in_array($this, [
            self::Danado,
            self::Perdido,
            self::DadoDeBaja,
            self::EnLimpieza,
        ], true);
    }

    /**
     * Whether the instrument is currently out of service.
     */
    public function isOutOfService(): bool
    {
        return in_array($this, [self::Danado, self::Perdido, self::DadoDeBaja], true);
    }
}
