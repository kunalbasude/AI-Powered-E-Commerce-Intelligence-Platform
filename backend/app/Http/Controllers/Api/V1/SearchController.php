<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Search", description="AI semantic search endpoints")
 */
class SearchController extends Controller
{
    public function __construct(private SearchService $searchService)
    {
    }

    /**
     * @OA\Post(path="/api/v1/search", summary="Semantic product search", tags={"Search"},
     *   @OA\RequestBody(required=true, @OA\JsonContent(
     *     required={"query"},
     *     @OA\Property(property="query", type="string", example="budget gaming laptops under 50k with RTX"),
     *     @OA\Property(property="top_k", type="integer", example=10),
     *     @OA\Property(property="filters", type="object")
     *   )),
     *   @OA\Response(response=200, description="Search results")
     * )
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|max:500',
            'top_k' => 'nullable|integer|min:1|max:50',
            'filters' => 'nullable|array',
        ]);

        $results = $this->searchService->semanticSearch(
            $request->input('query'),
            $request->input('filters', []),
            $request->integer('top_k', 10)
        );

        return ResponseHelper::success($results);
    }

    public function history(): JsonResponse
    {
        return ResponseHelper::success($this->searchService->getSearchHistory());
    }
}
