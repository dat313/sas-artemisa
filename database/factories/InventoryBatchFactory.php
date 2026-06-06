<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\InventoryBatch;
use App\Models\InventoryProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryBatch>
 */
class InventoryBatchFactory extends Factory
{
    protected $model = InventoryBatch::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'product_id' => InventoryProduct::factory(),
            'code' => strtoupper(fake()->unique()->bothify('LOTE-####')),
            'expiration_date' => fake()->dateTimeBetween('+1 month', '+1 year')->format('Y-m-d'),
        ];
    }
}
