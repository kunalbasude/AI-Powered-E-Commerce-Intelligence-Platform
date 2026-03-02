<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Subscriptions", description="Subscription management endpoints")
 */
class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subscriptionService)
    {
    }

    public function plans(): JsonResponse
    {
        return ResponseHelper::success($this->subscriptionService->getPlans());
    }

    public function current(): JsonResponse
    {
        return ResponseHelper::success($this->subscriptionService->getCurrentSubscription());
    }

    public function subscribe(Request $request): JsonResponse
    {
        $request->validate([
            'plan' => 'required|string|in:free,starter,professional,enterprise',
            'provider' => 'required|string|in:stripe,razorpay',
            'provider_subscription_id' => 'required|string',
            'amount' => 'required|numeric|min:0',
        ]);

        $subscription = $this->subscriptionService->subscribe(
            $request->input('plan'),
            $request->input('provider'),
            $request->input('provider_subscription_id'),
            $request->float('amount')
        );

        return ResponseHelper::created($subscription, 'Subscribed successfully');
    }

    public function cancel(): JsonResponse
    {
        $result = $this->subscriptionService->cancelSubscription();
        if (!$result) {
            return ResponseHelper::error('No active subscription found');
        }
        return ResponseHelper::success(null, 'Subscription cancelled');
    }
}
