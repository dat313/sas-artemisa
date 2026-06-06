<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'cleaning_card_id', 'product_id', 'batch_id', 'quantity_used', 'inventory_movement_id', 'notes'])]
class CleaningCardSupply extends Model
{
    protected function casts(): array
    {
        return ['quantity_used' => 'decimal:3'];
    }

    /** @return BelongsTo<CleaningCard, $this> */
    public function cleaningCard(): BelongsTo
    {
        return $this->belongsTo(CleaningCard::class);
    }

    /** @return BelongsTo<InventoryProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(InventoryProduct::class, 'product_id');
    }

    /** @return BelongsTo<InventoryMovement, $this> */
    public function movement(): BelongsTo
    {
        return $this->belongsTo(InventoryMovement::class, 'inventory_movement_id');
    }
}
