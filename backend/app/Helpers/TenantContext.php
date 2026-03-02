<?php

namespace App\Helpers;

use App\Models\Tenant;

class TenantContext
{
    private static ?int $tenantId = null;
    private static ?Tenant $tenant = null;

    public static function set(Tenant $tenant): void
    {
        self::$tenantId = $tenant->id;
        self::$tenant = $tenant;
    }

    public static function setById(int $tenantId): void
    {
        self::$tenantId = $tenantId;
        self::$tenant = null;
    }

    public static function getId(): ?int
    {
        return self::$tenantId;
    }

    public static function get(): ?Tenant
    {
        if (self::$tenant === null && self::$tenantId !== null) {
            self::$tenant = Tenant::find(self::$tenantId);
        }
        return self::$tenant;
    }

    public static function clear(): void
    {
        self::$tenantId = null;
        self::$tenant = null;
    }

    public static function hasFeature(string $feature): bool
    {
        $tenant = self::get();
        if (!$tenant) {
            return false;
        }
        return $tenant->subscriptionPlan()->hasFeature($feature);
    }

    public static function withinLimit(string $type): bool
    {
        $tenant = self::get();
        if (!$tenant) {
            return false;
        }

        $plan = $tenant->subscriptionPlan();
        return match ($type) {
            'products' => $plan->maxProducts() === -1 || $tenant->products()->count() < $plan->maxProducts(),
            'users' => $plan->maxUsers() === -1 || $tenant->users()->count() < $plan->maxUsers(),
            'ai_requests' => $plan->maxAiRequests() === -1 || $tenant->monthlyAiRequestCount() < $plan->maxAiRequests(),
            default => true,
        };
    }
}
