<?php

namespace App\Repositories;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    public function __construct(Order $model)
    {
        parent::__construct($model);
    }

    public function getForTenant(int $tenantId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->forTenant($tenantId)->with(['items']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (!empty($filters['from_date'])) {
            $query->where('ordered_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->where('ordered_at', '<=', $filters['to_date']);
        }

        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $query->where(function ($q) use ($term) {
                $q->where('order_number', 'like', "%{$term}%")
                  ->orWhere('customer_name', 'like', "%{$term}%")
                  ->orWhere('customer_email', 'like', "%{$term}%");
            });
        }

        return $query->orderBy('ordered_at', 'desc')->paginate($perPage);
    }

    public function getRevenueByPeriod(int $tenantId, string $period = 'monthly', ?string $from = null, ?string $to = null): array
    {
        $query = $this->model->forTenant($tenantId)->paid();

        if ($from) {
            $query->where('ordered_at', '>=', $from);
        }
        if ($to) {
            $query->where('ordered_at', '<=', $to);
        }

        $dateFormat = match ($period) {
            'daily' => '%Y-%m-%d',
            'weekly' => '%Y-%u',
            'monthly' => '%Y-%m',
            'yearly' => '%Y',
            default => '%Y-%m',
        };

        return $query->select(
            DB::raw("DATE_FORMAT(ordered_at, '{$dateFormat}') as period"),
            DB::raw('SUM(total_amount) as revenue'),
            DB::raw('COUNT(*) as order_count'),
            DB::raw('AVG(total_amount) as avg_order_value')
        )
        ->groupBy('period')
        ->orderBy('period')
        ->get()
        ->toArray();
    }

    public function getOrderCountByStatus(int $tenantId): array
    {
        return $this->model->forTenant($tenantId)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }

    public function getRecentOrders(int $tenantId, int $limit = 10): Collection
    {
        return $this->model->forTenant($tenantId)
            ->with(['items'])
            ->orderBy('ordered_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
