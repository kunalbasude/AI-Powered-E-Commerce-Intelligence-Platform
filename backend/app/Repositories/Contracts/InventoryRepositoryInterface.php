<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface InventoryRepositoryInterface extends RepositoryInterface
{
    public function getLowStockForTenant(int $tenantId): Collection;

    public function getOutOfStockForTenant(int $tenantId): Collection;

    public function updateStock(int $productId, int $quantity, string $operation = 'set'): \Illuminate\Database\Eloquent\Model;

    public function getHistoricalData(int $productId, int $days = 90): array;
}
