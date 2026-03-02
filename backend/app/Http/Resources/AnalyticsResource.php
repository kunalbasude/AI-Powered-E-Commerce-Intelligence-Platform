<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Analytics resource for dashboard metrics.
 */
class AnalyticsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Wraps arbitrary analytics data array with metadata.
     */
    public function toArray(Request $request): array
    {
        return [
            'data'        => $this->resource,
            'generated_at' => now()->toIso8601String(),
            'cached'       => $this->resource['cached'] ?? false,
        ];
    }
}
