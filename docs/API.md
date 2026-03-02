# 📚 API Reference

Complete API documentation for the AI-Powered E-Commerce Intelligence Platform.

**Base URL**: `https://your-domain.com/api/v1`  
**AI Service Base URL**: `https://your-domain.com/ai/api/v1`  
**Auth**: Bearer JWT token in `Authorization: Bearer <token>` header  
**Content-Type**: `application/json`

---

## Table of Contents

1. [Authentication](#1-authentication)
2. [Tenants](#2-tenants)
3. [Products](#3-products)
4. [Categories](#4-categories)
5. [Orders](#5-orders)
6. [Inventory](#6-inventory)
7. [Analytics](#7-analytics)
8. [Search](#8-search)
9. [Subscriptions](#9-subscriptions)
10. [AI Endpoints](#10-ai-endpoints)
11. [Error Responses](#11-error-responses)
12. [Rate Limits](#12-rate-limits)

---

## 1. Authentication

### 1.1 Register

Create a new tenant account with admin user.

```
POST /api/v1/auth/register
```

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@mystore.com",
  "password": "SecurePass123!",
  "password_confirmation": "SecurePass123!",
  "store_name": "My Awesome Store",
  "store_slug": "my-awesome-store",
  "plan": "starter"
}
```

**Response `201`:**
```json
{
  "success": true,
  "message": "Registration successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@mystore.com",
      "role": "owner"
    },
    "tenant": {
      "id": 1,
      "name": "My Awesome Store",
      "slug": "my-awesome-store",
      "plan": "starter"
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

---

### 1.2 Login

```
POST /api/v1/auth/login
```

**Request Body:**
```json
{
  "email": "john@mystore.com",
  "password": "SecurePass123!"
}
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@mystore.com",
      "role": "owner",
      "tenant_id": 1
    }
  }
}
```

---

### 1.3 Refresh Token

```
POST /api/v1/auth/refresh
Authorization: Bearer <expired_or_valid_token>
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

---

### 1.4 Logout

```
POST /api/v1/auth/logout
Authorization: Bearer <token>
```

**Response `200`:**
```json
{
  "success": true,
  "message": "Successfully logged out"
}
```

---

### 1.5 Get Current User

```
GET /api/v1/auth/me
Authorization: Bearer <token>
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@mystore.com",
    "role": "owner",
    "permissions": ["view_products", "manage_products", "view_orders", "manage_orders"],
    "tenant": {
      "id": 1,
      "name": "My Awesome Store",
      "slug": "my-awesome-store",
      "plan": "starter",
      "subscription_ends_at": "2025-01-31T00:00:00Z"
    }
  }
}
```

---

## 2. Tenants

### 2.1 Get Tenant Info

```
GET /api/v1/tenant
Authorization: Bearer <token>
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "My Awesome Store",
    "slug": "my-awesome-store",
    "domain": "my-awesome-store.aicommerce.com",
    "plan": "starter",
    "settings": {
      "currency": "USD",
      "timezone": "Asia/Kolkata",
      "low_stock_threshold": 10
    },
    "subscription": {
      "plan": "starter",
      "status": "active",
      "ends_at": "2025-01-31T00:00:00Z"
    },
    "stats": {
      "total_products": 45,
      "total_orders": 203,
      "total_revenue": 15420.50
    }
  }
}
```

---

### 2.2 Update Tenant Settings

```
PUT /api/v1/tenant
Authorization: Bearer <token>
Role: admin, owner
```

**Request Body:**
```json
{
  "name": "My Awesome Store Updated",
  "settings": {
    "currency": "INR",
    "timezone": "Asia/Kolkata",
    "low_stock_threshold": 5,
    "notification_email": "alerts@mystore.com"
  }
}
```

**Response `200`:**
```json
{
  "success": true,
  "message": "Tenant settings updated",
  "data": { "...updated tenant object..." }
}
```

---

## 3. Products

### 3.1 List Products

```
GET /api/v1/products
Authorization: Bearer <token>
```

**Query Parameters:**
| Param | Type | Description |
|-------|------|-------------|
| `page` | int | Page number (default: 1) |
| `per_page` | int | Items per page (default: 15, max: 100) |
| `search` | string | Search by name/SKU |
| `category_id` | int | Filter by category |
| `status` | string | `active`, `inactive`, `out_of_stock` |
| `min_price` | float | Minimum price filter |
| `max_price` | float | Maximum price filter |
| `low_stock` | bool | Show only low stock items |
| `sort_by` | string | `name`, `price`, `created_at`, `stock` |
| `sort_dir` | string | `asc`, `desc` |

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 1,
        "name": "Premium Wireless Headphones",
        "slug": "premium-wireless-headphones",
        "sku": "ELEC-001",
        "description": "AI-generated SEO-optimized description...",
        "price": "299.99",
        "compare_price": "399.99",
        "cost_price": "150.00",
        "category": {
          "id": 2,
          "name": "Electronics"
        },
        "inventory": {
          "quantity": 45,
          "reserved_quantity": 3,
          "available_quantity": 42,
          "low_stock_threshold": 10,
          "status": "in_stock"
        },
        "images": ["https://..."],
        "is_active": true,
        "created_at": "2024-01-15T10:00:00Z"
      }
    ],
    "meta": {
      "current_page": 1,
      "per_page": 15,
      "total": 45,
      "last_page": 3
    },
    "links": {
      "first": "...",
      "last": "...",
      "prev": null,
      "next": "/api/v1/products?page=2"
    }
  }
}
```

---

### 3.2 Create Product

```
POST /api/v1/products
Authorization: Bearer <token>
Role: admin, owner, staff (with manage_products permission)
```

**Request Body:**
```json
{
  "name": "New Product",
  "sku": "PROD-002",
  "description": "Product description",
  "price": 49.99,
  "compare_price": 79.99,
  "cost_price": 20.00,
  "category_id": 1,
  "initial_stock": 100,
  "low_stock_threshold": 10,
  "images": ["https://cdn.example.com/image1.jpg"],
  "attributes": {
    "color": "Blue",
    "size": "Medium",
    "weight": "500g"
  },
  "is_active": true
}
```

**Response `201`:**
```json
{
  "success": true,
  "message": "Product created successfully",
  "data": { "...product object..." }
}
```

---

### 3.3 Get Product

```
GET /api/v1/products/{id}
Authorization: Bearer <token>
```

**Response `200`:** Full product object with category, inventory, and AI generation logs.

---

### 3.4 Update Product

```
PUT /api/v1/products/{id}
Authorization: Bearer <token>
```

**Request Body:** Any subset of product fields.

---

### 3.5 Delete Product

```
DELETE /api/v1/products/{id}
Authorization: Bearer <token>
Role: admin, owner
```

**Response `200`:**
```json
{
  "success": true,
  "message": "Product deleted successfully"
}
```

> Products are soft-deleted (`deleted_at` timestamp set). Data is preserved for historical orders.

---

## 4. Categories

### 4.1 List Categories

```
GET /api/v1/categories
Authorization: Bearer <token>
```

**Response `200`:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Electronics",
      "slug": "electronics",
      "description": "Electronic devices and accessories",
      "parent_id": null,
      "children": [
        { "id": 3, "name": "Smartphones", "slug": "smartphones" }
      ],
      "product_count": 12
    }
  ]
}
```

---

### 4.2 Create / Update / Delete Categories

```
POST   /api/v1/categories
PUT    /api/v1/categories/{id}
DELETE /api/v1/categories/{id}
```

Role required: `admin` or `owner`.

---

## 5. Orders

### 5.1 List Orders

```
GET /api/v1/orders
Authorization: Bearer <token>
```

**Query Parameters:**
| Param | Type | Description |
|-------|------|-------------|
| `status` | string | `pending`, `processing`, `shipped`, `delivered`, `cancelled`, `refunded` |
| `date_from` | date | Filter from date (Y-m-d) |
| `date_to` | date | Filter to date (Y-m-d) |
| `customer_email` | string | Filter by customer email |
| `page` | int | Page number |

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 101,
        "order_number": "ORD-2024-0101",
        "status": "processing",
        "customer": {
          "name": "Jane Smith",
          "email": "jane@example.com"
        },
        "items_count": 3,
        "subtotal": "149.97",
        "tax": "12.00",
        "shipping": "9.99",
        "total": "171.96",
        "payment_status": "paid",
        "created_at": "2024-01-20T14:30:00Z"
      }
    ],
    "meta": { "...pagination..." }
  }
}
```

---

### 5.2 Get Order Detail

```
GET /api/v1/orders/{id}
Authorization: Bearer <token>
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "id": 101,
    "order_number": "ORD-2024-0101",
    "status": "processing",
    "customer": {
      "name": "Jane Smith",
      "email": "jane@example.com",
      "phone": "+91-9876543210"
    },
    "items": [
      {
        "id": 1,
        "product": {
          "id": 5,
          "name": "Premium Wireless Headphones",
          "sku": "ELEC-001",
          "image": "https://..."
        },
        "quantity": 2,
        "unit_price": "299.99",
        "total": "599.98"
      }
    ],
    "billing_address": { "...address fields..." },
    "shipping_address": { "...address fields..." },
    "payment": {
      "method": "razorpay",
      "transaction_id": "pay_abc123",
      "status": "paid",
      "paid_at": "2024-01-20T14:35:00Z"
    },
    "timeline": [
      { "status": "pending", "timestamp": "2024-01-20T14:30:00Z" },
      { "status": "processing", "timestamp": "2024-01-20T14:35:00Z" }
    ]
  }
}
```

---

### 5.3 Update Order Status

```
PATCH /api/v1/orders/{id}/status
Authorization: Bearer <token>
```

**Request Body:**
```json
{
  "status": "shipped",
  "tracking_number": "TRK-9876543210",
  "notes": "Shipped via FedEx"
}
```

**Valid Status Transitions:**
```
pending → processing → shipped → delivered
pending → cancelled
processing → cancelled
delivered → refunded
```

---

### 5.4 Create Order

```
POST /api/v1/orders
Authorization: Bearer <token>
```

**Request Body:**
```json
{
  "customer": {
    "name": "Jane Smith",
    "email": "jane@example.com",
    "phone": "+91-9876543210"
  },
  "items": [
    { "product_id": 5, "quantity": 2 },
    { "product_id": 8, "quantity": 1 }
  ],
  "billing_address": {
    "line1": "123 Main St",
    "city": "Mumbai",
    "state": "Maharashtra",
    "country": "IN",
    "postal_code": "400001"
  },
  "shipping_address": { "...same format..." },
  "payment_method": "razorpay",
  "notes": "Leave at door"
}
```

---

## 6. Inventory

### 6.1 List Inventory

```
GET /api/v1/inventory
Authorization: Bearer <token>
```

**Query Parameters:** `low_stock`, `out_of_stock`, `product_id`, `page`

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 1,
        "product": {
          "id": 5,
          "name": "Premium Wireless Headphones",
          "sku": "ELEC-001"
        },
        "quantity": 45,
        "reserved_quantity": 3,
        "available_quantity": 42,
        "low_stock_threshold": 10,
        "status": "in_stock",
        "last_restocked_at": "2024-01-15T10:00:00Z"
      }
    ],
    "summary": {
      "total_products": 20,
      "low_stock_count": 3,
      "out_of_stock_count": 1,
      "total_value": 45820.50
    }
  }
}
```

---

### 6.2 Update Inventory

```
PATCH /api/v1/inventory/{product_id}
Authorization: Bearer <token>
```

**Request Body:**
```json
{
  "adjustment_type": "restock",
  "quantity": 50,
  "reason": "Weekly restock from supplier",
  "reference": "PO-2024-001"
}
```

`adjustment_type`: `restock`, `sale`, `damage`, `return`, `adjustment`

---

## 7. Analytics

### 7.1 Dashboard Summary

```
GET /api/v1/analytics/summary
Authorization: Bearer <token>
```

**Query Parameters:** `period` (`today`, `week`, `month`, `quarter`, `year`)

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "period": "month",
    "revenue": {
      "current": 15420.50,
      "previous": 12300.00,
      "change_percent": 25.4,
      "trend": "up"
    },
    "orders": {
      "current": 203,
      "previous": 167,
      "change_percent": 21.6
    },
    "products": {
      "total": 45,
      "active": 42,
      "low_stock": 3
    },
    "customers": {
      "new": 28,
      "returning": 175,
      "total": 203
    }
  }
}
```

---

### 7.2 Revenue Chart Data

```
GET /api/v1/analytics/revenue
Authorization: Bearer <token>
```

**Query Parameters:** `period`, `group_by` (`day`, `week`, `month`)

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "labels": ["Jan 1", "Jan 2", "Jan 3"],
    "revenue": [450.00, 780.50, 1200.00],
    "orders": [5, 9, 14],
    "average_order_value": [90.00, 86.72, 85.71]
  }
}
```

---

### 7.3 Top Products

```
GET /api/v1/analytics/top-products
Authorization: Bearer <token>
```

**Query Parameters:** `period`, `limit` (default: 10), `metric` (`revenue`, `quantity`, `orders`)

---

### 7.4 Category Performance

```
GET /api/v1/analytics/categories
Authorization: Bearer <token>
```

---

## 8. Search

### 8.1 Keyword Search

```
GET /api/v1/search?q=wireless+headphones
Authorization: Bearer <token>
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "query": "wireless headphones",
    "results": [ { "...product objects..." } ],
    "total": 8,
    "search_type": "keyword"
  }
}
```

---

## 9. Subscriptions

### 9.1 Get Current Subscription

```
GET /api/v1/subscription
Authorization: Bearer <token>
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "plan": "starter",
    "status": "active",
    "started_at": "2024-01-01T00:00:00Z",
    "ends_at": "2025-01-31T00:00:00Z",
    "features": {
      "max_products": 500,
      "max_orders_per_month": 1000,
      "ai_descriptions_per_month": 100,
      "ai_search": true,
      "demand_forecasting": false,
      "analytics_export": true
    },
    "usage": {
      "products": 45,
      "orders_this_month": 203,
      "ai_descriptions_this_month": 23
    }
  }
}
```

---

### 9.2 Upgrade Subscription

```
POST /api/v1/subscription/upgrade
Authorization: Bearer <token>
```

**Request Body:**
```json
{
  "plan": "pro",
  "billing_cycle": "monthly",
  "payment_method_token": "razorpay_token_here"
}
```

---

## 10. AI Endpoints

All AI endpoints are proxied through the Laravel backend which calls the Python FastAPI service.

### 10.1 Generate Product Description

```
POST /api/v1/ai/generate-description
Authorization: Bearer <token>
```

**Request Body:**
```json
{
  "product_name": "Premium Wireless Headphones",
  "category": "Electronics",
  "attributes": {
    "brand": "SoundPro",
    "color": "Midnight Black",
    "features": ["40hr battery", "Active Noise Cancelling", "Foldable design"],
    "price": 299.99,
    "target_audience": "audiophiles, remote workers"
  },
  "tone": "professional",
  "length": "medium"
}
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "description": "Experience audio perfection with the SoundPro Premium Wireless Headphones — the ultimate companion for audiophiles and remote workers alike. Featuring cutting-edge Active Noise Cancelling technology, these Midnight Black headphones deliver 40 hours of uninterrupted, studio-quality sound...",
    "seo_title": "SoundPro Premium Wireless Headphones - 40Hr ANC | Best Audiophile Choice",
    "meta_description": "Shop SoundPro Premium Wireless Headphones with 40-hour battery life, Active Noise Cancelling...",
    "keywords": ["wireless headphones", "active noise cancelling", "audiophile headphones"],
    "tokens_used": 387,
    "model": "gpt-4"
  }
}
```

---

### 10.2 Semantic Search

```
POST /api/v1/ai/semantic-search
Authorization: Bearer <token>
```

**Request Body:**
```json
{
  "query": "comfortable headphones for long work sessions",
  "top_k": 5,
  "filters": {
    "category_id": 2,
    "min_price": 50,
    "max_price": 500,
    "in_stock_only": true
  }
}
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "query": "comfortable headphones for long work sessions",
    "results": [
      {
        "product_id": 5,
        "product_name": "Premium Wireless Headphones",
        "similarity_score": 0.94,
        "price": "299.99",
        "in_stock": true,
        "category": "Electronics"
      },
      {
        "product_id": 12,
        "product_name": "Memory Foam Office Headset",
        "similarity_score": 0.87,
        "price": "149.99",
        "in_stock": true,
        "category": "Electronics"
      }
    ],
    "total_results": 5,
    "search_time_ms": 42
  }
}
```

---

### 10.3 Demand Forecast

```
POST /api/v1/ai/demand-forecast
Authorization: Bearer <token>
```

**Request Body:**
```json
{
  "product_id": 5,
  "forecast_days": 30,
  "include_seasonality": true
}
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "product_id": 5,
    "product_name": "Premium Wireless Headphones",
    "forecast_period": "30 days",
    "predictions": [
      {
        "date": "2024-02-01",
        "predicted_demand": 8,
        "lower_bound": 5,
        "upper_bound": 12
      }
    ],
    "summary": {
      "total_predicted_demand": 245,
      "average_daily_demand": 8.2,
      "peak_day": "2024-02-14",
      "peak_demand": 18
    },
    "recommendation": "Restock 300 units by Feb 10 to meet predicted demand with buffer stock",
    "current_stock": 42,
    "days_until_stockout": 5
  }
}
```

---

### 10.4 RAG Chatbot

```
POST /api/v1/ai/chat
Authorization: Bearer <token>
```

**Request Body:**
```json
{
  "message": "What are my top 5 products by revenue this month?",
  "session_id": "chat_session_abc123",
  "context": {
    "include_products": true,
    "include_analytics": true
  }
}
```

**Response `200`:**
```json
{
  "success": true,
  "data": {
    "message": "Based on your store data for January 2024, your top 5 products by revenue are:\n\n1. **Premium Wireless Headphones** — ₹45,299 (51 units)\n2. **Mechanical Gaming Keyboard** — ₹32,150 (89 units)\n3. **4K Webcam Pro** — ₹28,700 (41 units)\n4. **USB-C Hub 7-in-1** — ₹18,450 (123 units)\n5. **Noise Isolating Earbuds** — ₹15,200 (76 units)\n\nTogether these 5 products account for 62% of your total monthly revenue.",
    "session_id": "chat_session_abc123",
    "sources": [
      { "type": "analytics", "period": "2024-01" },
      { "type": "product", "ids": [5, 7, 11, 3, 9] }
    ],
    "tokens_used": 512
  }
}
```

---

### 10.5 Get Chat History

```
GET /api/v1/ai/chat/history?session_id=chat_session_abc123
Authorization: Bearer <token>
```

---

### 10.6 Clear Chat History

```
DELETE /api/v1/ai/chat/history/{session_id}
Authorization: Bearer <token>
```

---

### 10.7 Generate Product Embeddings

```
POST /api/v1/ai/embeddings/generate
Authorization: Bearer <token>
Role: admin, owner
```

**Request Body:**
```json
{
  "product_ids": [1, 2, 3, 4, 5],
  "rebuild_index": false
}
```

Triggers a background job to generate/update FAISS vector embeddings.

**Response `202`:**
```json
{
  "success": true,
  "message": "Embedding generation queued",
  "data": {
    "job_id": "job_abc123",
    "products_queued": 5
  }
}
```

---

## 11. Error Responses

All errors follow a consistent format:

```json
{
  "success": false,
  "message": "Human-readable error message",
  "errors": {
    "field_name": ["Validation error detail"]
  },
  "code": "ERROR_CODE"
}
```

### HTTP Status Codes

| Code | Meaning |
|------|---------|
| `200` | OK |
| `201` | Created |
| `202` | Accepted (async job queued) |
| `400` | Bad Request — validation failed |
| `401` | Unauthorized — missing/invalid JWT |
| `403` | Forbidden — insufficient permissions |
| `404` | Not Found |
| `422` | Unprocessable Entity — business rule violation |
| `429` | Too Many Requests — rate limit exceeded |
| `500` | Internal Server Error |

### Common Error Codes

| Code | Description |
|------|-------------|
| `AUTH_INVALID_CREDENTIALS` | Wrong email/password |
| `AUTH_TOKEN_EXPIRED` | JWT expired, use refresh endpoint |
| `AUTH_INSUFFICIENT_PERMISSIONS` | User role cannot perform this action |
| `TENANT_NOT_FOUND` | Tenant resolved to null |
| `SUBSCRIPTION_LIMIT_REACHED` | Plan limit exceeded (products, AI calls, etc.) |
| `PRODUCT_NOT_FOUND` | Product doesn't exist or belongs to different tenant |
| `ORDER_INVALID_STATUS_TRANSITION` | Cannot move order to requested status |
| `AI_SERVICE_UNAVAILABLE` | Python AI microservice down |
| `EMBEDDING_NOT_GENERATED` | Product has no vector embedding yet |

---

## 12. Rate Limits

| Endpoint Group | Limit |
|---------------|-------|
| Authentication (`/auth/*`) | 5 req/min per IP |
| General API | 60 req/min per tenant |
| AI Endpoints | 10 req/min per tenant |
| Search | 30 req/min per tenant |

Rate limit headers returned on every response:
```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 58
X-RateLimit-Reset: 1706789400
```

When exceeded:
```json
{
  "success": false,
  "message": "Too many requests. Please retry after 45 seconds.",
  "code": "RATE_LIMIT_EXCEEDED",
  "retry_after": 45
}
```
