<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Helpers\TenantContext;
use App\Http\Controllers\Controller;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Tenants", description="Tenant management endpoints")
 */
class TenantController extends Controller
{
    public function __construct(private TenantService $tenantService)
    {
    }

    public function show(): JsonResponse
    {
        $tenant = $this->tenantService->getById(TenantContext::getId());
        return ResponseHelper::success($tenant);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'domain' => 'nullable|string|max:255',
            'logo_url' => 'nullable|url',
            'settings' => 'nullable|array',
        ]);

        $tenant = $this->tenantService->update(TenantContext::getId(), $request->validated());
        return ResponseHelper::success($tenant, 'Store updated');
    }

    public function usage(): JsonResponse
    {
        $stats = $this->tenantService->getUsageStats(TenantContext::getId());
        return ResponseHelper::success($stats);
    }
}
