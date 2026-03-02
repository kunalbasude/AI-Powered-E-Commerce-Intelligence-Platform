<div align="center">

# 🛒 AI-Powered E-Commerce Intelligence Platform

### Enterprise-Grade Multi-Tenant SaaS with AI-Driven Analytics, Semantic Search & Intelligent Automation

[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-10-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Python](https://img.shields.io/badge/Python-3.11-3776AB?style=for-the-badge&logo=python&logoColor=white)](https://python.org)
[![FastAPI](https://img.shields.io/badge/FastAPI-0.104-009688?style=for-the-badge&logo=fastapi&logoColor=white)](https://fastapi.tiangolo.com)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://docker.com)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Redis](https://img.shields.io/badge/Redis-7.0-DC382D?style=for-the-badge&logo=redis&logoColor=white)](https://redis.io)
[![GitHub Actions](https://img.shields.io/badge/CI%2FCD-GitHub_Actions-2088FF?style=for-the-badge&logo=githubactions&logoColor=white)](https://github.com/features/actions)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

**A production-ready, scalable SaaS platform that empowers e-commerce businesses with AI-powered product descriptions, semantic search, demand forecasting, and an intelligent RAG-based chatbot — all within a secure multi-tenant architecture.**

[Features](#-features) • [Architecture](#-architecture) • [Quick Start](#-quick-start) • [API Docs](#-api-documentation) • [Deployment](#-deployment) • [Roadmap](#-roadmap)

</div>

---

## 📋 Table of Contents

- [Overview](#-overview)
- [Features](#-features)
- [Architecture](#-architecture)
- [Tech Stack](#-tech-stack)
- [Quick Start](#-quick-start)
- [Local Development](#-local-development)
- [Environment Variables](#-environment-variables)
- [API Documentation](#-api-documentation)
- [Deployment](#-deployment)
- [Project Structure](#-project-structure)
- [Contributing](#-contributing)
- [Roadmap](#-roadmap)

---

## 🎯 Overview

The **AI-Powered E-Commerce Intelligence Platform** is a complete SaaS solution built for modern e-commerce businesses. It combines a robust Laravel backend API with a Python FastAPI AI microservice, delivering:

- **Multi-tenant isolation** — each merchant's data is completely isolated via row-level tenancy
- **AI-generated product content** — automated descriptions using GPT-4/Claude
- **Semantic product search** — vector embeddings via sentence-transformers + FAISS
- **Demand forecasting** — time-series prediction with Facebook Prophet
- **RAG-powered chatbot** — context-aware business intelligence assistant
- **Real-time analytics** — revenue, inventory, and order insights with visualizations
- **Subscription management** — Free/Starter/Pro/Enterprise tiers with feature gating
- **Role-Based Access Control** — Admin, Store Owner, Staff roles with granular policies

---

## ✨ Features

### 🏢 Multi-Tenancy
- Row-level tenant isolation with `tenant_id` on every table
- Subdomain-based tenant routing (shop1.aicommerce.com)
- Per-tenant configuration and subscription management
- Cross-tenant data isolation enforced at middleware level

### 🤖 AI & Machine Learning
| Feature | Technology | Description |
|---------|-----------|-------------|
| **Product Descriptions** | GPT-4 / Claude | Auto-generate SEO-optimized product content |
| **Semantic Search** | sentence-transformers + FAISS | Find products by meaning, not just keywords |
| **Demand Forecasting** | Facebook Prophet | Predict future inventory needs with confidence intervals |
| **RAG Chatbot** | LangChain + OpenAI | Business intelligence Q&A with your own data |
| **Embedding Pipeline** | all-MiniLM-L6-v2 | 384-dim vectors for all products, indexed in FAISS |

### 🔐 Security
- JWT authentication with refresh token rotation
- Spatie Role & Permission management
- Tenant-scoped authorization policies
- Rate limiting per tenant/IP (Nginx + Laravel)
- Security headers (HSTS, CSP, X-Frame-Options)
- Trivy vulnerability scanning in CI/CD

### 📊 Analytics
- Revenue analytics with period comparison
- Order funnel tracking (pending → delivered)
- Inventory health scoring (low stock / out of stock alerts)
- Customer growth trends
- AI generation usage logs per tenant

### 🚀 Performance
- Redis caching (tenant context, product embeddings, API responses)
- OPcache for PHP bytecode
- FAISS in-memory vector index with persistence
- Queue workers for heavy jobs (embeddings, reports, emails)
- Nginx gzip compression + static asset caching

---

## 🏗️ Architecture

```
┌─────────────────────────────────────────────────────────────────────┐
│                          CLIENT LAYER                               │
│  Browser (Bootstrap 5 + Chart.js)  │  Mobile App  │  3rd Party API │
└────────────────────────┬────────────────────────────────────────────┘
                         │ HTTPS
┌────────────────────────▼────────────────────────────────────────────┐
│                       NGINX REVERSE PROXY                           │
│  Rate Limiting  │  SSL Termination  │  Gzip  │  Static Assets       │
│  /api/v1/* → Laravel  │  /ai/* → FastAPI  │  / → Frontend          │
└──────────┬──────────────────────────────────────┬───────────────────┘
           │                                      │
┌──────────▼──────────┐              ┌────────────▼───────────────────┐
│   LARAVEL 10 API    │              │     FASTAPI AI MICROSERVICE     │
│  PHP 8.2-FPM        │◄────HTTP────►│     Python 3.11                │
│                     │              │                                 │
│  ┌───────────────┐  │              │  ┌───────────────────────────┐ │
│  │  Controllers  │  │              │  │  /ai/generate-description │ │
│  │  Services     │  │              │  │  /ai/semantic-search      │ │
│  │  Repositories │  │              │  │  /ai/demand-forecast      │ │
│  │  Policies     │  │              │  │  /ai/chat                 │ │
│  │  Jobs/Events  │  │              │  │  /embeddings/generate     │ │
│  └───────────────┘  │              │  └───────────────────────────┘ │
│                     │              │                                 │
│  JWT │ RBAC │ Tenant│              │  sentence-transformers | FAISS  │
│  Queue Workers      │              │  OpenAI/Claude | Prophet        │
└──────┬──────────────┘              └────────────────┬───────────────┘
       │                                              │
┌──────▼──────────────────────────────────────────────▼───────────────┐
│                         DATA LAYER                                  │
│                                                                     │
│  ┌─────────────────┐    ┌─────────────────┐    ┌────────────────┐  │
│  │   MySQL 8.0     │    │   Redis 7.0     │    │  FAISS Index   │  │
│  │                 │    │                 │    │  (on disk)     │  │
│  │  • tenants      │    │  • Sessions     │    │                │  │
│  │  • users        │    │  • API Cache    │    │  product       │  │
│  │  • products     │    │  • Job Queue    │    │  embeddings    │  │
│  │  • orders       │    │  • Chat History │    │  384-dim       │  │
│  │  • inventory    │    │  • Rate Limits  │    │  vectors       │  │
│  │  • subscriptions│    │  • Tenant Ctx   │    │                │  │
│  └─────────────────┘    └─────────────────┘    └────────────────┘  │
└─────────────────────────────────────────────────────────────────────┘
```

### Multi-Tenancy Design

```
HTTP Request → TenantMiddleware → Resolve Tenant from subdomain/header
                                          ↓
                              Set TenantContext (singleton)
                                          ↓
                          All Eloquent queries auto-scope: WHERE tenant_id = ?
                                          ↓
                              Response isolated per tenant
```

### AI Pipeline Flow

```
Product Data → EmbeddingService (all-MiniLM-L6-v2)
                    ↓
              384-dim vector
                    ↓
              FAISS Index (persisted to disk)
                    ↓
         User Query → query embedding → cosine similarity search
                    ↓
              Top-K relevant products
                    ↓
         RAG: products + conversation history → LLM prompt
                    ↓
              Grounded, accurate response
```

---

## 🛠️ Tech Stack

| Layer | Technology | Version | Purpose |
|-------|-----------|---------|---------|
| **Backend API** | Laravel | 10.x | REST API, Business Logic, Queue |
| **Language (BE)** | PHP | 8.2 | Backend runtime |
| **AI Microservice** | FastAPI | 0.104 | ML model serving |
| **Language (AI)** | Python | 3.11 | AI/ML runtime |
| **Database** | MySQL | 8.0 | Primary relational store |
| **Cache/Queue** | Redis | 7.0 | Caching, job queues, pub/sub |
| **Embeddings** | sentence-transformers | 2.2 | Product vectorization |
| **Vector Search** | FAISS | 1.7 | Approximate nearest neighbor |
| **Forecasting** | Prophet | 1.1 | Time-series demand prediction |
| **LLM** | OpenAI GPT-4 | API | Text generation, RAG |
| **Auth** | JWT (tymon) | 2.1 | Stateless authentication |
| **RBAC** | Spatie Permissions | 6.x | Role-based access control |
| **Web Server** | Nginx | 1.25 | Reverse proxy, rate limiting |
| **Container** | Docker Compose | 3.8 | Service orchestration |
| **CI/CD** | GitHub Actions | - | Test, build, deploy pipeline |
| **Frontend** | Bootstrap + Chart.js | 5.3 / 4 | Responsive UI, visualizations |

---

## 🚀 Quick Start

### Prerequisites

- Docker 20+ & Docker Compose 2+
- Git

### 1. Clone & Configure

```bash
git clone https://github.com/kunalbasude/AI-Powered-E-Commerce-Intelligence-Platform.git
cd AI-Powered-E-Commerce-Intelligence-Platform

# Copy environment template
cp .env.example .env
```

### 2. Configure Required Variables

Edit `.env` and set at minimum:

```bash
# Required: OpenAI API key for AI features
OPENAI_API_KEY=sk-your-openai-key

# Required: App encryption key (auto-generated below)
APP_KEY=
```

### 3. Launch All Services

```bash
# Build and start all 6 services (first run ~5 minutes)
docker compose up -d --build

# Generate Laravel app key
docker compose exec backend php artisan key:generate

# Run database migrations
docker compose exec backend php artisan migrate

# Seed demo data (1 tenant, 3 users, 20 products, 50 orders)
docker compose exec backend php artisan db:seed
```

### 4. Access the Application

| Service | URL | Credentials |
|---------|-----|-------------|
| **Frontend Dashboard** | http://localhost | admin@demo.com / password |
| **Laravel API** | http://localhost/api/v1 | JWT Auth |
| **AI Service** | http://localhost/ai | Service token |
| **API Documentation** | http://localhost/api/documentation | - |

### Demo Accounts

| Role | Email | Password | Access |
|------|-------|----------|--------|
| **Admin** | admin@demo.com | password | Full platform access |
| **Store Owner** | owner@demo.com | password | Tenant management |
| **Staff** | staff@demo.com | password | Products, Orders |

---

## 💻 Local Development

### Backend (Laravel)

```bash
cd backend

# Install PHP dependencies
composer install

# Copy environment
cp .env.example .env
php artisan key:generate

# Database setup
php artisan migrate --seed

# Start development server
php artisan serve  # http://localhost:8000

# Start queue worker (separate terminal)
php artisan queue:work redis --queue=embeddings,default
```

### AI Service (FastAPI)

```bash
cd ai-service

# Create virtual environment
python -m venv venv
source venv/bin/activate  # Linux/Mac
# venv\Scripts\activate   # Windows

# Install dependencies (downloads ~500MB models)
pip install -r requirements.txt

# Start development server with hot reload
uvicorn main:app --reload --port 8001
# Docs: http://localhost:8001/docs
```

### Frontend

The frontend uses standalone HTML files — no build step required.

```bash
# Option 1: VS Code Live Server
# Open frontend/ in VS Code, install Live Server extension, click "Go Live"

# Option 2: Python HTTP server
cd frontend
python -m http.server 3000
# Open http://localhost:3000/pages/login.html
```

---

## 🔧 Environment Variables

See [`.env.example`](.env.example) for all variables. Key ones:

```bash
# Application
APP_ENV=production
APP_KEY=base64:...           # php artisan key:generate

# Database
DB_HOST=mysql
DB_DATABASE=aicommerce
DB_USERNAME=aicommerce_user
DB_PASSWORD=your_secure_password

# Redis
REDIS_HOST=redis
REDIS_PASSWORD=your_redis_password

# JWT
JWT_SECRET=your_jwt_secret   # php artisan jwt:secret

# AI Service
OPENAI_API_KEY=sk-...        # Required for AI features
ANTHROPIC_API_KEY=sk-ant-... # Optional: Claude fallback

# AI Service internal
AI_SERVICE_URL=http://ai-service:8001
AI_SERVICE_TOKEN=your_internal_token
```

---

## 📚 API Documentation

Full API reference: [`docs/API.md`](docs/API.md)

### Quick Reference

**Authentication**
```
POST   /api/v1/auth/login         Login with email/password
POST   /api/v1/auth/register      Register new tenant + admin user
POST   /api/v1/auth/refresh       Refresh JWT access token
POST   /api/v1/auth/logout        Invalidate token
GET    /api/v1/auth/me            Get current user profile
```

**Products**
```
GET    /api/v1/products           List products (paginated, filterable)
POST   /api/v1/products           Create product
GET    /api/v1/products/{id}      Get product detail
PUT    /api/v1/products/{id}      Update product
DELETE /api/v1/products/{id}      Soft delete product
```

**AI Endpoints**
```
POST   /api/v1/ai/generate-description   AI product description
POST   /api/v1/ai/semantic-search        Vector similarity search
POST   /api/v1/ai/demand-forecast        Demand prediction
POST   /api/v1/ai/chat                   RAG chatbot message
```

For complete documentation with request/response examples, see [`docs/API.md`](docs/API.md).

---

## 🚢 Deployment

Full deployment guide: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md)

### One-Command Deploy (Docker)

```bash
# Production deployment on any Docker host
docker compose -f docker-compose.yml up -d --build
```

### AWS EC2 Deployment

```bash
# On EC2 t3.medium (Ubuntu 22.04)
curl -fsSL https://get.docker.com | sh
git clone <repo> && cd <repo>
cp .env.example .env && nano .env  # Configure secrets
docker compose up -d --build
docker compose exec backend php artisan migrate --force --seed
```

### CI/CD Pipeline

Push to `main` triggers the full pipeline:
1. **Test** — PHPUnit (backend) + pytest (AI service) with coverage
2. **Build** — Docker images pushed to GitHub Container Registry
3. **Deploy** — Zero-downtime deploy to EC2 via SSH
4. **Security Scan** — Trivy vulnerability analysis → GitHub Security

---

## 📁 Project Structure

```
AI-Powered-E-Commerce-Intelligence-Platform/
│
├── 📁 backend/                    # Laravel 10 REST API
│   ├── app/
│   │   ├── Http/Controllers/      # 12 API controllers
│   │   ├── Services/              # 9 business logic services
│   │   ├── Repositories/          # Repository pattern (5 impls)
│   │   ├── Models/                # 13 Eloquent models
│   │   ├── Jobs/                  # 4 async queue jobs
│   │   ├── Policies/              # Tenant-scoped authorization
│   │   └── Notifications/         # Email/Slack notifications
│   ├── database/
│   │   ├── migrations/            # 13 versioned migrations
│   │   ├── seeders/               # Demo data seeder
│   │   └── factories/             # Test data factories
│   ├── routes/api.php             # All versioned API routes
│   └── Dockerfile                 # Multi-stage PHP build
│
├── 📁 ai-service/                 # Python FastAPI AI Service
│   ├── app/
│   │   ├── routers/               # 5 route handlers
│   │   ├── services/              # 6 ML services
│   │   ├── models/schemas.py      # Pydantic request/response models
│   │   └── utils/                 # Auth, rate limiter, logger
│   ├── tests/                     # pytest test suite
│   ├── main.py                    # FastAPI application entry
│   ├── requirements.txt           # Python dependencies
│   └── Dockerfile                 # Multi-stage Python build
│
├── 📁 frontend/                   # Bootstrap 5 SPA
│   ├── pages/                     # 10 HTML pages
│   ├── components/                # 3 reusable components
│   └── assets/
│       ├── css/dashboard.css      # 650+ line custom stylesheet
│       └── js/                    # api.js, dashboard.js, charts.js
│
├── 📁 docker/                     # Docker configuration
│   ├── nginx/nginx.conf           # Reverse proxy config
│   ├── mysql/init.sql             # Database initialization
│   └── php/php.ini                # PHP runtime config
│
├── 📁 .github/workflows/          # CI/CD pipeline
│   └── deploy.yml                 # 6-job GitHub Actions workflow
│
├── 📁 docs/                       # Documentation
│   ├── API.md                     # Complete API reference
│   ├── ARCHITECTURE.md            # System design docs
│   ├── DEPLOYMENT.md              # Production deployment guide
│   └── 45-DAY-ROADMAP.md         # Development roadmap
│
├── docker-compose.yml             # 6-service orchestration
└── .env.example                   # Environment template
```

---

## 🗓️ Roadmap

See the complete sprint-by-sprint development plan: [`docs/45-DAY-ROADMAP.md`](docs/45-DAY-ROADMAP.md)

**Upcoming Features:**
- [ ] WhatsApp/Telegram notification channels
- [ ] Product image recognition (vision AI)
- [ ] Automated A/B testing for product descriptions
- [ ] Multi-currency & i18n support
- [ ] Shopify / WooCommerce import connectors
- [ ] Advanced recommendation engine (collaborative filtering)
- [ ] Mobile app (React Native)
- [ ] Kubernetes deployment manifests

---

## 🤝 Contributing

Contributions are welcome! Please read the guidelines:

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/amazing-feature`
3. Follow the existing code style (PSR-12 for PHP, Black for Python)
4. Write tests for new features
5. Submit a Pull Request

---

## 📄 License

This project is licensed under the MIT License — see the [LICENSE](LICENSE) file for details.

---

<div align="center">

**Built with ❤️ for the modern e-commerce era**

*If this project helped you, please give it a ⭐ on GitHub!*

</div>
