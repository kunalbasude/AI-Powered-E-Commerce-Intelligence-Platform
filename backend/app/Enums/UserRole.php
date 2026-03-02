<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case StoreOwner = 'store_owner';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::StoreOwner => 'Store Owner',
            self::Staff => 'Staff Member',
        };
    }

    public function permissions(): array
    {
        return match ($this) {
            self::Admin => ['*'],
            self::StoreOwner => [
                'products.manage', 'orders.manage', 'inventory.manage',
                'analytics.view', 'ai.use', 'settings.manage', 'staff.manage',
            ],
            self::Staff => [
                'products.view', 'products.edit', 'orders.view', 'orders.edit',
                'inventory.view', 'analytics.view',
            ],
        };
    }
}
