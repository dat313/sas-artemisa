<?php

namespace Database\Factories;

use App\Enums\InstrumentStatus;
use App\Enums\InstrumentType;
use App\Models\Instrument;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Instrument>
 */
class InstrumentFactory extends Factory
{
    protected $model = Instrument::class;

    public function definition(): array
    {
        $sucursal = Sucursal::factory()->create();

        return [
            'company_id' => $sucursal->company_id,
            'branch_id' => $sucursal->id,
            'category_id' => null,
            'name' => fake()->randomElement(['Espejo dental', 'Explorador', 'Pinza algodonera', 'Punta ultrasónica', 'Fórceps']),
            'internal_code' => strtoupper(fake()->unique()->bothify('INS-####')),
            'type' => InstrumentType::Exploracion->value,
            'quantity_available' => 1,
            'status' => InstrumentStatus::Disponible->value,
            'requires_sterilization' => true,
            'estimated_cleaning_minutes' => 20,
        ];
    }

    public function status(InstrumentStatus $status): static
    {
        return $this->state(fn () => ['status' => $status->value]);
    }
}
