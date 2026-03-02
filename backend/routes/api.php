<?php

use App\Http\Controllers\Api\V1\AiChatController;
use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\TenantController;
use App\Http\Controllers\Api\V1\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Version 1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ── Public Auth Routes ──
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    // ── Webhook Routes (public, signature-verified) ──
    Route::prefix('webhooks')->group(function () {
        Route::post('stripe', [WebhookController::class, 'stripe']);
        Route::post('razorpay', [WebhookController::class, 'razorpay']);
    });

    // ── Subscription Plans (public) ──
    Route::get('plans', [SubscriptionController::class, 'plans']);

    // ── Authenticated Routes ──
    Route::middleware(['auth:api', 'tenant'])->group(function () {

        // Auth
        Route::prefix('auth')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::post('refresh', [AuthController::class, 'refresh']);
            Route::get('me', [AuthController::class, 'me']);
        });

        // Tenant / Store
        Route::prefix('tenant')->group(function () {
            Route::get('/', [TenantController::class, 'show']);
            Route::put('/', [TenantController::class, 'update']);
            Route::get('usage', [TenantController::class, 'usage']);
        });

        // Products
        Route::apiResource('products', ProductController::class);
        Route::get('products-low-stock', [ProductController::class, 'lowStock']);
        Route::get('products-top-selling', [ProductController::class, 'topSelling']);
        Route::post('products/{id}/generate-description', [ProductController::class, 'generateDescription'])
            ->middleware('subscription:ai_descriptions');

        // Categories
        Route::apiResource('categories', CategoryController::class);

        // Orders
        Route::apiResource('orders', OrderController::class)->except(['update', 'destroy']);
        Route::patch('orders/{id}/status', [OrderController::class, 'updateStatus']);
        Route::get('orders-revenue', [OrderController::class, 'revenue']);
        Route::get('orders-recent', [OrderController::class, 'recent']);

        // Inventory
        Route::prefix('inventory')->group(function () {
            Route::get('low-stock', [InventoryController::class, 'lowStock']);
            Route::get('out-of-stock', [InventoryController::class, 'outOfStock']);
            Route::put('{productId}/stock', [InventoryController::class, 'updateStock']);
            Route::get('{productId}/history', [InventoryController::class, 'history']);
            Route::get('{productId}/predict', [InventoryController::class, 'predictDemand'])
                ->middleware('subscription:demand_prediction');
        });

        // Analytics
        Route::prefix('analytics')->group(function () {
            Route::get('dashboard', [AnalyticsController::class, 'dashboard']);
            Route::get('revenue-chart', [AnalyticsController::class, 'revenueChart']);
            Route::get('order-trends', [AnalyticsController::class, 'orderTrends']);
            Route::get('category-breakdown', [AnalyticsController::class, 'categoryBreakdown']);
            Route::get('export', [AnalyticsController::class, 'export'])
                ->middleware('subscription:export');
        });

        // AI Semantic Search
        Route::post('search', [SearchController::class, 'search'])
            ->middleware('subscription:semantic_search');
        Route::get('search/history', [SearchController::class, 'history']);

        // AI Chatbot
        Route::post('ai/chat', [AiChatController::class, 'chat'])
            ->middleware('subscription:ai_chatbot');

        // Subscriptions
        Route::prefix('subscription')->group(function () {
            Route::get('current', [SubscriptionController::class, 'current']);
            Route::post('subscribe', [SubscriptionController::class, 'subscribe']);
            Route::post('cancel', [SubscriptionController::class, 'cancel']);
        });
    });
});
