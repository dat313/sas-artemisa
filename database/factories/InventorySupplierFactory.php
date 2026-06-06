<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\InventorySupplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventorySupplier>
 */
class InventorySupplierFactory extends Factory
{
    protected $model = InventorySupplier::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->unique()->company(),
            'contact_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('##########'),
            'active' => true,
        ];
    }
}
