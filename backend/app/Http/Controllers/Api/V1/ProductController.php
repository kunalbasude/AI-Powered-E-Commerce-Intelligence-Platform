<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Products", description="Product management endpoints")
 */
class ProductController extends Controller
{
    public function __construct(private ProductService $productService)
    {
    }

    /**
     * @OA\Get(path="/api/v1/products", summary="List products", tags={"Products"}, security={{"bearerAuth":{}}},
     *   @OA\Parameter(name="page", in="query", @OA\Schema(type="integer")),
     *   @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *   @OA\Parameter(name="search", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="category_id", in="query", @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Products list")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'category_id', 'is_active', 'min_price', 'max_price', 'sort_by', 'sort_dir']);
        $products = $this->productService->list($filters, $request->integer('per_page', 15));
        return ResponseHelper::paginated($products);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create($request->validated());
        return ResponseHelper::created(new ProductResource($product), 'Product created successfully');
    }

    public function show(int $id): JsonResponse
    {
        $product = $this->productService->get($id);
        return ResponseHelper::success(new ProductResource($product));
    }

    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $product = $this->productService->update($id, $request->validated());
        return ResponseHelper::success(new ProductResource($product), 'Product updated');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->productService->delete($id);
        return ResponseHelper::success(null, 'Product deleted');
    }

    /**
     * @OA\Post(path="/api/v1/products/{id}/generate-description", summary="Generate AI description", tags={"Products"})
     */
    public function generateDescription(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'tone' => 'nullable|string|in:professional,casual,luxury,technical',
            'language' => 'nullable|string|max:5',
            'keywords' => 'nullable|array',
        ]);

        $result = $this->productService->generateAiDescription($id, $request->all());
        return ResponseHelper::success($result, 'AI description generated');
    }

    public function lowStock(): JsonResponse
    {
        $products = $this->productService->getLowStock();
        return ResponseHelper::success(ProductResource::collection($products));
    }

    public function topSelling(Request $request): JsonResponse
    {
        $limit = $request->integer('limit', 10);
        $products = $this->productService->getTopSelling($limit);
        return ResponseHelper::success(ProductResource::collection($products));
    }
}
