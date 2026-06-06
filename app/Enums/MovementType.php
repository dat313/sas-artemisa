<?php

namespace App\Enums;

enum MovementType: string
{
    case Entrada = 'entrada';
    case Salida = 'salida';
    case Ajuste = 'ajuste';
    case Merma = 'merma';
    case Caducidad = 'caducidad';
    case Perdida = 'perdida';
    case TransferenciaSalida = 'transferencia_salida';
    case TransferenciaEntrada = 'transferencia_entrada';
    case UsoReserva = 'uso_reserva';
    case UsoProcedimiento = 'uso_procedimiento';

    public function label(): string
    {
        return match ($this) {
            self::Entrada => 'Entrada',
            self::Salida => 'Salida',
            self::Ajuste => 'Ajuste',
            self::Merma => 'Merma',
            self::Caducidad => 'Caducidad',
            self::Perdida => 'Pérdida',
            self::TransferenciaSalida => 'Transferencia (salida)',
            self::TransferenciaEntrada => 'Transferencia (entrada)',
            self::UsoReserva => 'Uso en reserva',
            self::UsoProcedimiento => 'Uso en procedimiento',
        };
    }

    /**
     * Whether the movement increases stock.
     */
    public function isInbound(): bool
    {
        return in_array($this, [self::Entrada, self::TransferenciaEntrada], true);
    }

    /**
     * Whether the movement decreases stock (excludes Ajuste, which is signed).
     */
    public function isOutbound(): bool
    {
        return in_array($this, [
            self::Salida,
            self::Merma,
            self::Caducidad,
            self::Perdida,
            self::TransferenciaSalida,
            self::UsoReserva,
            self::UsoProcedimiento,
        ], true);
    }

    /**
     * The sign applied to a (positive) quantity. Adjustments are signed by the
     * caller, so their multiplier is +1 and the quantity itself carries sign.
     */
    public function sign(): int
    {
        if ($this->isInbound()) {
            return 1;
        }

        if ($this->isOutbound()) {
            return -1;
        }

        return 1; // Ajuste: quantity already carries its own sign.
    }
}
