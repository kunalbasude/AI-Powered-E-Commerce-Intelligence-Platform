<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Analytics", description="Analytics and reporting endpoints")
 */
class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analyticsService)
    {
    }

    public function dashboard(): JsonResponse
    {
        return ResponseHelper::success($this->analyticsService->getDashboardMetrics());
    }

    public function revenueChart(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getRevenueChart(
            $request->input('period', 'monthly'),
            $request->integer('months', 12)
        );
        return ResponseHelper::success($data);
    }

    public function orderTrends(Request $request): JsonResponse
    {
        $data = $this->analyticsService->getOrderTrends($request->integer('days', 30));
        return ResponseHelper::success($data);
    }

    public function categoryBreakdown(): JsonResponse
    {
        return ResponseHelper::success($this->analyticsService->getCategoryBreakdown());
    }

    public function export(Request $request): JsonResponse
    {
        $data = $this->analyticsService->exportReport(
            $request->input('type', 'summary'),
            $request->all()
        );
        return ResponseHelper::success($data);
    }
}
