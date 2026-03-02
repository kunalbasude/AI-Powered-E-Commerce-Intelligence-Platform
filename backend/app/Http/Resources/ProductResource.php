<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'sku' => $this->sku,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'ai_description' => $this->ai_description,
            'price' => $this->price,
            'compare_price' => $this->compare_price,
            'cost_price' => $this->when($request->user()?->isStoreOwner() || $request->user()?->isAdmin(), $this->cost_price),
            'profit_margin' => $this->when($request->user()?->isStoreOwner(), $this->profitMargin()),
            'images' => $this->images,
            'tags' => $this->tags,
            'attributes' => $this->attributes,
            'seo' => [
                'title' => $this->seo_title,
                'description' => $this->seo_description,
                'keywords' => $this->seo_keywords,
            ],
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
            'category' => $this->whenLoaded('category', fn() => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'inventory' => $this->whenLoaded('inventory', fn() => [
                'quantity' => $this->inventory->quantity,
                'reserved' => $this->inventory->reserved_quantity,
                'available' => $this->inventory->availableQuantity(),
                'reorder_level' => $this->inventory->reorder_level,
                'is_low_stock' => $this->inventory->isLowStock(),
                'predicted_demand' => $this->inventory->predicted_demand,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
