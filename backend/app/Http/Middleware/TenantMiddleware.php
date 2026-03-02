<?php

namespace App\Http\Middleware;

use App\Helpers\TenantContext;
use Closure;
use Illuminate\Http\Request;

class TenantMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user || !$user->tenant_id) {
            return response()->json(['success' => false, 'message' => 'Tenant not found'], 403);
        }

        $tenant = $user->tenant;

        if (!$tenant || !$tenant->is_active) {
            return response()->json(['success' => false, 'message' => 'Tenant is inactive'], 403);
        }

        if (!$tenant->hasActiveSubscription() && !$tenant->isOnTrial()) {
            return response()->json(['success' => false, 'message' => 'Subscription expired'], 402);
        }

        TenantContext::set($tenant);

        return $next($request);
    }
}
