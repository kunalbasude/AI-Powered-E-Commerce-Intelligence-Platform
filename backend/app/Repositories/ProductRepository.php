<?php

namespace App\Repositories;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductRepository extends BaseRepository implements ProductRepositoryInterface
{
    public function __construct(Product $model)
    {
        parent::__construct($model);
    }

    public function getForTenant(int $tenantId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->forTenant($tenantId)->with(['category', 'inventory']);

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (!empty($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = $filters['sort_dir'] ?? 'desc';
        $query->orderBy($sortBy, $sortDir);

        return $query->paginate($perPage);
    }

    public function getLowStock(int $tenantId): Collection
    {
        return $this->model->forTenant($tenantId)
            ->lowStock()
            ->with(['inventory'])
            ->get();
    }

    public function getTopSelling(int $tenantId, int $limit = 10): Collection
    {
        return $this->model->forTenant($tenantId)
            ->withSum('orderItems', 'quantity')
            ->orderByDesc('order_items_sum_quantity')
            ->limit($limit)
            ->get();
    }

    public function getByCategoryForTenant(int $tenantId, int $categoryId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->forTenant($tenantId)
            ->inCategory($categoryId)
            ->active()
            ->with(['inventory'])
            ->paginate($perPage);
    }

    public function searchForTenant(int $tenantId, string $term, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->forTenant($tenantId)
            ->search($term)
            ->active()
            ->with(['category', 'inventory'])
            ->paginate($perPage);
    }
}
