<?php

namespace App\Jobs;

use App\Models\Order;
use App\Notifications\OrderStatusNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job: Process payment webhook from Stripe or Razorpay asynchronously.
 */
class ProcessPaymentWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $timeout = 60;
    public int $backoff = 10;

    public function __construct(
        protected string $provider,    // stripe | razorpay
        protected string $eventType,
        protected array  $payload,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('Processing payment webhook', [
            'provider'   => $this->provider,
            'event_type' => $this->eventType,
        ]);

        match ($this->eventType) {
            'payment.captured', 'charge.succeeded',
            'payment_intent.succeeded'              => $this->handlePaymentSuccess(),
            'payment.failed', 'charge.failed',
            'payment_intent.payment_failed'         => $this->handlePaymentFailed(),
            'subscription.activated',
            'customer.subscription.created'         => $this->handleSubscriptionActivated(),
            'subscription.charged',
            'invoice.payment_succeeded'             => $this->handleSubscriptionRenewed(),
            'subscription.cancelled',
            'customer.subscription.deleted'         => $this->handleSubscriptionCancelled(),
            'refund.processed', 'charge.refunded'   => $this->handleRefund(),
            default                                 => $this->logUnhandledEvent(),
        };
    }

    private function handlePaymentSuccess(): void
    {
        $paymentId = $this->payload['id'] ?? $this->payload['razorpay_payment_id'] ?? null;

        $payment = \App\Models\Payment::where('provider_payment_id', $paymentId)->first();
        if (!$payment) {
            Log::warning('Payment not found for webhook', ['payment_id' => $paymentId]);
            return;
        }

        $payment->update(['status' => 'completed', 'paid_at' => now()]);

        // Update related order if it exists
        if ($payment->order_id) {
            $order = Order::find($payment->order_id);
            if ($order) {
                $order->update(['payment_status' => 'paid', 'status' => 'processing']);
                $order->customer?->notify(new OrderStatusNotification($order, 'payment_confirmed'));
            }
        }

        Log::info('Payment marked as completed', ['payment_id' => $paymentId]);
    }

    private function handlePaymentFailed(): void
    {
        $paymentId = $this->payload['id'] ?? null;
        \App\Models\Payment::where('provider_payment_id', $paymentId)
            ->update(['status' => 'failed']);
        Log::warning('Payment marked as failed', ['payment_id' => $paymentId]);
    }

    private function handleSubscriptionActivated(): void
    {
        $providerSubId = $this->payload['id'] ?? null;
        $tenantId      = $this->payload['metadata']['tenant_id'] ?? null;

        if (!$tenantId) return;

        \App\Models\Subscription::where('tenant_id', $tenantId)
            ->where('provider_subscription_id', $providerSubId)
            ->update(['status' => 'active', 'current_period_start' => now()]);

        Log::info('Subscription activated', ['tenant_id' => $tenantId]);
    }

    private function handleSubscriptionRenewed(): void
    {
        $providerSubId = $this->payload['subscription'] ?? $this->payload['id'] ?? null;

        \App\Models\Subscription::where('provider_subscription_id', $providerSubId)
            ->update([
                'status'               => 'active',
                'current_period_start' => now(),
                'current_period_end'   => now()->addMonth(),
            ]);

        Log::info('Subscription renewed', ['provider_sub_id' => $providerSubId]);
    }

    private function handleSubscriptionCancelled(): void
    {
        $providerSubId = $this->payload['id'] ?? null;

        \App\Models\Subscription::where('provider_subscription_id', $providerSubId)
            ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

        Log::info('Subscription cancelled', ['provider_sub_id' => $providerSubId]);
    }

    private function handleRefund(): void
    {
        $paymentId = $this->payload['payment_id'] ?? $this->payload['charge'] ?? null;

        \App\Models\Payment::where('provider_payment_id', $paymentId)
            ->update(['status' => 'refunded', 'refunded_at' => now()]);

        Log::info('Payment refunded', ['payment_id' => $paymentId]);
    }

    private function logUnhandledEvent(): void
    {
        Log::info('Unhandled webhook event', [
            'provider'   => $this->provider,
            'event_type' => $this->eventType,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Payment webhook processing failed', [
            'provider' => $this->provider,
            'event'    => $this->eventType,
            'error'    => $exception->getMessage(),
        ]);
    }
}
