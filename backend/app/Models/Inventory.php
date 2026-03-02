<?php

namespace App\Models;

use App\Helpers\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    protected $table = 'inventories';

    protected $fillable = [
        'product_id', 'tenant_id', 'quantity', 'reserved_quantity',
        'reorder_level', 'reorder_quantity', 'warehouse_location',
        'last_restocked_at', 'predicted_demand', 'prediction_confidence',
        'next_reorder_date',
    ];

    protected $casts = [
        'last_restocked_at' => 'datetime',
        'next_reorder_date' => 'date',
        'prediction_confidence' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function availableQuantity(): int
    {
        return max(0, $this->quantity - $this->reserved_quantity);
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->reorder_level;
    }

    public function needsReorder(): bool
    {
        return $this->isLowStock() && $this->reorder_quantity > 0;
    }

    public function scopeForTenant($query, ?int $tenantId = null)
    {
        return $query->where('inventories.tenant_id', $tenantId ?? TenantContext::getId());
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'reorder_level');
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('quantity', 0);
    }
}
