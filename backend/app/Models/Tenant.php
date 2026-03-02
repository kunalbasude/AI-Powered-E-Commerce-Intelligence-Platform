<?php

namespace App\Models;

use App\Enums\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'name', 'slug', 'domain', 'logo_url', 'settings',
        'subscription_plan', 'subscription_status',
        'trial_ends_at', 'subscription_ends_at',
        'max_products', 'max_users', 'max_ai_requests_per_month',
        'is_active',
    ];

    protected $casts = [
        'settings' => 'array',
        'subscription_plan' => SubscriptionPlan::class,
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Tenant $tenant) {
            $tenant->uuid = $tenant->uuid ?: (string) Str::uuid();
            $tenant->slug = $tenant->slug ?: Str::slug($tenant->name);
        });
    }

    // ── Relationships ──

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function aiGenerationLogs(): HasMany
    {
        return $this->hasMany(AiGenerationLog::class);
    }

    // ── Helpers ──

    public function subscriptionPlan(): SubscriptionPlan
    {
        return $this->subscription_plan ?? SubscriptionPlan::Free;
    }

    public function isOnTrial(): bool
    {
        return $this->subscription_status === 'trial'
            && $this->trial_ends_at
            && $this->trial_ends_at->isFuture();
    }

    public function hasActiveSubscription(): bool
    {
        return in_array($this->subscription_status, ['active', 'trial']);
    }

    public function monthlyAiRequestCount(): int
    {
        return $this->aiGenerationLogs()
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
    }

    // ── Scopes ──

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOnPlan($query, SubscriptionPlan $plan)
    {
        return $query->where('subscription_plan', $plan->value);
    }
}
