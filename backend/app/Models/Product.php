<?php

namespace App\Models;

use App\Helpers\TenantContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'category_id', 'uuid', 'sku', 'name', 'slug',
        'description', 'ai_description', 'price', 'compare_price', 'cost_price',
        'images', 'tags', 'attributes',
        'seo_title', 'seo_description', 'seo_keywords',
        'is_active', 'is_featured', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'compare_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'images' => 'array',
        'tags' => 'array',
        'attributes' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Product $product) {
            $product->uuid = $product->uuid ?: (string) Str::uuid();
            $product->slug = $product->slug ?: Str::slug($product->name);
            $product->tenant_id = $product->tenant_id ?: TenantContext::getId();
        });
    }

    // ── Relationships ──

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(Inventory::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function inventorySnapshots(): HasMany
    {
        return $this->hasMany(InventorySnapshot::class);
    }

    // ── Helpers ──

    public function isLowStock(): bool
    {
        $inventory = $this->inventory;
        if (!$inventory) {
            return false;
        }
        return $inventory->quantity <= $inventory->reorder_level;
    }

    public function profitMargin(): ?float
    {
        if (!$this->cost_price || $this->cost_price == 0) {
            return null;
        }
        return (($this->price - $this->cost_price) / $this->price) * 100;
    }

    public function totalSold(): int
    {
        return $this->orderItems()->sum('quantity');
    }

    public function totalRevenue(): float
    {
        return $this->orderItems()->sum('total_price');
    }

    // ── Scopes ──

    public function scopeForTenant($query, ?int $tenantId = null)
    {
        return $query->where('products.tenant_id', $tenantId ?? TenantContext::getId());
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeInCategory($query, int $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeLowStock($query)
    {
        return $query->whereHas('inventory', function ($q) {
            $q->whereColumn('quantity', '<=', 'reorder_level');
        });
    }

    public function scopePriceRange($query, ?float $min = null, ?float $max = null)
    {
        if ($min !== null) {
            $query->where('price', '>=', $min);
        }
        if ($max !== null) {
            $query->where('price', '<=', $max);
        }
        return $query;
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('sku', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%");
        });
    }
}
