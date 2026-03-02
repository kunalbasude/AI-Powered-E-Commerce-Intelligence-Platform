# 📅 45-Day Development Roadmap

Sprint-by-sprint breakdown of how the AI-Powered E-Commerce Intelligence Platform was built from concept to production-ready SaaS.

> **Purpose**: This roadmap demonstrates real-world project planning, feature prioritization, and iterative development — the same process used in product engineering at scale-ups and enterprise companies.

---

## Overview

| Phase | Days | Focus | Deliverable |
|-------|------|-------|-------------|
| **Phase 1** | 1–7 | Foundation & Infrastructure | Core Laravel + Docker setup |
| **Phase 2** | 8–14 | Authentication & Multi-Tenancy | JWT auth, tenant isolation |
| **Phase 3** | 15–21 | Core E-Commerce Features | Products, Orders, Inventory |
| **Phase 4** | 22–28 | AI Microservice | FastAPI, embeddings, LLM |
| **Phase 5** | 29–35 | Frontend Dashboard | Bootstrap UI, all 10 pages |
| **Phase 6** | 36–40 | DevOps & CI/CD | Docker, Nginx, GitHub Actions |
| **Phase 7** | 41–45 | Testing, Polish & Documentation | Test suite, docs, launch prep |

**Total**: 155+ files, 15,000+ lines of production code

---

## Phase 1: Foundation & Infrastructure (Days 1–7)

### Day 1 — Project Architecture Design

**Goal**: Define system architecture before writing a single line of code.

Tasks:
- [ ] Draw system architecture diagram
- [ ] Choose tech stack: Laravel 10, FastAPI, MySQL, Redis
- [ ] Define multi-tenancy strategy: row-level vs separate schemas
  - **Decision**: Row-level tenancy — simpler ops, good enough for 10,000 tenants
- [ ] Define microservice boundary: What goes in Laravel vs FastAPI?
  - **Decision**: Business logic in Laravel, ML inference in FastAPI
- [ ] Design database schema (13 tables with relationships)
- [ ] Choose auth strategy: JWT vs Sessions
  - **Decision**: JWT — stateless, works with microservices
- [ ] Create GitHub repository
- [ ] Write initial `README.md`

**Output**: Architecture decision document, ERD, tech stack decision log.

---

### Day 2 — Laravel Project Initialization

Tasks:
- [ ] `composer create-project laravel/laravel backend`
- [ ] Configure Laravel 10 with PHP 8.2 features (enums, fibers, readonly properties)
- [ ] Install core packages:
  ```bash
  composer require tymon/jwt-auth predis/predis
  composer require spatie/laravel-permission darkaonline/l5-swagger
  ```
- [ ] Create `.env.example` with all required variables
- [ ] Configure `config/database.php` for MySQL
- [ ] Configure Redis as cache + queue driver
- [ ] Set up `config/jwt.php` and run `php artisan jwt:secret`

---

### Day 3 — Database Schema Design & Migrations

Tasks:
- [ ] Create all 13 database migrations:
  - `tenants` — Core multi-tenancy table
  - `users` — With tenant_id FK
  - `categories` — Self-referential (parent_id)
  - `products` — Core product catalog
  - `inventories` — 1:1 with products
  - `inventory_snapshots` — Historical tracking
  - `orders` — With JSON address fields
  - `order_items` — Denormalized product snapshot
  - `subscriptions` — Plan management
  - `payments` — Transaction records
  - `search_logs` — Query analytics
  - `ai_generation_logs` — AI usage tracking
  - `activity_logs` — Audit trail
- [ ] Add composite indexes for tenant-scoped queries
- [ ] Add full-text indexes on product name/description
- [ ] Test migrations with `php artisan migrate:fresh`

**Key Decisions**:
- Use `soft deletes` on products and orders (historical integrity)
- JSON columns for `settings`, `attributes`, `billing_address` (flexibility)
- Denormalize product name/price into `order_items` (point-in-time accuracy)

---

### Day 4 — Eloquent Models & Relationships

