<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Company;
use App\Models\InventoryProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryProduct>
 */
class InventoryProductFactory extends Factory
{
    protected $model = InventoryProduct::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'category_id' => null,
            'supplier_id' => null,
            'name' => fake()->words(2, true),
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####??')),
            'type' => ProductType::Insumo->value,
            'unit' => 'pieza',
            'min_stock' => 5,
            'max_stock' => 100,
            'unit_cost' => fake()->randomFloat(2, 1, 200),
            'requires_batch' => false,
            'requires_expiration' => false,
            'active' => true,
        ];
    }

    public function withBatch(): static
    {
        return $this->state(fn () => [
            'requires_batch' => true,
            'requires_expiration' => true,
        ]);
    }
}
