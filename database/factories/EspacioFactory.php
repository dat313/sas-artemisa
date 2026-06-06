<?php

namespace Database\Factories;

use App\Enums\RentalType;
use App\Models\Espacio;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Espacio>
 */
class EspacioFactory extends Factory
{
    protected $model = Espacio::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'name' => 'Espacio '.fake()->randomElement(['A', 'B', 'C', 'D']).fake()->numberBetween(1, 99),
            'description' => fake()->sentence(),
            'rental_type' => RentalType::Ambos->value,
            'price_hour' => fake()->randomFloat(2, 50, 500),
            'price_day' => fake()->randomFloat(2, 500, 5000),
            'capacity' => fake()->numberBetween(1, 50),
            'active' => true,
        ];
    }
}