Tasks:
- [ ] Create all 13 Eloquent models with:
  - Proper `$fillable` arrays
  - Relationship methods (hasMany, belongsTo, etc.)
  - Casting (`$casts`) for JSON fields, enums, timestamps
  - `SoftDeletes` trait where applicable
  - Scopes: `active()`, `inStock()`, `forTenant()`
- [ ] Create PHP 8.1 Enums: `UserRole`, `SubscriptionPlan`, `OrderStatus`
- [ ] Test relationships in tinker

---

### Day 5 — Repository Pattern Implementation

Tasks:
- [ ] Create `BaseRepository` with common CRUD:
  ```php
  abstract class BaseRepository {
      abstract protected function model(): string;
      public function all(array $filters = []);
      public function find(int $id);
      public function create(array $data);
      public function update(int $id, array $data);
      public function delete(int $id);
  }
  ```
- [ ] Create Repository contracts (interfaces):
  - `ProductRepositoryContract`
  - `OrderRepositoryContract`
  - `InventoryRepositoryContract`
  - `TenantRepositoryContract`
- [ ] Implement concrete repositories
- [ ] Register in `RepositoryServiceProvider`
- [ ] **Critical**: Add automatic `tenant_id` scope in `BaseRepository::all()`

---

### Day 6 — Helper Classes & Service Providers

Tasks:
- [ ] `ResponseHelper` — Standardized JSON responses:
  ```php
  ResponseHelper::success($data, 'Message', 200)
  ResponseHelper::error('Message', 422, $errors)
  ```
- [ ] `TenantContext` singleton — Store resolved tenant per request
- [ ] `RepositoryServiceProvider` — Bind interfaces to implementations
- [ ] Configure `RouteServiceProvider` with `/api` prefix
- [ ] Set up `AuthServiceProvider` with Gate policies

---

### Day 7 — FastAPI Project Initialization

Tasks:
- [ ] Create Python virtual environment
- [ ] Install dependencies:
  ```bash
  pip install fastapi uvicorn pydantic-settings
  pip install sentence-transformers faiss-cpu
  pip install openai anthropic langchain
  pip install prophet redis aioredis
  pip install python-jose[cryptography] slowapi
  ```
- [ ] Create project structure: `app/routers/`, `app/services/`, `app/utils/`
- [ ] Configure `app/config.py` with Pydantic Settings
- [ ] Create `app/models/schemas.py` with all Pydantic models
- [ ] Set up `main.py` with FastAPI app, middleware, and router registration
- [ ] Test with: `uvicorn main:app --reload --port 8001`

**Phase 1 Complete** ✅ — Foundation solid, ready to build features.

---

## Phase 2: Authentication & Multi-Tenancy (Days 8–14)

### Day 8 — JWT Authentication

Tasks:
- [ ] `AuthController` with:
  - `register()` — Create tenant + admin user atomically
  - `login()` — Return JWT with tenant_id custom claim
  - `refresh()` — Token refresh with blacklist
  - `logout()` — Invalidate token
  - `me()` — Current user with permissions
- [ ] `AuthService` business logic:
  - Password hashing with bcrypt
  - JWT claim injection (tenant_id, role)
  - Refresh token queue (prevent race conditions)
- [ ] Test all auth endpoints with Postman/curl

---

### Day 9 — Multi-Tenancy Middleware

Tasks:
- [ ] `TenantMiddleware` — Resolve tenant from JWT claim:
  ```php
  class TenantMiddleware {
      public function handle($request, Closure $next) {
          $tenantId = auth()->user()->tenant_id;
          TenantContext::set($tenantId);
          return $next($request);
      }
  }
  ```
- [ ] Update `BaseRepository` to auto-apply `tenant_id` WHERE clause
- [ ] Write tests to verify cross-tenant data isolation:
  - User from tenant 1 cannot see tenant 2's products ✅
- [ ] Add `X-Tenant-ID` header support for service-to-service calls
- [ ] Register middleware in `app/Http/Kernel.php`

---

### Day 10 — RBAC with Spatie Permissions

