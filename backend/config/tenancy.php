<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tenant Isolation Strategy
    |--------------------------------------------------------------------------
    | 'row' = Row-level isolation using tenant_id column
    | 'database' = Separate database per tenant (not implemented in this version)
    */
    'strategy' => env('TENANT_STRATEGY', 'row'),

    'column' => 'tenant_id',

    'models' => [
        \App\Models\Product::class,
        \App\Models\Category::class,
        \App\Models\Order::class,
        \App\Models\OrderItem::class,
        \App\Models\Inventory::class,
        \App\Models\Payment::class,
        \App\Models\AiGenerationLog::class,
        \App\Models\SearchLog::class,
        \App\Models\ActivityLog::class,
    ],

    'subscription_plans' => [
        'free' => [
            'max_products' => 50,
            'max_users' => 2,
            'max_ai_requests' => 100,
            'features' => ['basic_analytics', 'product_management'],
        ],
        'starter' => [
            'max_products' => 500,
            'max_users' => 5,
            'max_ai_requests' => 1000,
            'features' => ['basic_analytics', 'product_management', 'ai_descriptions', 'semantic_search'],
        ],
        'professional' => [
            'max_products' => 5000,
            'max_users' => 20,
            'max_ai_requests' => 10000,
            'features' => ['advanced_analytics', 'product_management', 'ai_descriptions', 'semantic_search', 'demand_prediction', 'ai_chatbot', 'export'],
        ],
        'enterprise' => [
            'max_products' => -1,
            'max_users' => -1,
            'max_ai_requests' => -1,
            'features' => ['advanced_analytics', 'product_management', 'ai_descriptions', 'semantic_search', 'demand_prediction', 'ai_chatbot', 'export', 'api_access', 'custom_integrations', 'priority_support'],
        ],
    ],
];
