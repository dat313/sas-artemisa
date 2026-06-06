<?php

namespace App\Services\Inventory;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\InventoryMovement;
use App\Models\InventoryProduct;
use App\Models\InventoryStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class StockService
{
    public function __construct(
        protected InventoryAlertService $alerts = new InventoryAlertService,
    ) {}

    /**
     * Apply a single inventory movement, mutating stock atomically.
     *
     * Required keys: company_id, branch_id, product_id, movement_type, quantity, user_id.
     * Optional: batch_id, espacio_id, reservation_id, unit_cost, reason, status,
     *           reversal_of_id, transfer_group.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws InsufficientStockException when the movement would make stock negative.
     */
    public function applyMovement(array $data): InventoryMovement
    {
        $type = $data['movement_type'] instanceof MovementType
            ? $data['movement_type']
            : MovementType::from($data['movement_type']);

        $quantity = (float) $data['quantity'];

        if ($type === MovementType::Ajuste) {
            if ($quantity === 0.0) {
                throw new InvalidArgumentException('El ajuste no puede ser cero.');
            }
        } elseif ($quantity <= 0) {
            throw new InvalidArgumentException('La cantidad del movimiento debe ser positiva.');
        }

        $delta = $this->deltaFromTypeAndQuantity($type, $quantity);

        return DB::transaction(function () use ($data, $type, $quantity, $delta) {
            $stock = $this->lockStock(
                (int) $data['company_id'],
                (int) $data['branch_id'],
                (int) $data['product_id'],
                isset($data['batch_id']) ? (int) $data['batch_id'] : null,
                isset($data['espacio_id']) ? (int) $data['espacio_id'] : null,
            );

            $newQuantity = (float) $stock->quantity + $delta;

            if ($newQuantity < 0) {
                throw new InsufficientStockException(
                    "Stock insuficiente: disponible {$stock->quantity}, requerido ".abs($delta).'.'
                );
            }

            $stock->quantity = $newQuantity;
            $stock->save();

            $unitCost = isset($data['unit_cost']) ? (float) $data['unit_cost'] : null;

            $movement = InventoryMovement::create([
                'company_id' => $data['company_id'],
                'branch_id' => $data['branch_id'],
                'product_id' => $data['product_id'],
                'batch_id' => $data['batch_id'] ?? null,
                'espacio_id' => $data['espacio_id'] ?? null,
                'reservation_id' => $data['reservation_id'] ?? null,
                'movement_type' => $type->value,
                'quantity' => $type === MovementType::Ajuste ? $quantity : abs($quantity),
                'unit_cost' => $unitCost,
                'total_cost' => $unitCost !== null ? round($unitCost * abs($quantity), 2) : null,
                'reason' => $data['reason'] ?? null,
                'user_id' => $data['user_id'] ?? null,
                'status' => ($data['status'] ?? MovementStatus::Aplicado->value),
                'reversal_of_id' => $data['reversal_of_id'] ?? null,
                'transfer_group' => $data['transfer_group'] ?? null,
            ]);

            // Refresh low-stock alert for the affected product/branch.
            $product = InventoryProduct::find($data['product_id']);
            if ($product) {
                $this->alerts->syncLowStock($product, (int) $data['branch_id']);
            }

            return $movement;
        });
    }

    /**
     * Revert a previously applied movement by creating a linked inverse
     * adjustment. The original is marked as reverted.
     *
     * @throws InsufficientStockException if reverting would make stock negative.
     */
    public function revertMovement(InventoryMovement $movement, int $userId, ?string $reason = null): InventoryMovement
    {
        if (! $movement->isReversible()) {
            throw new InvalidArgumentException('El movimiento no puede revertirse.');
        }

        $originalDelta = $this->deltaFromTypeAndQuantity($movement->movement_type, (float) $movement->quantity);

        $reversal = $this->applyMovement([
            'company_id' => $movement->company_id,
            'branch_id' => $movement->branch_id,
            'product_id' => $movement->product_id,
            'batch_id' => $movement->batch_id,
            'espacio_id' => $movement->espacio_id,
            'reservation_id' => $movement->reservation_id,
            'movement_type' => MovementType::Ajuste,
            'quantity' => -$originalDelta, // signed inverse
            'unit_cost' => $movement->unit_cost,
            'reason' => $reason ?? "Reversión del movimiento #{$movement->id}",
            'user_id' => $userId,
            'reversal_of_id' => $movement->id,
        ]);

        $movement->update(['status' => MovementStatus::Revertido->value]);

        return $reversal;
    }

    /**
     * Transfer stock of a product between two branches (creates a linked
     * outbound + inbound movement pair).
     *
     * @param  array<string, mixed>  $data
     * @return array{out: InventoryMovement, in: InventoryMovement}
     */
    public function transfer(array $data): array
    {
        $group = (string) Str::uuid();

        return DB::transaction(function () use ($data, $group) {
            $out = $this->applyMovement([
                'company_id' => $data['company_id'],
                'branch_id' => $data['from_branch_id'],
                'product_id' => $data['product_id'],
                'batch_id' => $data['batch_id'] ?? null,
                'movement_type' => MovementType::TransferenciaSalida,
                'quantity' => $data['quantity'],
                'unit_cost' => $data['unit_cost'] ?? null,
                'reason' => $data['reason'] ?? 'Transferencia entre sucursales',
                'user_id' => $data['user_id'] ?? null,
                'transfer_group' => $group,
            ]);

            $in = $this->applyMovement([
                'company_id' => $data['company_id'],
                'branch_id' => $data['to_branch_id'],
                'product_id' => $data['product_id'],
                'batch_id' => $data['batch_id'] ?? null,
                'movement_type' => MovementType::TransferenciaEntrada,
                'quantity' => $data['quantity'],
                'unit_cost' => $data['unit_cost'] ?? null,
                'reason' => $data['reason'] ?? 'Transferencia entre sucursales',
                'user_id' => $data['user_id'] ?? null,
                'transfer_group' => $group,
            ]);

            return ['out' => $out, 'in' => $in];
        });
    }

    /**
     * Compute the stock delta for a movement type and (positive or signed) quantity.
     */
    protected function deltaFromTypeAndQuantity(MovementType $type, float $quantity): float
    {
        if ($type === MovementType::Ajuste) {
            return $quantity; // already signed
        }

        return $type->sign() * abs($quantity);
    }

    /**
     * Fetch (or create) the stock row for the given dimensions with a row lock.
     */
    protected function lockStock(int $companyId, int $branchId, int $productId, ?int $batchId, ?int $espacioId): InventoryStock
    {
        $query = InventoryStock::query()
            ->where('company_id', $companyId)
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->where('batch_id', $batchId)
            ->where('espacio_id', $espacioId);

        $stock = (clone $query)->lockForUpdate()->first();

        if ($stock) {
            return $stock;
        }

        InventoryStock::create([
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'product_id' => $productId,
            'batch_id' => $batchId,
            'espacio_id' => $espacioId,
            'quantity' => 0,
        ]);

        return (clone $query)->lockForUpdate()->first();
    }
}