Tasks:
- [ ] Create roles: `admin`, `owner`, `staff`
- [ ] Define permissions for each role:
  - **admin**: everything
  - **owner**: manage store, view all, manage subscriptions
  - **staff**: view products, manage orders, view inventory
- [ ] `RoleMiddleware` — Validate role on protected routes
- [ ] `SubscriptionMiddleware` — Feature gate by plan:
  ```php
  if ($tenant->plan === 'free' && $feature === 'semantic_search') {
      return ResponseHelper::error('Upgrade to Starter plan', 403);
  }
  ```
- [ ] Seed roles and permissions in `DatabaseSeeder`

---

### Day 11 — Tenant Service & Controller

Tasks:
- [ ] `TenantService`:
  - `createTenant()` — Setup new tenant with default settings
  - `updateSettings()` — Update store configuration
  - `getStats()` — Overview metrics
  - `validateSubdomain()` — Unique slug check
- [ ] `TenantController`:
  - `GET /api/v1/tenant` — Get current tenant
  - `PUT /api/v1/tenant` — Update settings
  - `GET /api/v1/tenant/stats` — Overview metrics
- [ ] Add subdomain resolution in `TenantMiddleware`

---

### Day 12 — User Management

Tasks:
- [ ] `UserController`:
  - `GET /api/v1/users` — List tenant users (owner/admin only)
  - `POST /api/v1/users` — Invite user with role
  - `PUT /api/v1/users/{id}` — Update role/status
  - `DELETE /api/v1/users/{id}` — Remove from tenant
- [ ] Email invitation flow (queue job)
- [ ] User profile update (name, password change)
- [ ] `UserResource` with permission masking

---

### Day 13 — Rate Limiting

Tasks:
- [ ] Nginx rate limit zones:
  ```nginx
  limit_req_zone $binary_remote_addr zone=api_limit:10m rate=60r/m;
  limit_req_zone $binary_remote_addr zone=login_limit:10m rate=5r/m;
  limit_req_zone $binary_remote_addr zone=ai_limit:10m rate=10r/m;
  ```
- [ ] Laravel `RateLimitMiddleware` using Redis sliding window:
  ```php
  $key = "rate_limit:{$tenantId}:{$endpoint}:{$minute}";
  $count = Redis::incr($key);
  Redis::expire($key, 120);
  if ($count > $limit) abort(429);
  ```
