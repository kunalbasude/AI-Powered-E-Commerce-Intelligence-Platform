<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Product model (tenant-scoped).
 */
class ProductPolicy
{
    use HandlesAuthorization;

    /**
     * Determine if the user can list products.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role->value, ['admin', 'store_owner', 'staff']);
    }

    /**
     * Determine if the user can view a specific product.
     * Enforces tenant isolation.
     */
    public function view(User $user, Product $product): bool
    {
        return $user->tenant_id === $product->tenant_id;
    }

    /**
     * Determine if the user can create products.
     */
    public function create(User $user): bool
    {
        return in_array($user->role->value, ['admin', 'store_owner']);
    }

    /**
     * Determine if the user can update a product.
     */
    public function update(User $user, Product $product): bool
    {
        if ($user->tenant_id !== $product->tenant_id) {
            return false;
        }
        return in_array($user->role->value, ['admin', 'store_owner', 'staff']);
    }

    /**
     * Determine if the user can delete a product.
     */
    public function delete(User $user, Product $product): bool
    {
        if ($user->tenant_id !== $product->tenant_id) {
            return false;
        }
        return in_array($user->role->value, ['admin', 'store_owner']);
    }

    /**
     * Determine if the user can restore a soft-deleted product.
     */
    public function restore(User $user, Product $product): bool
    {
        return $user->tenant_id === $product->tenant_id
            && in_array($user->role->value, ['admin', 'store_owner']);
    }

    /**
     * Determine if the user can permanently delete a product.
     */
    public function forceDelete(User $user, Product $product): bool
    {
        return $user->tenant_id === $product->tenant_id
            && $user->role->value === 'admin';
    }

    /**
     * Determine if the user can generate AI description for a product.
     */
    public function generateDescription(User $user, Product $product): bool
    {
        return $user->tenant_id === $product->tenant_id
            && in_array($user->role->value, ['admin', 'store_owner', 'staff']);
    }
}
