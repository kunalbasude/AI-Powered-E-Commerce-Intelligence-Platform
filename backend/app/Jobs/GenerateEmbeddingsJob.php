<?php

namespace App\Jobs;

use App\Helpers\TenantContext;
use App\Models\Product;
use App\Services\AiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateEmbeddingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        private int $tenantId,
        private array $productIds = []
    ) {}

    public function handle(AiService $aiService): void
    {
        TenantContext::setById($this->tenantId);

        $query = Product::where('tenant_id', $this->tenantId)->active();

        if (!empty($this->productIds)) {
            $query->whereIn('id', $this->productIds);
        }

        $products = $query->get()->map(fn(Product $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'description' => $p->description ?? '',
            'category' => $p->category?->name ?? '',
            'price' => $p->price,
            'tags' => implode(', ', $p->tags ?? []),
        ])->toArray();

        if (empty($products)) {
            return;
        }

        $result = $aiService->indexProducts($products);

        if (isset($result['error'])) {
            Log::error('Embedding generation failed', ['tenant' => $this->tenantId, 'error' => $result['error']]);
            throw new \RuntimeException('Embedding generation failed: ' . $result['error']);
        }

        Log::info('Embeddings generated', ['tenant' => $this->tenantId, 'count' => count($products)]);
    }
}
