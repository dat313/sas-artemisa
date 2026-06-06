<?php

namespace Database\Factories;

use App\Models\Espacio;
use App\Models\SpaceBlock;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<SpaceBlock>
 */
class SpaceBlockFactory extends Factory
{
    protected $model = SpaceBlock::class;

    public function definition(): array
    {
        $sucursal = Sucursal::factory()->create();
        $espacio = Espacio::factory()->create(['sucursal_id' => $sucursal->id]);
        $start = Carbon::parse('2026-07-01 09:00:00');

        return [
            'company_id' => $sucursal->company_id,
            'espacio_id' => $espacio->id,
            'start_at' => $start,
            'end_at' => $start->copy()->addHours(2),
            'reason' => 'Mantenimiento',
        ];
    }
}
