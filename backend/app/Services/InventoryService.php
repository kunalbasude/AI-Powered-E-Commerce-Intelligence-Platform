<?php

namespace App\Services;

use App\Helpers\TenantContext;
use App\Jobs\SendLowStockAlertJob;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class InventoryService
{
    public function __construct(
        private InventoryRepositoryInterface $inventoryRepo,
        private AiService $aiService
    ) {}

    public function getLowStock(): Collection
    {
        return $this->inventoryRepo->getLowStockForTenant(TenantContext::getId());
    }

    public function getOutOfStock(): Collection
    {
        return $this->inventoryRepo->getOutOfStockForTenant(TenantContext::getId());
    }

    public function updateStock(int $productId, int $quantity, string $operation = 'set'): Model
    {
        $inventory = $this->inventoryRepo->updateStock($productId, $quantity, $operation);

        if ($inventory->isLowStock()) {
            SendLowStockAlertJob::dispatch($inventory);
        }

        return $inventory;
    }

    public function reserveStock(int $productId, int $quantity): void
    {
        $inventory = \App\Models\Inventory::where('product_id', $productId)->firstOrFail();
        $inventory->increment('reserved_quantity', $quantity);
    }

    public function releaseReservedStock(int $productId, int $quantity): void
    {
        $inventory = \App\Models\Inventory::where('product_id', $productId)->firstOrFail();
        $inventory->decrement('reserved_quantity', min($quantity, $inventory->reserved_quantity));
    }

    public function predictDemand(int $productId): array
    {
        $historical = $this->inventoryRepo->getHistoricalData($productId, 90);

        if (count($historical) < 7) {
            return [
                'error' => 'Insufficient historical data for prediction (need at least 7 days)',
            ];
        }

        $prediction = $this->aiService->predictDemand([
            'product_id' => $productId,
            'historical_data' => $historical,
            'forecast_days' => 30,
        ]);

        if (!empty($prediction['predicted_demand'])) {
            $inventory = \App\Models\Inventory::where('product_id', $productId)->first();
            $inventory?->update([
                'predicted_demand' => $prediction['predicted_demand'],
                'prediction_confidence' => $prediction['confidence'] ?? null,
                'next_reorder_date' => $prediction['next_reorder_date'] ?? null,
            ]);
        }

        return $prediction;
    }

    public function getHistoricalData(int $productId, int $days = 90): array
    {
        return $this->inventoryRepo->getHistoricalData($productId, $days);
    }
}
