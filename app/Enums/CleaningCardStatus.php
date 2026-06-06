<?php

namespace App\Enums;

enum CleaningCardStatus: string
{
    case PendienteRevision = 'pendiente_revision';
    case PendienteLimpieza = 'pendiente_limpieza';
    case EnLimpieza = 'en_limpieza';
    case LimpiezaCompletada = 'limpieza_completada';
    case EsterilizacionCompletada = 'esterilizacion_completada';
    case Rechazada = 'rechazada';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::PendienteRevision => 'Pendiente de revisión',
            self::PendienteLimpieza => 'Pendiente de limpieza',
            self::EnLimpieza => 'En limpieza',
            self::LimpiezaCompletada => 'Limpieza completada',
            self::EsterilizacionCompletada => 'Esterilización completada',
            self::Rechazada => 'Rechazada',
            self::Cancelada => 'Cancelada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendienteRevision, self::PendienteLimpieza => 'amber',
            self::EnLimpieza => 'blue',
            self::LimpiezaCompletada, self::EsterilizacionCompletada => 'green',
            self::Rechazada, self::Cancelada => 'red',
        };
    }

    /**
     * Whether the card is in a final (locked) state.
     */
    public function isClosed(): bool
    {
        return in_array($this, [
            self::EsterilizacionCompletada,
            self::Rechazada,
            self::Cancelada,
        ], true);
    }
}
