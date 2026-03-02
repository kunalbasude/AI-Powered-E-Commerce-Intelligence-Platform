<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *   schema="TenantResource",
 *   @OA\Property(property="id", type="integer"),
 *   @OA\Property(property="uuid", type="string"),
 *   @OA\Property(property="name", type="string"),
 *   @OA\Property(property="slug", type="string"),
 *   @OA\Property(property="subscription_plan", type="string"),
 *   @OA\Property(property="subscription_status", type="string"),
 *   @OA\Property(property="is_active", type="boolean"),
 *   @OA\Property(property="max_products", type="integer"),
 *   @OA\Property(property="max_users", type="integer")
 * )
 */
class TenantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'uuid'                  => $this->uuid,
            'name'                  => $this->name,
            'slug'                  => $this->slug,
            'domain'                => $this->domain,
            'logo_url'              => $this->logo_url,
            'subscription_plan'     => $this->subscription_plan,
            'subscription_status'   => $this->subscription_status,
            'trial_ends_at'         => $this->trial_ends_at?->toIso8601String(),
            'subscription_ends_at'  => $this->subscription_ends_at?->toIso8601String(),
            'max_products'          => $this->max_products,
            'max_users'             => $this->max_users,
            'max_ai_requests'       => $this->max_ai_requests_per_month,
            'is_active'             => $this->is_active,
            'settings'              => $this->settings,
            'created_at'            => $this->created_at->toIso8601String(),
            'users_count'           => $this->whenCounted('users'),
            'products_count'        => $this->whenCounted('products'),
        ];
    }
}
