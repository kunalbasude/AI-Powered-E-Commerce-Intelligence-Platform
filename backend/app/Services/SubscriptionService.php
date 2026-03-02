<?php

namespace App\Services;

use App\Enums\SubscriptionPlan;
use App\Helpers\TenantContext;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Tenant;

class SubscriptionService
{
    public function getPlans(): array
    {
        return array_map(fn(SubscriptionPlan $plan) => [
            'name' => $plan->label(),
            'slug' => $plan->value,
            'monthly_price' => $plan->monthlyPrice(),
            'max_products' => $plan->maxProducts(),
            'max_users' => $plan->maxUsers(),
            'max_ai_requests' => $plan->maxAiRequests(),
            'features' => $plan->features(),
        ], SubscriptionPlan::cases());
    }

    public function getCurrentSubscription(): ?Subscription
    {
        return Subscription::where('tenant_id', TenantContext::getId())
            ->active()
            ->latest()
            ->first();
    }

    public function subscribe(string $planSlug, string $provider, string $providerSubId, float $amount): Subscription
    {
        $plan = SubscriptionPlan::from($planSlug);
        $tenantId = TenantContext::getId();

        // Cancel existing subscription
        Subscription::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        $subscription = Subscription::create([
            'tenant_id' => $tenantId,
            'plan' => $plan->value,
            'status' => 'active',
            'payment_provider' => $provider,
            'provider_subscription_id' => $providerSubId,
            'amount' => $amount,
            'currency' => 'USD',
            'interval' => 'monthly',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        // Update tenant
        Tenant::find($tenantId)->update([
            'subscription_plan' => $plan->value,
            'subscription_status' => 'active',
            'subscription_ends_at' => now()->addMonth(),
            'max_products' => $plan->maxProducts(),
            'max_users' => $plan->maxUsers(),
            'max_ai_requests_per_month' => $plan->maxAiRequests(),
        ]);

        return $subscription;
    }

    public function cancelSubscription(): bool
    {
        $subscription = $this->getCurrentSubscription();
        if (!$subscription) {
            return false;
        }

        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        Tenant::find(TenantContext::getId())->update([
            'subscription_status' => 'cancelled',
        ]);

        return true;
    }

    public function handleWebhook(string $provider, array $payload): void
    {
        $event = $payload['event'] ?? $payload['type'] ?? '';

        match (true) {
            str_contains($event, 'payment.captured'),
            str_contains($event, 'invoice.paid') => $this->handlePaymentSuccess($provider, $payload),
            str_contains($event, 'payment.failed'),
            str_contains($event, 'invoice.payment_failed') => $this->handlePaymentFailed($provider, $payload),
            str_contains($event, 'subscription.cancelled'),
            str_contains($event, 'customer.subscription.deleted') => $this->handleCancellation($provider, $payload),
            default => null,
        };
    }

    private function handlePaymentSuccess(string $provider, array $payload): void
    {
        Payment::create([
            'tenant_id' => $this->resolveTenantFromWebhook($payload),
            'payment_provider' => $provider,
            'provider_payment_id' => $payload['id'] ?? $payload['data']['object']['id'] ?? '',
            'amount' => ($payload['amount'] ?? $payload['data']['object']['amount_paid'] ?? 0) / 100,
            'currency' => $payload['currency'] ?? 'usd',
            'status' => 'completed',
            'method' => $provider,
            'metadata' => $payload,
            'paid_at' => now(),
        ]);
    }

    private function handlePaymentFailed(string $provider, array $payload): void
    {
        $tenantId = $this->resolveTenantFromWebhook($payload);
        Tenant::find($tenantId)?->update(['subscription_status' => 'past_due']);
    }

    private function handleCancellation(string $provider, array $payload): void
    {
        $tenantId = $this->resolveTenantFromWebhook($payload);
        Subscription::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        Tenant::find($tenantId)?->update([
            'subscription_status' => 'cancelled',
            'subscription_plan' => 'free',
        ]);
    }

    private function resolveTenantFromWebhook(array $payload): ?int
    {
        $metadata = $payload['metadata'] ?? $payload['data']['object']['metadata'] ?? [];
        return $metadata['tenant_id'] ?? null;
    }
}
