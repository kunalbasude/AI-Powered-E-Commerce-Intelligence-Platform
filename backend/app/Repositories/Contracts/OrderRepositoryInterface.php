<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface extends RepositoryInterface
{
    public function getForTenant(int $tenantId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getRevenueByPeriod(int $tenantId, string $period = 'monthly', ?string $from = null, ?string $to = null): array;

    public function getOrderCountByStatus(int $tenantId): array;

    public function getRecentOrders(int $tenantId, int $limit = 10): \Illuminate\Database\Eloquent\Collection;
}
