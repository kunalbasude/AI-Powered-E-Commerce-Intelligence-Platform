<?php

namespace App\Notifications;

use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    use Queueable;

    public function __construct(
        private Product $product,
        private Inventory $inventory
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Low Stock Alert: {$this->product->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("The product **{$this->product->name}** (SKU: {$this->product->sku}) is running low on stock.")
            ->line("Current stock: **{$this->inventory->quantity}** units")
            ->line("Reorder level: **{$this->inventory->reorder_level}** units")
            ->action('View Inventory', url('/inventory'))
            ->line('Please reorder to avoid stockouts.');
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'low_stock',
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'current_stock' => $this->inventory->quantity,
            'reorder_level' => $this->inventory->reorder_level,
        ];
    }
}
