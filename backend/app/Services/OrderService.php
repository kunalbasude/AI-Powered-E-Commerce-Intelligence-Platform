<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Helpers\TenantContext;
use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private OrderRepositoryInterface $orderRepo,
        private InventoryService $inventoryService
    ) {}

    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->orderRepo->getForTenant(TenantContext::getId(), $filters, $perPage);
    }

    public function get(int $id): Order
    {
        $order = $this->orderRepo->findOrFail($id);
        $this->authorizeAccess($order);
        return $order->load(['items.product']);
    }

    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'];
            unset($data['items']);

            $data['tenant_id'] = TenantContext::getId();
            $data['status'] = OrderStatus::Pending->value;
            $data['payment_status'] = 'pending';

            $subtotal = 0;
            $orderItems = [];

            foreach ($items as $item) {
                $product = \App\Models\Product::findOrFail($item['product_id']);
                $itemTotal = $product->price * $item['quantity'];
                $subtotal += $itemTotal;

                $orderItems[] = [
                    'product_id' => $product->id,
                    'tenant_id' => TenantContext::getId(),
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                    'total_price' => $itemTotal,
                ];
            }

            $data['subtotal'] = $subtotal;
            $data['tax_amount'] = $data['tax_amount'] ?? $subtotal * 0.18;
            $data['shipping_amount'] = $data['shipping_amount'] ?? 0;
            $data['discount_amount'] = $data['discount_amount'] ?? 0;
            $data['total_amount'] = $subtotal + $data['tax_amount'] + $data['shipping_amount'] - $data['discount_amount'];

            $order = $this->orderRepo->create($data);
            $order->items()->createMany($orderItems);

            // Reserve inventory
            foreach ($items as $item) {
                $this->inventoryService->reserveStock($item['product_id'], $item['quantity']);
            }

            $this->clearCache();
            return $order->load(['items.product']);
        });
    }

    public function updateStatus(int $id, OrderStatus $status): Order
    {
        $order = $this->get($id);

        if (!$order->canTransitionTo($status)) {
            abort(422, "Cannot transition from {$order->status->value} to {$status->value}");
        }

        $updateData = ['status' => $status->value];

        if ($status === OrderStatus::Shipped) {
            $updateData['shipped_at'] = now();
        } elseif ($status === OrderStatus::Delivered) {
            $updateData['delivered_at'] = now();
        }

        $order->update($updateData);
        $this->clearCache();

        return $order->fresh();
    }

    public function getRevenueByPeriod(string $period = 'monthly', ?string $from = null, ?string $to = null): array
    {
        $cacheKey = sprintf('tenant:%d:revenue:%s:%s:%s', TenantContext::getId(), $period, $from, $to);

        return Cache::remember($cacheKey, 300, function () use ($period, $from, $to) {
            return $this->orderRepo->getRevenueByPeriod(TenantContext::getId(), $period, $from, $to);
        });
    }

    public function getRecentOrders(int $limit = 10)
    {
        return $this->orderRepo->getRecentOrders(TenantContext::getId(), $limit);
    }

    private function authorizeAccess(Order $order): void
    {
        if ($order->tenant_id !== TenantContext::getId()) {
            abort(403, 'Access denied to this order');
        }
    }

    private function clearCache(): void
    {
        $tenantId = TenantContext::getId();
        Cache::forget("tenant:{$tenantId}:dashboard_metrics");
    }
}
