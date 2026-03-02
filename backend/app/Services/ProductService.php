<?php

namespace App\Services;

use App\Helpers\TenantContext;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class ProductService
{
    public function __construct(
        private ProductRepositoryInterface $productRepo,
        private AiService $aiService
    ) {}

    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepo->getForTenant(TenantContext::getId(), $filters, $perPage);
    }

    public function get(int $id): Product
    {
        $product = $this->productRepo->findOrFail($id);
        $this->authorizeAccess($product);
        return $product->load(['category', 'inventory']);
    }

    public function create(array $data): Product
    {
        $data['tenant_id'] = TenantContext::getId();
        $product = $this->productRepo->create($data);

        // Create inventory record
        $product->inventory()->create([
            'tenant_id' => $data['tenant_id'],
            'quantity' => $data['initial_stock'] ?? 0,
            'reorder_level' => $data['reorder_level'] ?? 10,
            'reorder_quantity' => $data['reorder_quantity'] ?? 50,
        ]);

        $this->clearCache();
        return $product->load(['category', 'inventory']);
    }

    public function update(int $id, array $data): Product
    {
        $product = $this->productRepo->findOrFail($id);
        $this->authorizeAccess($product);

        $product = $this->productRepo->update($id, $data);
        $this->clearCache();

        return $product->load(['category', 'inventory']);
    }

    public function delete(int $id): bool
    {
        $product = $this->productRepo->findOrFail($id);
        $this->authorizeAccess($product);

        $result = $this->productRepo->delete($id);
        $this->clearCache();

        return $result;
    }

    public function generateAiDescription(int $productId, array $options = []): array
    {
        $product = $this->get($productId);

        $result = $this->aiService->generateDescription([
            'product_name' => $product->name,
            'category' => $product->category?->name ?? 'General',
            'keywords' => $options['keywords'] ?? $product->tags ?? [],
            'tone' => $options['tone'] ?? 'professional',
            'language' => $options['language'] ?? 'en',
            'current_description' => $product->description,
            'price' => $product->price,
            'attributes' => $product->attributes ?? [],
        ]);

        if (!empty($result['description'])) {
            $product->update([
                'ai_description' => $result['description'],
                'seo_title' => $result['seo_title'] ?? $product->seo_title,
                'seo_description' => $result['seo_description'] ?? $product->seo_description,
                'seo_keywords' => $result['seo_keywords'] ?? $product->seo_keywords,
            ]);
        }

        return $result;
    }

    public function getLowStock(): Collection
    {
        return $this->productRepo->getLowStock(TenantContext::getId());
    }

    public function getTopSelling(int $limit = 10): Collection
    {
        $cacheKey = 'tenant:' . TenantContext::getId() . ':top_selling';
        return Cache::remember($cacheKey, 600, function () use ($limit) {
            return $this->productRepo->getTopSelling(TenantContext::getId(), $limit);
        });
    }

    private function authorizeAccess(Product $product): void
    {
        if ($product->tenant_id !== TenantContext::getId()) {
            abort(403, 'Access denied to this product');
        }
    }

    private function clearCache(): void
    {
        $tenantId = TenantContext::getId();
        Cache::forget("tenant:{$tenantId}:top_selling");
        Cache::forget("tenant:{$tenantId}:dashboard_metrics");
    }
}
