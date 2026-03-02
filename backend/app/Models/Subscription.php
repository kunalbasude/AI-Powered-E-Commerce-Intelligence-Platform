<?php

namespace App\Models;

use App\Enums\SubscriptionPlan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $fillable = [
        'tenant_id', 'plan', 'status', 'payment_provider',
        'provider_subscription_id', 'amount', 'currency', 'interval',
        'current_period_start', 'current_period_end',
        'cancelled_at', 'trial_ends_at', 'metadata',
    ];

    protected $casts = [
        'plan' => SubscriptionPlan::class,
        'amount' => 'decimal:2',
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'cancelled_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->current_period_end->isFuture();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                     ->where('current_period_end', '>', now());
    }
}
