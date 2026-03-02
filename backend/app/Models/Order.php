<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Helpers\TenantContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'uuid', 'order_number', 'customer_name', 'customer_email',
        'customer_phone', 'shipping_address', 'billing_address',
        'status', 'subtotal', 'tax_amount', 'shipping_amount',
        'discount_amount', 'total_amount', 'payment_method', 'payment_status',
        'payment_reference', 'notes', 'ordered_at', 'shipped_at', 'delivered_at',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'shipping_address' => 'array',
        'billing_address' => 'array',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'ordered_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Order $order) {
            $order->uuid = $order->uuid ?: (string) Str::uuid();
            $order->order_number = $order->order_number ?: 'ORD-' . strtoupper(Str::random(10));
            $order->tenant_id = $order->tenant_id ?: TenantContext::getId();
            $order->ordered_at = $order->ordered_at ?: now();
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function canTransitionTo(OrderStatus $status): bool
    {
        return $this->status->canTransitionTo($status);
    }

    public function scopeForTenant($query, ?int $tenantId = null)
    {
        return $query->where('orders.tenant_id', $tenantId ?? TenantContext::getId());
    }

    public function scopeByStatus($query, OrderStatus $status)
    {
        return $query->where('status', $status->value);
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('ordered_at', [$from, $to]);
    }

    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('ordered_at', '>=', now()->subDays($days));
    }
}
