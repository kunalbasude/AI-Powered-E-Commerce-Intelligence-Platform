<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *   schema="InventoryResource",
 *   @OA\Property(property="id", type="integer"),
 *   @OA\Property(property="product_id", type="integer"),
 *   @OA\Property(property="quantity", type="integer"),
 *   @OA\Property(property="reserved_quantity", type="integer"),
 *   @OA\Property(property="available_quantity", type="integer"),
 *   @OA\Property(property="reorder_level", type="integer"),
 *   @OA\Property(property="is_low_stock", type="boolean")
 * )
 */
class InventoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        $availableQty = $this->quantity - ($this->reserved_quantity ?? 0);

        return [
            'id'                    => $this->id,
            'product_id'            => $this->product_id,
            'tenant_id'             => $this->tenant_id,
            'quantity'              => $this->quantity,
            'reserved_quantity'     => $this->reserved_quantity,
            'available_quantity'    => max(0, $availableQty),
            'reorder_level'         => $this->reorder_level,
            'reorder_quantity'      => $this->reorder_quantity,
            'warehouse_location'    => $this->warehouse_location,
            'last_restocked_at'     => $this->last_restocked_at?->toIso8601String(),
            'predicted_demand'      => $this->predicted_demand,
            'prediction_confidence' => $this->prediction_confidence,
            'next_reorder_date'     => $this->next_reorder_date?->toDateString(),
            'is_low_stock'          => $this->quantity <= $this->reorder_level,
            'is_out_of_stock'       => $availableQty <= 0,
            'updated_at'            => $this->updated_at->toIso8601String(),
            'product'               => $this->whenLoaded('product', fn () => [
                'id'   => $this->product->id,
                'name' => $this->product->name,
                'sku'  => $this->product->sku,
            ]),
        ];
    }
}
