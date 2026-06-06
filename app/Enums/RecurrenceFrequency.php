<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

enum RecurrenceFrequency: string
{
    case Diaria = 'diaria';
    case Semanal = 'semanal';
    case Mensual = 'mensual';

    public function label(): string
    {
        return match ($this) {
            self::Diaria => 'Diaria',
            self::Semanal => 'Semanal',
            self::Mensual => 'Mensual',
        };
    }

    /**
     * Advance the given date by one step of this frequency.
     */
    public function advance(Carbon $date, int $interval = 1): Carbon
    {
        return match ($this) {
            self::Diaria => $date->copy()->addDays($interval),
            self::Semanal => $date->copy()->addWeeks($interval),
            self::Mensual => $date->copy()->addMonths($interval),
        };
    }
}
