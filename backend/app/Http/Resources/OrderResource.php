<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *   schema="OrderResource",
 *   @OA\Property(property="id", type="integer"),
 *   @OA\Property(property="order_number", type="string"),
 *   @OA\Property(property="status", type="string"),
 *   @OA\Property(property="total_amount", type="number"),
 *   @OA\Property(property="payment_status", type="string")
 * )
 */
class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'uuid'             => $this->uuid,
            'order_number'     => $this->order_number,
            'customer_name'    => $this->customer_name,
            'customer_email'   => $this->customer_email,
            'customer_phone'   => $this->customer_phone,
            'shipping_address' => $this->shipping_address,
            'billing_address'  => $this->billing_address,
            'status'           => $this->status,
            'payment_status'   => $this->payment_status,
            'payment_method'   => $this->payment_method,
            'subtotal'         => (float) $this->subtotal,
            'tax_amount'       => (float) $this->tax_amount,
            'shipping_amount'  => (float) $this->shipping_amount,
            'discount_amount'  => (float) $this->discount_amount,
            'total_amount'     => (float) $this->total_amount,
            'notes'            => $this->notes,
            'ordered_at'       => $this->ordered_at?->toIso8601String(),
            'shipped_at'       => $this->shipped_at?->toIso8601String(),
            'delivered_at'     => $this->delivered_at?->toIso8601String(),
            'created_at'       => $this->created_at->toIso8601String(),
            'items'            => OrderItemResource::collection($this->whenLoaded('items')),
            'items_count'      => $this->whenCounted('items'),
        ];
    }
}
