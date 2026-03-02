<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Helpers\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::forTenant()
            ->roots()
            ->with('children')
            ->active()
            ->orderBy('sort_order')
            ->get();

        return ResponseHelper::success($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|integer|exists:categories,id',
            'description' => 'nullable|string|max:1000',
            'image_url' => 'nullable|url',
            'sort_order' => 'nullable|integer',
        ]);

        $category = Category::create([
            'tenant_id' => TenantContext::getId(),
            ...$request->validated(),
        ]);

        return ResponseHelper::created($category, 'Category created');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $category = Category::forTenant()->findOrFail($id);
        $category->update($request->validated());
        return ResponseHelper::success($category, 'Category updated');
    }

    public function destroy(int $id): JsonResponse
    {
        $category = Category::forTenant()->findOrFail($id);
        $category->delete();
        return ResponseHelper::success(null, 'Category deleted');
    }
}
