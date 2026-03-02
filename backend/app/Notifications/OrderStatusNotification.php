<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification: Notify customer/store owner about order status change.
 */
class OrderStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Status display map for human-readable messages.
     */
    private array $statusMessages = [
        'processing'        => 'Your order is being processed',
        'shipped'           => 'Your order has been shipped',
        'delivered'         => 'Your order has been delivered',
        'cancelled'         => 'Your order has been cancelled',
        'refunded'          => 'Your order has been refunded',
        'payment_confirmed' => 'Payment confirmed for your order',
    ];

    public function __construct(
        protected Order  $order,
        protected string $eventType = 'processing',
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
        $subject = "Order #{$this->order->order_number} - " . ucfirst(str_replace('_', ' ', $this->eventType));
        $headline = $this->statusMessages[$this->eventType] ?? "Order status updated";

        $mail = (new MailMessage())
            ->subject($subject)
            ->greeting("Hello {$this->order->customer_name}!")
            ->line($headline)
            ->line("**Order Number:** #{$this->order->order_number}")
            ->line("**Total Amount:** ₹" . number_format($this->order->total_amount, 2))
            ->line("**Current Status:** " . ucfirst($this->order->status));

        if ($this->eventType === 'shipped' && $this->order->shipped_at) {
            $mail->line("**Shipped At:** " . $this->order->shipped_at->format('d M Y, h:i A'));
        }

        if ($this->eventType === 'delivered') {
            $mail->line("Thank you for shopping with us! 🎉");
        }

        return $mail
            ->action('View Order Details', url("/orders/{$this->order->uuid}"))
            ->line('If you have any questions, please contact our support team.');
    }

    /**
     * Database notification payload.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type'         => 'order_status',
            'order_id'     => $this->order->id,
            'order_number' => $this->order->order_number,
            'event_type'   => $this->eventType,
            'status'       => $this->order->status,
            'message'      => $this->statusMessages[$this->eventType] ?? 'Order updated',
            'amount'       => $this->order->total_amount,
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
