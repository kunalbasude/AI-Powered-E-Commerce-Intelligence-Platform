<?php

namespace App\Repositories;

use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

class TenantRepository extends BaseRepository implements TenantRepositoryInterface
{
    public function __construct(Tenant $model)
    {
        parent::__construct($model);
    }

    public function findBySlug(string $slug): ?Model
    {
        return $this->model->where('slug', $slug)->first();
    }

    public function findByDomain(string $domain): ?Model
    {
        return $this->model->where('domain', $domain)->first();
    }

    public function getUsageStats(int $tenantId): array
    {
        $tenant = $this->model->findOrFail($tenantId);

        return [
            'products_count' => $tenant->products()->count(),
            'users_count' => $tenant->users()->count(),
            'orders_count' => $tenant->orders()->count(),
            'ai_requests_this_month' => $tenant->monthlyAiRequestCount(),
            'plan_limits' => [
                'max_products' => $tenant->subscriptionPlan()->maxProducts(),
                'max_users' => $tenant->subscriptionPlan()->maxUsers(),
                'max_ai_requests' => $tenant->subscriptionPlan()->maxAiRequests(),
            ],
        ];
    }
}
