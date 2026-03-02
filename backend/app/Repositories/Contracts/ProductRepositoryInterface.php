<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ProductRepositoryInterface extends RepositoryInterface
{
    public function getForTenant(int $tenantId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getLowStock(int $tenantId): Collection;

    public function getTopSelling(int $tenantId, int $limit = 10): Collection;

    public function getByCategoryForTenant(int $tenantId, int $categoryId, int $perPage = 15): LengthAwarePaginator;

    public function searchForTenant(int $tenantId, string $term, int $perPage = 15): LengthAwarePaginator;
}
