<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *   schema="UserResource",
 *   @OA\Property(property="id", type="integer"),
 *   @OA\Property(property="uuid", type="string", format="uuid"),
 *   @OA\Property(property="name", type="string"),
 *   @OA\Property(property="email", type="string", format="email"),
 *   @OA\Property(property="role", type="string", enum={"admin","store_owner","staff"}),
 *   @OA\Property(property="is_active", type="boolean"),
 *   @OA\Property(property="tenant_id", type="integer"),
 *   @OA\Property(property="last_login_at", type="string", format="datetime"),
 *   @OA\Property(property="created_at", type="string", format="datetime")
 * )
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'uuid'          => $this->uuid,
            'name'          => $this->name,
            'email'         => $this->email,
            'role'          => $this->role,
            'avatar_url'    => $this->avatar_url,
            'phone'         => $this->phone,
            'is_active'     => $this->is_active,
            'tenant_id'     => $this->tenant_id,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at'    => $this->created_at->toIso8601String(),
            'tenant'        => $this->whenLoaded('tenant', fn () => new TenantResource($this->tenant)),
        ];
    }
}
