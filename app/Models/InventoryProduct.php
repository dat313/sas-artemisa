<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'company_id', 'category_id', 'supplier_id', 'name', 'sku', 'type', 'unit',
    'min_stock', 'max_stock', 'unit_cost', 'requires_batch', 'requires_expiration', 'active',
])]
class InventoryProduct extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'min_stock' => 'decimal:3',
            'max_stock' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'requires_batch' => 'boolean',
            'requires_expiration' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<InventoryCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    /** @return BelongsTo<InventorySupplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(InventorySupplier::class, 'supplier_id');
    }

    /** @return HasMany<InventoryBatch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class, 'product_id');
    }

    /** @return HasMany<InventoryStock, $this> */
    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class, 'product_id');
    }

    /** @return HasMany<InventoryMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'product_id');
    }

    /**
     * Total quantity on hand across all stock rows (optionally for a branch).
     */
    public function totalStock(?int $branchId = null): float
    {
        return (float) $this->stocks()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('quantity');
    }

    /**
     * Whether the product is at or below its minimum stock.
     */
    public function isLowStock(?int $branchId = null): bool
    {
        return $this->totalStock($branchId) <= (float) $this->min_stock;
    }
}
