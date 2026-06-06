<?php

namespace App\Services\Inventory;

use App\Enums\AlertType;
use App\Models\InventoryAlert;
use App\Models\InventoryBatch;
use App\Models\InventoryProduct;
use Illuminate\Support\Carbon;

class InventoryAlertService
{
    /**
     * Ensure a low-stock alert exists (or is resolved) for a product/branch.
     */
    public function syncLowStock(InventoryProduct $product, ?int $branchId = null): void
    {
        $isLow = $product->isLowStock($branchId);

        $existing = InventoryAlert::query()
            ->where('product_id', $product->id)
            ->where('type', AlertType::LowStock->value)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereNull('resolved_at')
            ->first();

        if ($isLow && ! $existing) {
            InventoryAlert::create([
                'company_id' => $product->company_id,
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'type' => AlertType::LowStock->value,
                'message' => "Stock bajo: {$product->name} ({$product->totalStock($branchId)} ≤ mínimo {$product->min_stock}).",
            ]);
        } elseif (! $isLow && $existing) {
            $existing->update(['resolved_at' => now()]);
        }
    }

    /**
     * Generate expiration alerts for a company's batches that hold stock.
     *
     * @return int number of alerts created
     */
    public function generateExpirationAlerts(int $companyId, int $daysAhead = 30, ?Carbon $today = null): int
    {
        $today ??= now()->startOfDay();
        $threshold = $today->copy()->addDays($daysAhead);
        $created = 0;

        $batches = InventoryBatch::query()
            ->where('company_id', $companyId)
            ->whereNotNull('expiration_date')
            ->whereDate('expiration_date', '<=', $threshold)
            ->whereHas('stocks', fn ($q) => $q->where('quantity', '>', 0))
            ->with('product')
            ->get();

        foreach ($batches as $batch) {
            $type = $batch->expiration_date->lt($today) ? AlertType::Expired : AlertType::Expiring;

            $exists = InventoryAlert::query()
                ->where('batch_id', $batch->id)
                ->where('type', $type->value)
                ->whereNull('resolved_at')
                ->exists();

            if ($exists) {
                continue;
            }

            $name = $batch->product?->name ?? 'Producto';
            $date = $batch->expiration_date->format('Y-m-d');

            InventoryAlert::create([
                'company_id' => $companyId,
                'product_id' => $batch->product_id,
                'batch_id' => $batch->id,
                'type' => $type->value,
                'message' => $type === AlertType::Expired
                    ? "Lote {$batch->code} de {$name} caducó el {$date}."
                    : "Lote {$batch->code} de {$name} caduca el {$date}.",
            ]);

            $created++;
        }

        return $created;
    }
}
