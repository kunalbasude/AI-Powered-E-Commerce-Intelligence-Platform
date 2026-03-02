<?php

namespace App\Jobs;

use App\Models\Inventory;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendLowStockAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private Inventory $inventory)
    {
    }

    public function handle(): void
    {
        $product = $this->inventory->product;
        $tenantId = $this->inventory->tenant_id;

        $owners = User::where('tenant_id', $tenantId)
            ->whereIn('role', ['admin', 'store_owner'])
            ->where('is_active', true)
            ->get();

        foreach ($owners as $owner) {
            $owner->notify(new LowStockNotification($product, $this->inventory));
        }
    }
}