- [ ] Return rate limit headers: `X-RateLimit-Remaining`, `X-RateLimit-Reset`
- [ ] Separate limits by subscription tier (Pro gets 120/min vs Free's 30/min)

---

### Day 14 — Form Requests & API Resources

Tasks:
- [ ] `ProductCreateRequest`, `ProductUpdateRequest` with validation rules
- [ ] `OrderCreateRequest` with cart validation
- [ ] `InventoryUpdateRequest`
- [ ] API Resources: `ProductResource`, `OrderResource`, `UserResource`, etc.
- [ ] `PaginatedResource` wrapper for paginated collections
- [ ] Write PHPUnit tests for all middleware

**Phase 2 Complete** ✅ — Auth + Multi-tenancy battle-tested.

---

## Phase 3: Core E-Commerce Features (Days 15–21)

### Day 15 — Product Service & Controller

Tasks:
- [ ] `ProductService`:
  - `listProducts()` — Filtered, paginated, sorted
  - `createProduct()` — With inventory initialization
  - `updateProduct()` — With embedding queue dispatch
  - `deleteProduct()` — Soft delete, check active orders
  - `getProductStats()` — Revenue, orders per product
- [ ] `ProductController` — Full CRUD + stats
- [ ] `ProductPolicy` — Owner/admin can delete, staff can only edit
- [ ] Dispatch `GenerateEmbeddingsJob` on create/update

---

### Day 16 — Category System

Tasks:
- [ ] Hierarchical categories (parent_id self-reference)
- [ ] `CategoryController` with tree structure response
- [ ] Category-scoped product filtering
- [ ] Move products between categories
- [ ] Category stats (product count, revenue)

---

### Day 17 — Order Service

Tasks:
- [ ] `OrderService`:
  - `placeOrder()` — Atomic: validate stock → create order → reserve inventory
  - `updateStatus()` — With state machine validation
  - `cancelOrder()` — Release reserved inventory
  - `processRefund()` — Via payment gateway
- [ ] Order number generation: `ORD-{YEAR}-{SEQUENTIAL}`
- [ ] Fire `OrderPlaced`, `OrderStatusChanged` events
- [ ] `OrderController` with status update endpoint

---

### Day 18 — Inventory Service

Tasks:
- [ ] `InventoryService`:
  - `adjustStock()` — With audit log (reason, reference PO#)
  - `reserveStock()` — For pending orders
  - `releaseReservation()` — On cancel/refund
  - `checkLowStock()` — Run via scheduler
  - `takeSnapshot()` — Daily inventory snapshot
- [ ] `SendLowStockAlertJob` — Email + Slack notification
- [ ] `InventoryController` with adjustment endpoint
- [ ] `InventorySnapshot` for historical tracking

---

### Day 19 — Analytics Service

Tasks:
- [ ] `AnalyticsService`:
  - `getRevenueSummary(period)` — Current vs previous period with % change
  - `getRevenueChart(period, groupBy)` — Time-series data for Chart.js
  - `getTopProducts(metric, limit)` — Revenue/quantity/orders ranking
  - `getCategoryBreakdown()` — Pie chart data
  - `getOrderFunnel()` — Status conversion rates
  - `getInventoryHealth()` — Low stock score
- [ ] `AnalyticsController` — All chart data endpoints
- [ ] Cache analytics with Redis (5-minute TTL)

---

### Day 20 — Search Service (Keyword)

Tasks:
- [ ] `SearchService` with MySQL full-text search:
  ```php
  Product::whereRaw("MATCH(name, description) AGAINST(? IN BOOLEAN MODE)", [$query])
         ->where('tenant_id', $tenantId)
         ->orderByRaw("MATCH(name, description) AGAINST(?)", [$query])
  ```
- [ ] Log all searches to `search_logs` table
- [ ] Search analytics: popular queries, zero-result queries
- [ ] `SearchController` with suggestions endpoint

---

### Day 21 — Subscription & Payment Integration

Tasks:
- [ ] `SubscriptionService`:
  - `createSubscription()` — After payment
  - `upgradeDowngrade()` — Prorate amount
  - `cancelSubscription()` — End of period
  - `checkExpiry()` — Via scheduler
- [ ] Razorpay/Stripe webhook handler
- [ ] `ProcessPaymentWebhookJob` for async processing
- [ ] Subscription expiry notification email
- [ ] Feature access gating via `SubscriptionMiddleware`

**Phase 3 Complete** ✅ — Full e-commerce backend operational.

---

## Phase 4: AI Microservice (Days 22–28)

### Day 22 — LLM Service & Description Generation

Tasks:
- [ ] `LLMService` with OpenAI + Anthropic client:
  - `generate_description(product_data)` — GPT-4 with structured prompt
  - `generate_with_fallback()` — Claude fallback if OpenAI fails
  - Token usage logging
  - Async streaming support
- [ ] Description prompt engineering:
  ```
  You are an expert e-commerce copywriter. Generate a compelling product
  description for: {product_name}. Category: {category}.
  Include: benefits, features, target audience. SEO-optimized.
  Length: {length}. Tone: {tone}.
  ```
- [ ] `/ai/generate-description` router endpoint
- [ ] Rate limiting per tenant (subscription tier)
- [ ] Log generation to `ai_generation_logs`

---

### Day 23 — Embedding Service & Vector Store

Tasks:
- [ ] `EmbeddingService`:
  - Load `all-MiniLM-L6-v2` model at startup
  - `generate_single(text)` → 384-dim vector
  - `generate_batch(texts)` → batched for efficiency
  - `embed_product(product)` → concat name + description + attributes
- [ ] `VectorStore` (FAISS wrapper):
  - `add_product(tenant_id, product_id, vector)` — Add to index
  - `search(tenant_id, query_vector, top_k, filters)` — Search
  - `save_index()` — Persist to disk
  - `load_index()` — Load on startup
  - Per-tenant index partitioning
- [ ] `/embeddings/generate` endpoint

---

### Day 24 — Semantic Search Router

Tasks:
- [ ] `/ai/semantic-search` endpoint:
  - Accept natural language query
  - Apply metadata filters (price, category, stock)
  - Return products ranked by cosine similarity
  - Include similarity score (0-1) in response
- [ ] FAISS IVFFlat index configuration:
  - `nlist=100` clusters
  - `nprobe=10` (balance speed vs recall)
- [ ] Two-stage retrieval: FAISS candidates → metadata filter → top-k
- [ ] Batch embedding generation for existing products

---

### Day 25 — RAG Service

Tasks:
- [ ] `RAGService`:
  - `retrieve_context(query, tenant_id)` — Multi-source retrieval:
    - Relevant products (semantic search top-5)
    - Recent analytics summary
    - Inventory status
  - `build_prompt(query, context, history)` — Structured prompt
  - `generate_grounded_response(prompt)` — LLM with context
- [ ] Source attribution in responses (cite what data was used)
- [ ] Context window management (stay within token limit)
- [ ] Hallucination reduction via grounding

---

### Day 26 — Chatbot Service

Tasks:
- [ ] `ChatbotService`:
  - `chat(message, session_id, tenant_id)` — Main entry point
  - `get_history(session_id)` — Load from Redis
  - `save_message(session_id, role, content)` — Persist to Redis
  - `clear_history(session_id)` — Delete from Redis
  - Sliding context window (last 10 exchanges)
- [ ] `/ai/chat` endpoint with streaming support
- [ ] `/ai/chat/history` — Get conversation history
- [ ] Session ID generation and management
- [ ] Chat analytics (queries per tenant, popular topics)

---

### Day 27 — Demand Forecasting

Tasks:
- [ ] `PredictionService` with Facebook Prophet:
  - Fetch 180 days of historical order data per product
  - Fit Prophet model with weekly/yearly seasonality
  - Generate 30/60/90-day forecasts with confidence intervals
  - Calculate "days until stockout" based on current stock + predicted demand
- [ ] `/ai/demand-forecast` endpoint
- [ ] Caching forecasts in Redis (TTL: 1 hour per product)
- [ ] Batch forecast generation for all low-stock items (scheduled job)
- [ ] Restocking recommendation text via LLM

---

### Day 28 — AI Service Utils & Tests

Tasks:
- [ ] `utils/auth.py` — JWT service token validation (python-jose)
- [ ] `utils/rate_limiter.py` — Redis sliding window per tenant:
  ```python
  async def check_rate_limit(tenant_id, endpoint, limit):
      key = f"rate:{tenant_id}:{endpoint}:{int(time()//60)}"
      count = await redis.incr(key)
      await redis.expire(key, 120)
      if count > limit:
          raise HTTPException(429, "Rate limit exceeded")
  ```
- [ ] `utils/logger.py` — JSON structured logging with request IDs
- [ ] `tests/test_services.py` — pytest test suite:
  - Mock OpenAI API (no real API calls in tests)
  - Mock FAISS index
  - Mock Redis
  - 15+ test cases covering all services

**Phase 4 Complete** ✅ — Full AI pipeline operational.

---

## Phase 5: Frontend Dashboard (Days 29–35)

### Day 29 — Design System & API Client

Tasks:
- [ ] `assets/css/dashboard.css` (650+ lines):
  - CSS custom properties (`--primary: #4F46E5`)
  - Dark mode via `[data-theme="dark"]` selector
  - Sidebar, navbar, card, table, badge, button components
  - Responsive breakpoints (mobile-first)
  - Animations (fade-in, counter animation)
- [ ] `assets/js/api.js` — `ApiService` class:
  - `constructor` — baseURL, aiBaseURL, JWT token management
  - `request()` — fetch wrapper with 401 auto-refresh
  - Typed methods for all 25+ API endpoints
  - `ApiError` class with status code
  - Auto-redirect to login on 401 (after refresh fails)

---

### Day 30 — Chart Library & Dashboard App

Tasks:
- [ ] `assets/js/charts.js` — 7 Chart.js builders:
  - Revenue line chart with gradient fill
  - Orders trend area chart
  - Category doughnut chart
  - Inventory bar chart
  - Sales forecast with confidence interval fill
  - Customer growth line chart
  - Revenue by category horizontal bar
- [ ] `assets/js/dashboard.js` — `DashboardApp` class:
  - Auto-init based on `data-page` attribute
  - Sidebar + topbar + dark mode binding
  - Toast notifications system
  - Animated counter utility
  - Pagination helper
  - Status badge helper

---

### Day 31 — Auth Pages & Sidebar/Navbar Components

Tasks:
- [ ] `pages/login.html` — Auth guard, demo credentials, social login placeholder
- [ ] `pages/register.html` — Plan picker, password strength indicator
- [ ] `components/sidebar.html` — Nav sections, active state, low stock badge
- [ ] `components/navbar.html` — Breadcrumb, global search, notifications
- [ ] `components/chat-widget.html` — Floating chat FAB + widget

---

### Day 32 — Dashboard & Products Pages

Tasks:
- [ ] `pages/dashboard.html`:
  - 4 KPI cards with animated counters
  - Revenue + category + order trend + inventory charts
  - Low stock alerts list
  - Recent orders table
  - AI quick actions banner
- [ ] `pages/products.html`:
  - Filter bar (search, category, status)
  - Products table with image thumbnails
  - Add/Edit modal with AI description button
  - Real-time stock status badges

---

### Day 33 — Orders & Inventory Pages

Tasks:
- [ ] `pages/orders.html`:
  - Quick filter tabs by status (7 statuses)
  - Date range picker
  - Orders table with customer info
  - Order detail modal with timeline + status updater
- [ ] `pages/inventory.html`:
  - Stats cards (total/low stock/out of stock)
  - Inventory table with visual stock bars
  - AI demand prediction modal with forecast chart
  - Quick restock button

---

### Day 34 — Analytics, Search & AI Chat Pages

Tasks:
- [ ] `pages/analytics.html`:
  - Period switcher (week/month/quarter/year)
  - 4 chart grid with responsive layout
  - KPI comparison cards with trend arrows
- [ ] `pages/search.html`:
  - AI search hero section
  - Suggested query pills
  - Search results grid with similarity scores
  - Search history
- [ ] `pages/ai-chat.html`:
  - Two-panel layout (history + chat)
  - Welcome state with 6 suggested queries
  - Typing indicator animation
  - Message rendering with markdown support

---

### Day 35 — Settings Page & Final Polish

Tasks:
- [ ] `pages/settings.html`:
  - Tabbed interface (Store/Subscription/Team/Integrations/Notifications/Danger)
  - Subscription plan upgrade cards
  - Team invite modal
  - Danger zone with delete confirmation
- [ ] Mobile responsiveness across all pages
- [ ] Loading states for all API calls
- [ ] Empty states for all list views
- [ ] Error handling and user feedback

**Phase 5 Complete** ✅ — All 10 pages + 3 components live.

---

## Phase 6: DevOps & CI/CD (Days 36–40)

### Day 36 — Docker Configuration

Tasks:
- [ ] `backend/Dockerfile` — Multi-stage PHP 8.2-fpm-alpine:
  ```dockerfile
  # Stage 1: Vendor dependencies
  FROM composer:2.6 AS vendor
  COPY backend/composer.json .
  RUN composer install --no-dev --optimize-autoloader

  # Stage 2: Production
  FROM php:8.2-fpm-alpine AS production
  # Install: pdo_mysql, redis, opcache, zip, intl extensions
  COPY --from=vendor /app/vendor ./vendor
  # Non-root user: www-data
  ```
- [ ] `ai-service/Dockerfile` — Multi-stage Python 3.11-slim:
  - Builder: install dependencies
  - Production: non-root user `aiservice`, pre-baked models
  - Development: with dev dependencies

---

### Day 37 — Docker Compose

Tasks:
- [ ] `docker-compose.yml` — 6-service orchestration:
  - `mysql:8.0` with healthcheck
  - `redis:7-alpine` with healthcheck
  - `backend` (PHP-FPM on port 9000)
  - `queue_worker` (same image, different command)
  - `scheduler` (same image, runs `schedule:run` loop)
  - `ai-service` (Python, port 8001)
  - `nginx:1.25-alpine` (ports 80:80, 443:443)
- [ ] Named volumes for data persistence
- [ ] `aicommerce_net` bridge network
- [ ] Health checks with retries and timeouts
- [ ] Development override file: `docker-compose.override.yml`

---

### Day 38 — Nginx Configuration

Tasks:
- [ ] `docker/nginx/nginx.conf`:
  - 5 rate limit zones (api, login, ai, search, global)
  - Upstream pools for backend and AI service
  - SSL termination ready (commented out for HTTP default)
  - CORS headers for frontend
  - Gzip compression (level 6)
  - Security headers (HSTS, X-Frame-Options, X-XSS, CSP)
  - Static asset caching (1 year)
  - PHP-FPM fastcgi config
  - AI service proxy with timeout config

---

### Day 39 — GitHub Actions CI/CD Pipeline

Tasks:
- [ ] `.github/workflows/deploy.yml` — 6-job pipeline:
  - `backend-test` — PHPUnit with coverage, fail on <80%
  - `ai-service-test` — pytest with coverage, fail on <80%
  - `frontend-lint` — HTML presence + JS syntax check
  - `docker-build` — Multi-arch build + push to GHCR
  - `deploy` — SSH to EC2, zero-downtime deploy
  - `security-scan` — Trivy → GitHub Security SARIF
- [ ] Fail fast: tests must pass before deploy
- [ ] Cache Docker layers in GitHub Actions cache
- [ ] Slack notification on deploy success/failure

---

### Day 40 — Environment & Secrets Management

Tasks:
- [ ] `.env.example` — Comprehensive template with all 40+ variables
- [ ] `docker/mysql/init.sql` — DB creation + user grants
- [ ] `docker/php/php.ini` — Production PHP config
- [ ] `docker/php/opcache.ini` — OPcache production settings
- [ ] Document all required GitHub Actions secrets
- [ ] Test full Docker Compose stack locally
- [ ] Verify CI/CD pipeline runs successfully

**Phase 6 Complete** ✅ — Production-ready infrastructure.

---

## Phase 7: Testing, Polish & Documentation (Days 41–45)

### Day 41 — Backend Unit Tests

Tasks:
- [ ] `tests/Unit/Services/` — Test each service in isolation:
  - `ProductServiceTest` — CRUD operations, tenant isolation
  - `OrderServiceTest` — Status transitions, inventory reserve/release
  - `InventoryServiceTest` — Stock adjustments, low stock detection
  - `AnalyticsServiceTest` — Revenue calculations, date filtering
  - `AuthServiceTest` — Login, JWT generation, permission checks
- [ ] Mock repositories for unit tests
- [ ] Aim for >80% code coverage

---

### Day 42 — Backend Feature Tests

Tasks:
- [ ] `tests/Feature/Api/` — HTTP integration tests:
  - `AuthTest` — Register, login, refresh, logout
  - `ProductTest` — CRUD + authorization + tenant isolation
  - `OrderTest` — Full order lifecycle
  - `InventoryTest` — Stock adjustments + low stock alerts
  - `TenantIsolationTest` — **Critical**: verify cross-tenant data leakage is impossible
- [ ] Use `RefreshDatabase` trait
- [ ] Factory-based test data generation

---

### Day 43 — AI Service Tests & Integration Tests

Tasks:
- [ ] `tests/test_services.py` — pytest with mocking:
  - `test_llm_service_generate_description`
  - `test_embedding_service_single_and_batch`
  - `test_vector_store_add_and_search`
  - `test_chatbot_service_conversation`
  - `test_prediction_service_forecast`
  - `test_rag_service_context_retrieval`
- [ ] Mock all external APIs (OpenAI, Anthropic)
- [ ] Mock FAISS (avoid disk I/O in tests)
- [ ] Integration test: Laravel → AI service → response flow

---

### Day 44 — Documentation

Tasks:
- [ ] `README.md` — Project overview with ASCII architecture diagram
- [ ] `docs/API.md` — All endpoints with request/response examples
- [ ] `docs/DEPLOYMENT.md` — Step-by-step AWS EC2 production deployment
- [ ] `docs/ARCHITECTURE.md` — System design, data flows, design decisions
- [ ] `docs/45-DAY-ROADMAP.md` — This file! Sprint-by-sprint breakdown
- [ ] Code comments and PHPDoc/docstrings throughout codebase
- [ ] Postman collection (exported JSON with all API calls)

---

### Day 45 — Final Review & Launch Prep

Tasks:
- [ ] Security audit:
  - Review all authorization checks
  - Verify tenant isolation in all endpoints
  - Check for N+1 query problems
  - Review rate limiting coverage
- [ ] Performance audit:
  - Add `EXPLAIN` to slow queries
  - Verify all necessary indexes exist
  - Check Redis cache hit rates
- [ ] Final `docker compose up` — Full smoke test
- [ ] Push final commit to GitHub
- [ ] Tag release: `git tag v1.0.0 && git push origin v1.0.0`
- [ ] Write LinkedIn post about what was built 🎉

**Phase 7 Complete** ✅ — Platform is production-ready!

---

## Summary Metrics

| Metric | Value |
|--------|-------|
| Total files created | 155+ |
| Lines of code | 15,000+ |
| Database tables | 13 |
| API endpoints | 40+ |
| AI capabilities | 5 (descriptions, search, forecast, RAG, embeddings) |
| Frontend pages | 10 pages + 3 components |
| Test coverage target | >80% |
| Docker services | 6 |
| CI/CD jobs | 6 |
| GitHub commits | 3 (initial → DevOps → docs) |

---

## Key Technical Decisions Log

| Decision | Option Chosen | Rejected | Reason |
|----------|--------------|----------|--------|
| Multi-tenancy | Row-level isolation | Separate databases | Ops simplicity, cost |
| Auth | JWT (stateless) | Sessions | Microservice compatibility |
| Vector DB | FAISS | Pinecone, Weaviate | Cost (free, self-hosted) |
| LLM | OpenAI + Claude fallback | Hugging Face local | Quality vs ops complexity |
| Forecasting | Prophet | LSTM/ARIMA | Interpretability, ease of use |
| Frontend | Vanilla Bootstrap | React/Next.js | Simplicity, no build step |
| Queue | Redis | Database queues | Performance, reliability |
| Tenancy scope | Repository layer | Global scope | Testability, clarity |

---

## What I Learned

1. **Design before code** — The architecture diagram and ERD on Day 1 saved hours of refactoring later.

2. **Repository pattern pays off** — The automatic `tenant_id` scoping in `BaseRepository` prevented dozens of potential data leakage bugs automatically.

3. **Microservice boundary** — Keeping ML inference in Python (FastAPI) and business logic in PHP (Laravel) was the right call. They're better at their respective jobs.

4. **Queue everything** — Any operation that takes >500ms (embeddings, emails, reports) should be async. The queue worker pattern scales independently.

5. **Redis is versatile** — Used for cache, queues, rate limiting, sessions, chat history, and rate limiting all in one instance. Redis does a lot.

6. **Test the security layer hardest** — The `TenantIsolationTest` suite (verifying cross-tenant data can never leak) was the most important test to get right.

7. **Docker Compose for dev ≠ production** — The multi-stage Dockerfiles, non-root users, and production OPcache config are critical differences.
