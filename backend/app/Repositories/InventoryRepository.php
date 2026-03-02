<?php

namespace App\Repositories;

use App\Models\Inventory;
use App\Models\InventorySnapshot;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class InventoryRepository extends BaseRepository implements InventoryRepositoryInterface
{
    public function __construct(Inventory $model)
    {
        parent::__construct($model);
    }

    public function getLowStockForTenant(int $tenantId): Collection
    {
        return $this->model->forTenant($tenantId)
            ->lowStock()
            ->with(['product'])
            ->get();
    }

    public function getOutOfStockForTenant(int $tenantId): Collection
    {
        return $this->model->forTenant($tenantId)
            ->outOfStock()
            ->with(['product'])
            ->get();
    }

    public function updateStock(int $productId, int $quantity, string $operation = 'set'): Model
    {
        $inventory = $this->model->where('product_id', $productId)->firstOrFail();

        $newQuantity = match ($operation) {
            'add' => $inventory->quantity + $quantity,
            'subtract' => max(0, $inventory->quantity - $quantity),
            'set' => $quantity,
            default => $quantity,
        };

        $inventory->update([
            'quantity' => $newQuantity,
            'last_restocked_at' => $operation === 'add' ? now() : $inventory->last_restocked_at,
        ]);

        InventorySnapshot::create([
            'product_id' => $productId,
            'tenant_id' => $inventory->tenant_id,
            'quantity' => $newQuantity,
            'date' => now()->toDateString(),
        ]);

        return $inventory->fresh();
    }

    public function getHistoricalData(int $productId, int $days = 90): array
    {
        return InventorySnapshot::where('product_id', $productId)
            ->where('date', '>=', now()->subDays($days))
            ->orderBy('date')
            ->get(['quantity', 'date'])
            ->toArray();
    }
}
