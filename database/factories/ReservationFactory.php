<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Espacio;
use App\Models\Reservation;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        $sucursal = Sucursal::factory()->create();
        $espacio = Espacio::factory()->create(['sucursal_id' => $sucursal->id]);
        $start = Carbon::parse('2026-07-01 10:00:00');

        return [
            'company_id' => $sucursal->company_id,
            'branch_id' => $sucursal->id,
            'space_id' => $espacio->id,
            'start_at' => $start,
            'end_at' => $start->copy()->addHour(),
            'status' => ReservationStatus::Pendiente->value,
        ];
    }
}
