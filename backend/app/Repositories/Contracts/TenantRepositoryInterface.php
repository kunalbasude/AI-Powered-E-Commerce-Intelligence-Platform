<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;

interface TenantRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?Model;

    public function findByDomain(string $domain): ?Model;

    public function getUsageStats(int $tenantId): array;
}
