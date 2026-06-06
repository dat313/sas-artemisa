<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\SpaceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpaceType>
 */
class SpaceTypeFactory extends Factory
{
    protected $model = SpaceType::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->unique()->randomElement(['Consultorio', 'Quirófano', 'Cabina', 'Laboratorio', 'Sala de juntas']),
            'active' => true,
        ];
    }
}
