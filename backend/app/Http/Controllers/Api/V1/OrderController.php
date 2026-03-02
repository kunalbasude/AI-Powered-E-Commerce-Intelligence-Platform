<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Orders", description="Order management endpoints")
 */
class OrderController extends Controller
{
    public function __construct(private OrderService $orderService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'payment_status', 'from_date', 'to_date', 'search']);
        $orders = $this->orderService->list($filters, $request->integer('per_page', 15));
        return ResponseHelper::paginated($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create($request->validated());
        return ResponseHelper::created($order, 'Order created successfully');
    }

    public function show(int $id): JsonResponse
    {
        $order = $this->orderService->get($id);
        return ResponseHelper::success($order);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate(['status' => 'required|string']);
        $status = OrderStatus::from($request->input('status'));
        $order = $this->orderService->updateStatus($id, $status);
        return ResponseHelper::success($order, 'Order status updated');
    }

    public function revenue(Request $request): JsonResponse
    {
        $data = $this->orderService->getRevenueByPeriod(
            $request->input('period', 'monthly'),
            $request->input('from'),
            $request->input('to')
        );
        return ResponseHelper::success($data);
    }

    public function recent(Request $request): JsonResponse
    {
        $orders = $this->orderService->getRecentOrders($request->integer('limit', 10));
        return ResponseHelper::success($orders);
    }
}
