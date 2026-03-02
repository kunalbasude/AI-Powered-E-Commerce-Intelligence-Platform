<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\UpdateInventoryRequest;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(name="Inventory", description="Inventory management endpoints")
 */
class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService)
    {
    }

    public function lowStock(): JsonResponse
    {
        return ResponseHelper::success($this->inventoryService->getLowStock());
    }

    public function outOfStock(): JsonResponse
    {
        return ResponseHelper::success($this->inventoryService->getOutOfStock());
    }

    public function updateStock(UpdateInventoryRequest $request, int $productId): JsonResponse
    {
        $inventory = $this->inventoryService->updateStock(
            $productId,
            $request->integer('quantity'),
            $request->input('operation', 'set')
        );
        return ResponseHelper::success($inventory, 'Stock updated');
    }

    public function predictDemand(int $productId): JsonResponse
    {
        $prediction = $this->inventoryService->predictDemand($productId);
        return ResponseHelper::success($prediction);
    }

    public function history(int $productId): JsonResponse
    {
        $data = $this->inventoryService->getHistoricalData($productId);
        return ResponseHelper::success($data);
    }
}
