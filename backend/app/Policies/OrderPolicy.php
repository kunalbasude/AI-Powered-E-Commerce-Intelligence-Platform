<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Order model (tenant-scoped).
 */
class OrderPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can list orders.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role->value, ['admin', 'store_owner', 'staff']);
    }

    /**
     * Determine if the user can view a specific order.
     * Enforces tenant isolation.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->tenant_id === $order->tenant_id;
    }

    /**
     * Determine if the user can create orders.
     */
    public function create(User $user): bool
    {
        return in_array($user->role->value, ['admin', 'store_owner', 'staff']);
    }

    /**
     * Determine if the user can update an order.
     */
    public function update(User $user, Order $order): bool
    {
        if ($user->tenant_id !== $order->tenant_id) {
            return false;
        }
        return in_array($user->role->value, ['admin', 'store_owner', 'staff']);
    }

    /**
     * Determine if the user can delete an order.
     * Only admin and store owners can delete orders.
     */
    public function delete(User $user, Order $order): bool
    {
        if ($user->tenant_id !== $order->tenant_id) {
            return false;
        }
        return in_array($user->role->value, ['admin', 'store_owner']);
    }

    /**
     * Determine if the user can update order status.
     */
    public function updateStatus(User $user, Order $order): bool
    {
        return $user->tenant_id === $order->tenant_id
            && in_array($user->role->value, ['admin', 'store_owner', 'staff']);
    }

    /**
     * Determine if the user can process a refund.
     */
    public function refund(User $user, Order $order): bool
    {
        return $user->tenant_id === $order->tenant_id
            && in_array($user->role->value, ['admin', 'store_owner']);
    }

    /**
     * Determine if the user can export orders.
     */
    public function export(User $user): bool
    {
        return in_array($user->role->value, ['admin', 'store_owner']);
    }
}
