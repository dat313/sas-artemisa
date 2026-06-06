<?php

namespace App\Models;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id', 'branch_id', 'product_id', 'batch_id', 'espacio_id', 'reservation_id',
    'movement_type', 'quantity', 'unit_cost', 'total_cost', 'reason', 'user_id',
    'status', 'reversal_of_id', 'transfer_group',
])]
class InventoryMovement extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'movement_type' => MovementType::class,
            'status' => MovementStatus::class,
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Sucursal, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'branch_id');
    }

    /** @return BelongsTo<InventoryProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(InventoryProduct::class, 'product_id');
    }

    /** @return BelongsTo<InventoryBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'batch_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<InventoryMovement, $this> */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(InventoryMovement::class, 'reversal_of_id');
    }

    /**
     * Whether this movement can still be reverted.
     */
    public function isReversible(): bool
    {
        return $this->status === MovementStatus::Aplicado
            && $this->reversal_of_id === null;
    }
}
