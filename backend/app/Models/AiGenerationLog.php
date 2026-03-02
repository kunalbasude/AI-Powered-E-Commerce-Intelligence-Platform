<?php

namespace App\Models;

use App\Helpers\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGenerationLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'user_id', 'type', 'input', 'output',
        'model_used', 'tokens_used', 'cost_estimate',
        'response_time_ms', 'status', 'error_message', 'created_at',
    ];

    protected $casts = [
        'tokens_used' => 'integer',
        'cost_estimate' => 'decimal:6',
        'response_time_ms' => 'integer',
        'created_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($log) {
            $log->created_at = $log->created_at ?: now();
            $log->tenant_id = $log->tenant_id ?: TenantContext::getId();
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForTenant($query, ?int $tenantId = null)
    {
        return $query->where('tenant_id', $tenantId ?? TenantContext::getId());
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeThisMonth($query)
    {
        return $query->where('created_at', '>=', now()->startOfMonth());
    }
}
