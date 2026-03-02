<?php

namespace App\Services;

use App\Helpers\TenantContext;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function getDashboardMetrics(): array
    {
        $tenantId = TenantContext::getId();
        $cacheKey = "tenant:{$tenantId}:dashboard_metrics";

        return Cache::remember($cacheKey, 300, function () use ($tenantId) {
            $now = now();
            $startOfMonth = $now->copy()->startOfMonth();
            $lastMonthStart = $now->copy()->subMonth()->startOfMonth();
            $lastMonthEnd = $now->copy()->subMonth()->endOfMonth();

            // Current month revenue
            $currentRevenue = Order::where('tenant_id', $tenantId)
                ->where('payment_status', 'paid')
                ->where('ordered_at', '>=', $startOfMonth)
                ->sum('total_amount');

            $lastRevenue = Order::where('tenant_id', $tenantId)
                ->where('payment_status', 'paid')
                ->whereBetween('ordered_at', [$lastMonthStart, $lastMonthEnd])
                ->sum('total_amount');

            $revenueChange = $lastRevenue > 0
                ? round((($currentRevenue - $lastRevenue) / $lastRevenue) * 100, 1)
                : 0;

            // Orders
            $currentOrders = Order::where('tenant_id', $tenantId)
                ->where('ordered_at', '>=', $startOfMonth)->count();
            $lastOrders = Order::where('tenant_id', $tenantId)
                ->whereBetween('ordered_at', [$lastMonthStart, $lastMonthEnd])->count();
            $ordersChange = $lastOrders > 0
                ? round((($currentOrders - $lastOrders) / $lastOrders) * 100, 1)
                : 0;

            // Products
            $totalProducts = Product::where('tenant_id', $tenantId)->active()->count();
            $lowStockCount = Product::where('tenant_id', $tenantId)->lowStock()->count();

            // Average order value
            $avgOrderValue = Order::where('tenant_id', $tenantId)
                ->where('payment_status', 'paid')
                ->where('ordered_at', '>=', $startOfMonth)
                ->avg('total_amount') ?? 0;

            return [
                'revenue' => [
                    'current' => round($currentRevenue, 2),
                    'previous' => round($lastRevenue, 2),
                    'change_percent' => $revenueChange,
                ],
                'orders' => [
                    'current' => $currentOrders,
                    'previous' => $lastOrders,
                    'change_percent' => $ordersChange,
                ],
                'products' => [
                    'total' => $totalProducts,
                    'low_stock' => $lowStockCount,
                ],
                'avg_order_value' => round($avgOrderValue, 2),
                'generated_at' => now()->toIso8601String(),
            ];
        });
    }

    public function getRevenueChart(string $period = 'monthly', int $months = 12): array
    {
        $tenantId = TenantContext::getId();

        return Order::where('tenant_id', $tenantId)
            ->where('payment_status', 'paid')
            ->where('ordered_at', '>=', now()->subMonths($months))
            ->select(
                DB::raw("DATE_FORMAT(ordered_at, '%Y-%m') as label"),
                DB::raw('SUM(total_amount) as value')
            )
            ->groupBy('label')
            ->orderBy('label')
            ->get()
            ->toArray();
    }

    public function getOrderTrends(int $days = 30): array
    {
        $tenantId = TenantContext::getId();

        return Order::where('tenant_id', $tenantId)
            ->where('ordered_at', '>=', now()->subDays($days))
            ->select(
                DB::raw("DATE(ordered_at) as label"),
                DB::raw('COUNT(*) as value')
            )
            ->groupBy('label')
            ->orderBy('label')
            ->get()
            ->toArray();
    }

    public function getCategoryBreakdown(): array
    {
        $tenantId = TenantContext::getId();

        return DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->where('order_items.tenant_id', $tenantId)
            ->select('categories.name as label', DB::raw('SUM(order_items.total_price) as value'))
            ->groupBy('categories.name')
            ->orderByDesc('value')
            ->get()
            ->toArray();
    }

    public function exportReport(string $type, array $params = []): array
    {
        return match ($type) {
            'revenue' => $this->getRevenueChart($params['period'] ?? 'monthly'),
            'orders' => $this->getOrderTrends($params['days'] ?? 30),
            'categories' => $this->getCategoryBreakdown(),
            'summary' => $this->getDashboardMetrics(),
            default => [],
        };
    }
}
