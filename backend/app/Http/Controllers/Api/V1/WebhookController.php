<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __construct(private SubscriptionService $subscriptionService)
    {
    }

    public function stripe(Request $request): JsonResponse
    {
        $signature = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        try {
            $payload = json_decode($request->getContent(), true);
            // In production, verify signature with Stripe SDK:
            // \Stripe\Webhook::constructEvent($request->getContent(), $signature, $webhookSecret);

            $this->subscriptionService->handleWebhook('stripe', $payload);

            return response()->json(['status' => 'ok']);
        } catch (\Exception $e) {
            Log::error('Stripe webhook error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Webhook processing failed'], 400);
        }
    }

    public function razorpay(Request $request): JsonResponse
    {
        try {
            $payload = $request->all();
            $this->subscriptionService->handleWebhook('razorpay', $payload);
            return response()->json(['status' => 'ok']);
        } catch (\Exception $e) {
            Log::error('Razorpay webhook error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Webhook processing failed'], 400);
        }
    }
}
