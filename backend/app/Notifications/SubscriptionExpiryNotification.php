<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification: Alert tenant about upcoming subscription expiry.
 */
class SubscriptionExpiryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Tenant       $tenant,
        protected Subscription $subscription,
        protected int          $daysRemaining,
    ) {}

    /**
     * Delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Mail notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $planName = ucfirst($this->subscription->plan);
        $expiryDate = $this->subscription->current_period_end?->format('d M Y');

        if ($this->daysRemaining <= 0) {
            return (new MailMessage())
                ->subject("⚠️ Your {$planName} subscription has expired")
                ->greeting("Hello {$this->tenant->name}!")
                ->line("Your **{$planName}** subscription has expired.")
                ->line("To continue using all features without interruption, please renew your subscription immediately.")
                ->action('Renew Subscription Now', url('/settings/subscription'))
                ->line('Your data is safe and will be retained for 30 days after expiry.');
        }

        return (new MailMessage())
            ->subject("⏰ Your subscription expires in {$this->daysRemaining} days")
            ->greeting("Hello {$this->tenant->name}!")
            ->line("Your **{$planName}** subscription is expiring on **{$expiryDate}** ({$this->daysRemaining} days remaining).")
            ->line("Renew now to avoid any disruption to your store operations and AI features.")
            ->action('Renew Subscription', url('/settings/subscription'))
            ->line('Need help? Contact our support at support@ecommerce-ai.com');
    }

    /**
     * Database notification payload.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type'            => 'subscription_expiry',
            'tenant_id'       => $this->tenant->id,
            'plan'            => $this->subscription->plan,
            'days_remaining'  => $this->daysRemaining,
            'expiry_date'     => $this->subscription->current_period_end?->toDateString(),
            'message'         => $this->daysRemaining <= 0
                ? "Your subscription has expired"
                : "Your subscription expires in {$this->daysRemaining} days",
        ];
    }

    /**
     * Array representation.
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
