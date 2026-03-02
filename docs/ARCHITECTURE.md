# 🏗️ System Architecture

Deep-dive technical documentation for the AI-Powered E-Commerce Intelligence Platform.

---

## Table of Contents

1. [System Overview](#1-system-overview)
2. [Service Architecture](#2-service-architecture)
3. [Multi-Tenancy Design](#3-multi-tenancy-design)
4. [Database Schema](#4-database-schema)
5. [AI & ML Pipeline](#5-ai--ml-pipeline)
6. [Caching Architecture](#6-caching-architecture)
7. [Authentication & Authorization](#7-authentication--authorization)
8. [Queue & Job Processing](#8-queue--job-processing)
9. [API Design Principles](#9-api-design-principles)
10. [Security Architecture](#10-security-architecture)
11. [Performance Optimizations](#11-performance-optimizations)
12. [Data Flow Diagrams](#12-data-flow-diagrams)

---

## 1. System Overview

The platform is built as a **microservices-oriented monolith** — a pragmatic architecture that combines the simplicity of a monolith with the separation of concerns of microservices.

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                           EXTERNAL CLIENTS                                  │
│                                                                             │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌───────────────┐  │
│  │  Web Browser │  │  Mobile App  │  │  3rd Party   │  │  Webhooks     │  │
│  │  (Bootstrap) │  │  (Future)    │  │  Integrations│  │  (Payments)   │  │
│  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘  └───────┬───────┘  │
└─────────┼─────────────────┼─────────────────┼───────────────────┼──────────┘
          │ HTTPS/443        │                 │                   │
┌─────────▼─────────────────▼─────────────────▼───────────────────▼──────────┐
│                         NGINX REVERSE PROXY                                 │
│                                                                             │
│  • SSL/TLS Termination (Let's Encrypt)                                      │
│  • Rate Limiting (5 zones: api, login, ai, search, global)                  │
│  • Gzip Compression                                                         │
│  • Static Asset Caching (1 year for JS/CSS/images)                          │
│  • CORS Headers                                                             │
│  • Security Headers (HSTS, X-Frame, X-XSS, CSP)                            │
│  • Upstream Load Balancing (multiple backends if scaled)                    │
│                                                                             │
│  Routes:  /api/v1/*  →  Laravel Backend                                     │
│           /ai/*      →  FastAPI AI Service                                   │
│           /*         →  Frontend Static Files                               │
└──────────────────────────┬───────────────────┬─────────────────────────────┘
                           │                   │
          ┌────────────────▼──┐           ┌────▼──────────────────┐
          │   LARAVEL 10 API  │           │  FASTAPI AI SERVICE   │
          │   PHP 8.2-FPM     │           │  Python 3.11          │
          │   Port: 9000      │◄─HTTP────►│  Port: 8001           │
          │                   │           │                        │
          │  ┌─────────────┐  │           │  ┌──────────────────┐ │
          │  │ Controllers │  │           │  │  /generate-desc  │ │
          │  │ Services    │  │           │  │  /semantic-search│ │
          │  │ Repositories│  │           │  │  /demand-forecast│ │
          │  │ Jobs/Events │  │           │  │  /chat (RAG)     │ │
          │  │ Policies    │  │           │  │  /embeddings     │ │
          │  └─────────────┘  │           │  └──────────────────┘ │
          │                   │           │                        │
          │  Queue: Redis     │           │  sentence-transformers │
          │  Cache: Redis     │           │  FAISS vector index    │
          │  Sessions: Redis  │           │  OpenAI/Claude API     │
          └─────────┬─────────┘           │  Prophet forecasting  │
                    │                     └──────────┬─────────────┘
                    │                                │
          ┌─────────▼────────────────────────────────▼─────────────┐
          │                    DATA LAYER                           │
          │                                                         │
          │  ┌──────────────┐  ┌─────────────┐  ┌──────────────┐  │
          │  │  MySQL 8.0   │  │  Redis 7.0  │  │  FAISS Index │  │
          │  │              │  │             │  │  (on disk)   │  │
          │  │ Primary DB   │  │ Cache/Queue │  │              │  │
          │  │ 13 tables    │  │ Sessions    │  │ 384-dim vecs │  │
          │  │ Row-level    │  │ Rate limits │  │ IVF index    │  │
          │  │ tenancy      │  │ Chat hist   │  │ L2 distance  │  │
          │  └──────────────┘  └─────────────┘  └──────────────┘  │
          └─────────────────────────────────────────────────────────┘
```

---

## 2. Service Architecture

### 2.1 Laravel Backend Architecture

The backend follows **Repository + Service pattern** with clean separation of concerns:

```
HTTP Request
    │
    ▼
Middleware Stack
    ├── CORS
    ├── TenantMiddleware       ← Resolves tenant from JWT / subdomain
    ├── JWTAuthentication      ← Validates Bearer token
    ├── RoleMiddleware         ← Checks Spatie roles
    ├── SubscriptionMiddleware ← Checks plan feature gates
    └── RateLimitMiddleware    ← Per-tenant sliding window
    │
    ▼
Controller
    ├── Validates request (FormRequest)
    ├── Calls Service method
    └── Returns JsonResource
    │
    ▼
Service Layer
    ├── Business logic
    ├── Calls Repository for data access
    ├── Dispatches jobs to queue
    ├── Fires events
    └── Handles external API calls (AI service)
    │
    ▼
Repository Layer
    ├── Eloquent query building
    ├── Automatic tenant_id scoping
    └── Returns model instances / collections
    │
    ▼
MySQL + Redis
```

### 2.2 FastAPI AI Service Architecture

```
HTTP Request (from Laravel backend or direct)
    │
    ▼
Middleware Stack
    ├── RequestTimingMiddleware   ← Log response times
    ├── ServiceTokenAuth          ← Validate internal token
    └── RateLimiterMiddleware     ← Redis sliding window per tenant
    │
    ▼
Router (5 routers registered at app startup)
    │
    ├── /ai/generate-description  → LLMService.generate_description()
    ├── /ai/semantic-search       → EmbeddingService + VectorStore.search()
    ├── /ai/demand-forecast       → PredictionService.forecast()
    ├── /ai/chat                  → ChatbotService.chat() → RAGService
    └── /embeddings/generate      → EmbeddingService.generate_batch()
    │
    ▼
Service Layer (6 services)
    ├── LLMService          ← OpenAI/Anthropic client
    ├── EmbeddingService    ← sentence-transformers (all-MiniLM-L6-v2)
    ├── VectorStore         ← FAISS index management
    ├── RAGService          ← Retrieval-Augmented Generation
    ├── PredictionService   ← Prophet time-series
    └── ChatbotService      ← Conversation management + RAG
    │
    ▼
External: OpenAI API / Anthropic API
Storage: FAISS index file + Redis
```

---

## 3. Multi-Tenancy Design

### 3.1 Tenancy Model

The platform uses **row-level tenancy** (also called "shared database, shared schema"):

- **All tables** have a `tenant_id` foreign key
- **TenantMiddleware** resolves the current tenant on every request
- **TenantContext** singleton stores the resolved tenant for the request lifecycle
- All Eloquent queries are **automatically scoped** to `tenant_id`

```
Request: GET /api/v1/products (JWT: user from tenant_id=3)
    │
    ▼
TenantMiddleware:
    1. Decode JWT → get user_id
    2. Load User → get tenant_id = 3
    3. Set TenantContext::setCurrentTenantId(3)
    │
    ▼
ProductRepository::getAll():
    SELECT * FROM products
    WHERE tenant_id = 3    ← Automatically injected
    AND deleted_at IS NULL
    LIMIT 15

RESULT: Only tenant 3's products returned ✅
```

### 3.2 Tenant Resolution

```
Tenant ID Resolution Priority:
1. JWT token (tenant_id claim) — Primary method
2. X-Tenant-ID header — For service-to-service calls
3. Subdomain (shop1.aicommerce.com → slug "shop1" → tenant_id) — For web
```

### 3.3 Tenant Isolation Guarantee

```
Database Level:
- tenant_id NOT NULL on all tables
- Composite indexes: (tenant_id, id), (tenant_id, slug), etc.
- BaseRepository always applies WHERE tenant_id = ? scope

Application Level:
- TenantMiddleware throws 401 if tenant cannot be resolved
- Policies check $resource->tenant_id === auth()->user()->tenant_id
- All API responses are scoped — no cross-tenant data leakage

Queue Level:
- All jobs carry tenant_id in their constructor
- Jobs restore TenantContext before processing

```

---

## 4. Database Schema

### 4.1 Entity Relationship Overview

```
tenants (1) ──────────────── (N) users
   │                                │
   │                                │ (created_by)
   ├── (N) products ────────────────┤
   │         │                      │
   │         │                      │ (processed_by)
   │         ├── (N) order_items    │
   │         │         │            │
   │         ├── (1) inventory      │
   │         │                      │
   │         └── (N) search_logs    │
   │                                │
   ├── (N) orders ──────────────────┤
   │         │
   │         ├── (N) order_items
   │         └── (1) payment
   │
   ├── (N) categories (self-referential)
   │
   ├── (1) subscription
   │
   └── (N) activity_logs
```

### 4.2 Core Tables

**tenants**
```sql
id | name | slug | domain | plan | settings (JSON) | is_active | created_at
```

**users**
```sql
id | tenant_id | name | email | password | role (admin/owner/staff)
   | is_active | email_verified_at | created_at
   -- Indexes: (tenant_id, email) UNIQUE
```

**products**
```sql
id | tenant_id | category_id | name | slug | sku | description
   | price | compare_price | cost_price | images (JSON)
   | attributes (JSON) | is_active | deleted_at | created_at
   -- Indexes: (tenant_id, sku) UNIQUE, (tenant_id, slug) UNIQUE
   -- FTS: name, description (FULLTEXT)
```

**inventories**
```sql
id | tenant_id | product_id | quantity | reserved_quantity
   | low_stock_threshold | last_restocked_at | created_at
   -- Computed: available_quantity = quantity - reserved_quantity
```

**orders**
```sql
id | tenant_id | order_number | user_id | status | customer_name
   | customer_email | billing_address (JSON) | shipping_address (JSON)
   | subtotal | tax | shipping | discount | total
   | notes | tracking_number | deleted_at | created_at
   -- Indexes: (tenant_id, order_number) UNIQUE, (tenant_id, status)
```

**order_items**
```sql
id | order_id | product_id | product_name | sku | quantity
   | unit_price | total | attributes (JSON)
```

**subscriptions**
```sql
id | tenant_id | plan (free/starter/pro/enterprise) | status
   | started_at | ends_at | cancelled_at | payment_id
```

**ai_generation_logs**
```sql
id | tenant_id | user_id | product_id | generation_type
   | prompt | response | tokens_used | model | duration_ms | created_at
```

---

## 5. AI & ML Pipeline

### 5.1 Embedding Generation Pipeline

```
Product Created/Updated (Laravel Event)
    │
    ▼
GenerateEmbeddingsJob dispatched to Redis queue
    │
    ▼
Queue Worker picks up job
    │
    ▼
POST http://ai-service:8001/api/v1/embeddings/generate
{
    "products": [
        {
            "id": 5,
            "tenant_id": 1,
            "text": "Premium Wireless Headphones [Electronics] Price: $299.99
                     40hr battery, Active Noise Cancelling, Foldable design"
        }
    ]
}
    │
    ▼
EmbeddingService.generate_batch(products)
    │
    ▼
sentence-transformers: all-MiniLM-L6-v2
    Input: concatenated product text
    Output: 384-dimensional float32 vector
    │
    ▼
VectorStore.add_product(tenant_id, product_id, vector)
    │
    ├── Store vector in FAISS IVFFlat index (tenant-partitioned)
    └── Store metadata in Redis: "faiss:product:{tenant_id}:{product_id}"
    │
    ▼
FAISS index persisted to disk: /app/data/faiss_{tenant_id}.index
```

### 5.2 Semantic Search Pipeline

```
User types: "comfortable headphones for long work sessions"
    │
    ▼
POST /api/v1/ai/semantic-search (Laravel API)
    │
    ▼
AiService calls POST http://ai-service:8001/api/v1/ai/semantic-search
    │
    ▼
EmbeddingService.embed_query("comfortable headphones for long work sessions")
    → 384-dim query vector
    │
    ▼
VectorStore.search(tenant_id=1, query_vector, top_k=5, filters={...})
    │
    ├── Load FAISS index for tenant_id=1
    ├── Apply metadata pre-filters (price range, category, in_stock)
    ├── faiss.index.search(query_vector, k=50)  ← Retrieve 50 candidates
    ├── Post-filter by price/category
    ├── Return top-k=5 with similarity scores
    │
    ▼
Results:
    [
        {product_id: 5, score: 0.94, "Premium Wireless Headphones"},
        {product_id: 12, score: 0.87, "Memory Foam Office Headset"},
        ...
    ]
    │
    ▼
Laravel fetches full product objects from MySQL (using returned product_ids)
Returns combined result to frontend
```

### 5.3 RAG Chatbot Pipeline

```
User: "What are my best selling products this month and should I restock?"
    │
    ▼
ChatbotService.chat(message, session_id, tenant_id)
    │
    ▼
Step 1: Load conversation history from Redis
    KEY: "chat:{tenant_id}:{session_id}"
    TTL: 24 hours
    │
    ▼
Step 2: RAGService.retrieve_context(message, tenant_id)
    ├── Semantic search: top 5 relevant products
    ├── Analytics data: revenue/order stats (from Laravel API or DB)
    └── Recent inventory snapshots
    │
    ▼
Step 3: Build LLM Prompt
    ┌─────────────────────────────────────────────────────────┐
    │ SYSTEM: You are a business intelligence assistant for   │
    │ {store_name}. Answer based only on the provided context.│
    │                                                         │
    │ CONTEXT:                                                │
    │ [Products data: top sellers, inventory levels, prices]  │
    │ [Analytics: revenue $15,420 this month, 203 orders]    │
    │                                                         │
    │ CONVERSATION HISTORY:                                   │
    │ [Last 5 exchanges]                                      │
    │                                                         │
    │ USER: What are my best selling products this month...   │
    └─────────────────────────────────────────────────────────┘
    │
    ▼
Step 4: LLMService.generate(prompt)
    → OpenAI GPT-4 (or Claude Sonnet as fallback)
    → Streaming response
    │
    ▼
Step 5: Save updated history to Redis
    │
    ▼
Response with:
    - message (grounded in real data)
    - sources cited (product IDs, data types used)
    - tokens consumed
```

### 5.4 Demand Forecasting Pipeline

```
Inventory view: "Predict demand for Headphones next 30 days"
    │
    ▼
POST /api/v1/ai/demand-forecast {product_id: 5, forecast_days: 30}
    │
    ▼
PredictionService.forecast(product_id, tenant_id, days)
    │
    ▼
Step 1: Fetch historical order data from MySQL
    SELECT DATE(created_at) as ds, SUM(quantity) as y
    FROM order_items oi JOIN orders o ON oi.order_id = o.id
    WHERE oi.product_id = 5 AND o.tenant_id = 1
    AND o.created_at >= NOW() - INTERVAL 180 DAY
    GROUP BY DATE(created_at)
    │
    ▼
Step 2: Prophet model fitting
    model = Prophet(
        seasonality_mode='multiplicative',
        weekly_seasonality=True,
        yearly_seasonality=True,
        changepoint_prior_scale=0.1
    )
    model.fit(historical_df)
    │
    ▼
Step 3: Generate forecast
    future = model.make_future_dataframe(periods=30)
    forecast = model.predict(future)
    → yhat (predicted demand)
    → yhat_lower (5th percentile)
    → yhat_upper (95th percentile)
    │
    ▼
Step 4: LLM Recommendation
    Prompt: "Given current stock of 42 units and predicted demand of 245 units
             over 30 days, provide a restocking recommendation."
    → "Restock 300 units by Feb 10 to meet predicted demand with buffer stock"
    │
    ▼
Response with chart data (30 daily predictions + confidence intervals)
```

---

## 6. Caching Architecture

### 6.1 Redis Cache Layers

```
Layer 1: Tenant Context Cache
    KEY:  tenant:{slug}
    TTL:  1 hour
    DATA: Tenant object (id, name, plan, settings)
    WHY:  Every request needs tenant — DB lookup on every req is wasteful

Layer 2: API Response Cache
    KEY:  api:{tenant_id}:{endpoint}:{params_hash}
    TTL:  5 minutes (analytics), 1 minute (products)
    DATA: Full JSON API response
    INVALIDATE ON: Product create/update/delete

Layer 3: Product Embedding Metadata
    KEY:  faiss:product:{tenant_id}:{product_id}
    TTL:  No expiry (manual invalidation)
    DATA: {product_id, product_name, has_embedding: true}
    WHY:  Quick check before FAISS search

Layer 4: Chat History
    KEY:  chat:{tenant_id}:{session_id}
    TTL:  24 hours
    DATA: List of message objects (last 20 messages)
    WHY:  RAG context window management

Layer 5: Rate Limiting
    KEY:  rate_limit:{tenant_id}:{endpoint}:{minute}
    TTL:  2 minutes (sliding window)
    DATA: Request count (INCR)

Layer 6: Queue Jobs
    KEY:  laravel_database_queues (Redis queue)
    DATA: Serialized Job objects
    QUEUES: embeddings (priority 1), emails (priority 2), default (priority 3)
```

### 6.2 Cache Invalidation Strategy

```
Product updated:
    1. DELETE api:{tenant_id}:products:*     (product list responses)
    2. DELETE api:{tenant_id}:analytics:*    (product stats)
    3. Dispatch GenerateEmbeddingsJob        (async vector update)

Order created:
    1. DELETE api:{tenant_id}:orders:*
    2. DELETE api:{tenant_id}:analytics:*
    3. UPDATE inventory.reserved_quantity (immediate)

Subscription changed:
    1. DELETE tenant:{slug}                  (tenant context cache)
    2. DELETE api:{tenant_id}:*             (all cached responses)
```

---

## 7. Authentication & Authorization

### 7.1 JWT Authentication Flow

```
Login Request
    │
    ▼
AuthController::login()
    │
    ├── Validate credentials
    ├── auth()->attempt(['email', 'password'])
    ├── JWTAuth::fromUser($user)
    │   JWT Payload:
    │   {
    │     "sub": 1,           ← user_id
    │     "tenant_id": 3,     ← custom claim
    │     "role": "owner",    ← custom claim
    │     "iat": 1706789400,
    │     "exp": 1706793000   ← 1 hour
    │   }
    └── Return {access_token, token_type, expires_in}

Subsequent Requests:
    Authorization: Bearer eyJ0eXAiOiJKV1Qi...
        │
        ▼
    JWTMiddleware::handle()
        ├── JWTAuth::parseToken()->authenticate()
        ├── Set auth()->user() = resolved User model
        └── Proceed to next middleware

Token Refresh (before expiry):
    POST /api/v1/auth/refresh
        └── JWTAuth::refresh() → New token (old token blacklisted)
```

### 7.2 Authorization Layers

```
Layer 1: JWT Authentication (is the user logged in?)
Layer 2: TenantMiddleware (does this user belong to this tenant?)
Layer 3: Role Check (is user admin/owner/staff?)
Layer 4: Permission Check (does user have specific permission?)
Layer 5: Policy Check (does user own this specific resource?)

Example: DELETE /api/v1/products/42
    1. ✅ JWT valid → user_id=5
    2. ✅ Tenant resolved → tenant_id=3
    3. ✅ Role = "owner" → has delete permission
    4. ✅ ProductPolicy::delete() → product.tenant_id === 3 ✅
    → Request succeeds

Example: Staff user tries to delete product
    1. ✅ JWT valid
    2. ✅ Tenant resolved
    3. ❌ Role = "staff" → no delete permission
    → 403 Forbidden
```

---

## 8. Queue & Job Processing

### 8.1 Job Architecture

```
Queue Workers:
    ┌─────────────────────────┐
    │  queue_worker container  │
    │  php artisan queue:work  │
    │  --queue=embeddings,     │
    │          emails,default  │
    └──────────┬──────────────┘
               │ BRPOP from Redis
               ▼
    ┌──────────────────────────────┐
    │         JOB REGISTRY         │
    │                              │
    │  GenerateEmbeddingsJob       │ ← queue: embeddings (high priority)
    │  GenerateReportJob           │ ← queue: default
    │  SendLowStockAlertJob        │ ← queue: emails
    │  ProcessPaymentWebhookJob    │ ← queue: default
    └──────────────────────────────┘

Scheduler (scheduler container):
    php artisan schedule:run (every minute)
    │
    ├── Every hour:  GenerateReport for all active tenants
    ├── Every day:   CheckInventoryLevels → dispatch SendLowStockAlertJob
    ├── Every week:  CleanupOldActivityLogs
    └── Every month: ProcessSubscriptionRenewals
```

### 8.2 Event-Driven Architecture

```
Events → Listeners:
    ProductCreated  → GenerateEmbeddingsListener
                   → LogActivityListener
    
    OrderPlaced     → UpdateInventoryListener (decrement stock)
                   → SendOrderConfirmationListener
                   → LogActivityListener
    
    OrderDelivered  → UpdateInventoryListener (confirm reservation release)
                   → SendDeliveryNotificationListener
    
    LowStockDetected → SendLowStockAlertListener (email + Slack)
    
    SubscriptionExpired → NotifyTenantListener
                        → DowngradeFeatureAccessListener
```

---

## 9. API Design Principles

### 9.1 Versioning

All APIs are versioned: `/api/v1/`

Future versions: `/api/v2/` — backward compatible changes within v1, breaking changes in v2.

### 9.2 Response Format

All responses follow the JSON:API-inspired envelope:

```json
{
    "success": true|false,
    "message": "Human-readable message (for success/error)",
    "data": { ... } | [ ... ],
    "errors": { "field": ["message"] },
    "meta": {
        "pagination": { ... },
        "version": "1.0"
    }
}
```

### 9.3 Pagination

All list endpoints support cursor/offset pagination:

```
GET /api/v1/products?page=2&per_page=15

Response meta:
{
    "current_page": 2,
    "per_page": 15,
    "total": 45,
    "last_page": 3,
    "from": 16,
    "to": 30
}
```

---

## 10. Security Architecture

### 10.1 Defense in Depth

```
Layer 1: Network (Nginx)
    ├── Rate limiting (5 zones)
    ├── DDoS mitigation
    ├── SSL/TLS termination
    └── IP allowlist for admin routes (optional)

Layer 2: Application (Laravel Middleware)
    ├── CSRF protection (API-exempt, uses JWT)
    ├── Input validation (FormRequests)
    ├── XSS prevention (htmlspecialchars in resources)
    └── SQL injection prevention (Eloquent parameterized queries)

Layer 3: Authentication
    ├── JWT with short expiry (1 hour)
    ├── Refresh token rotation
    ├── Token blacklisting on logout
    └── bcrypt password hashing (cost: 10)

Layer 4: Authorization
    ├── Role-based access (Spatie)
    ├── Tenant isolation policies
    └── Resource ownership verification

Layer 5: Data
    ├── Encrypted at rest (AWS EBS/RDS encryption)
    ├── HTTPS in transit
    └── Sensitive fields masked in logs

Layer 6: CI/CD
    ├── Trivy vulnerability scanning
    ├── SARIF upload to GitHub Security
    └── No secrets in code (environment variables only)
```

---

## 11. Performance Optimizations

### 11.1 Database Optimizations

```sql
-- Composite indexes for tenant-scoped queries
CREATE INDEX idx_products_tenant_search
ON products (tenant_id, is_active, deleted_at);

-- Full-text search index
ALTER TABLE products ADD FULLTEXT INDEX idx_fts (name, description);

-- Covering index for order listing
CREATE INDEX idx_orders_tenant_status_date
ON orders (tenant_id, status, created_at DESC);
```

### 11.2 PHP Optimizations

```
OPcache Configuration:
    opcache.enable=1
    opcache.memory_consumption=256
    opcache.max_accelerated_files=20000
    opcache.validate_timestamps=0   ← Disabled in production

Laravel Optimizations:
    - Config cache: php artisan config:cache
    - Route cache: php artisan route:cache
    - View cache: php artisan view:cache
    - Autoloader optimization: composer dump-autoload -o
```

### 11.3 AI Service Optimizations

```
Model Loading:
    - sentence-transformers model pre-loaded at startup
    - Cached in memory for process lifetime
    - Pre-baked in Docker image (no download on container start)

FAISS Index:
    - IVFFlat index (approximate search, much faster than brute force)
    - nlist=100 (number of clusters)
    - nprobe=10 (clusters searched per query)
    - Persisted to disk, loaded into memory on startup
    - Batch embedding generation (64 items per batch)

Async Processing:
    - Embedding generation via Redis queue (non-blocking)
    - Forecast computation cached in Redis (TTL: 1 hour)
```

---

## 12. Data Flow Diagrams

### 12.1 Product Creation with AI

```
User: "Create product" → Submit form
         │
         ▼
POST /api/v1/products (Laravel)
         │
         ├── Validate (ProductCreateRequest)
         ├── ProductService::createProduct()
         │       ├── ProductRepository::create()  → MySQL INSERT
         │       ├── InventoryRepository::create() → MySQL INSERT (initial stock)
         │       ├── dispatch(GenerateEmbeddingsJob) → Redis queue
         │       └── fire(ProductCreated event) → ActivityLog
         │
         ▼
Response 201: Product created
         │
         ▼ (async, ~2 seconds later)
Queue Worker picks up GenerateEmbeddingsJob
         │
         ▼
POST http://ai-service:8001/api/v1/embeddings/generate
         │
         ▼
sentence-transformers → 384-dim vector
         │
         ▼
FAISS index updated + Redis metadata updated
         │
         ▼
Product now searchable via semantic search ✅
```

### 12.2 Order Lifecycle

```
Order Created → pending
    │
    ├── InventoryService: reserved_quantity += qty  (stock reserved)
    ├── Payment processed → OrderPaymentConfirmed event
    │
    ▼
pending → processing (manual or webhook)
    │
    ▼
processing → shipped (manual update with tracking number)
    │
    ├── SendTrackingEmailJob dispatched
    │
    ▼
shipped → delivered (manual or delivery API webhook)
    │
    ├── InventoryService: quantity -= qty (stock confirmed sold)
    ├── InventoryService: reserved_quantity -= qty
    ├── CheckLowStockJob: if qty <= threshold → SendLowStockAlertJob
    │
    ▼
Optional: delivered → refunded
    │
    ├── InventoryService: quantity += qty (stock restored)
    └── PaymentService: initiate refund
```
