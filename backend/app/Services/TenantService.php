<?php

namespace App\Services;

use App\Enums\SubscriptionPlan;
use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Support\Facades\Cache;

class TenantService
{
    public function __construct(
        private TenantRepositoryInterface $tenantRepo
    ) {}

    public function getById(int $id): Tenant
    {
        return Cache::remember("tenant:{$id}", 3600, function () use ($id) {
            return $this->tenantRepo->findOrFail($id);
        });
    }

    public function update(int $id, array $data): Tenant
    {
        $tenant = $this->tenantRepo->update($id, $data);
        Cache::forget("tenant:{$id}");
        return $tenant;
    }

    public function updateSubscription(int $tenantId, SubscriptionPlan $plan): Tenant
    {
        $tenant = $this->tenantRepo->findOrFail($tenantId);

        $tenant->update([
            'subscription_plan' => $plan->value,
            'subscription_status' => 'active',
            'max_products' => $plan->maxProducts(),
            'max_users' => $plan->maxUsers(),
            'max_ai_requests_per_month' => $plan->maxAiRequests(),
        ]);

        Cache::forget("tenant:{$tenantId}");

        return $tenant->fresh();
    }

    public function getUsageStats(int $tenantId): array
    {
        return Cache::remember("tenant:{$tenantId}:usage", 300, function () use ($tenantId) {
            return $this->tenantRepo->getUsageStats($tenantId);
        });
    }

    public function canUseFeature(Tenant $tenant, string $feature): bool
    {
        return $tenant->subscriptionPlan()->hasFeature($feature);
    }

    public function isWithinLimits(Tenant $tenant, string $resource): bool
    {
        $plan = $tenant->subscriptionPlan();

        return match ($resource) {
            'products' => $plan->maxProducts() === -1 || $tenant->products()->count() < $plan->maxProducts(),
            'users' => $plan->maxUsers() === -1 || $tenant->users()->count() < $plan->maxUsers(),
            'ai_requests' => $plan->maxAiRequests() === -1 || $tenant->monthlyAiRequestCount() < $plan->maxAiRequests(),
            default => true,
        };
    }
}
