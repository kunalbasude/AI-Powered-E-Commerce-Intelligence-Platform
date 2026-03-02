<?php

namespace App\Http\Middleware;

use App\Helpers\TenantContext;
use Closure;
use Illuminate\Http\Request;

class SubscriptionMiddleware
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        $tenant = TenantContext::get();

        if (!$tenant) {
            return response()->json(['success' => false, 'message' => 'Tenant not found'], 403);
        }

        if (!$tenant->subscriptionPlan()->hasFeature($feature)) {
            return response()->json([
                'success' => false,
                'message' => 'This feature is not available on your current plan',
                'required_feature' => $feature,
                'current_plan' => $tenant->subscription_plan->value,
            ], 403);
        }

        return $next($request);
    }
}
