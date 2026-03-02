# 🚀 Deployment Guide

Complete guide to deploy the AI-Powered E-Commerce Intelligence Platform to production.

---

## Table of Contents

1. [Prerequisites](#1-prerequisites)
2. [Infrastructure Setup (AWS EC2)](#2-infrastructure-setup-aws-ec2)
3. [Server Configuration](#3-server-configuration)
4. [Application Deployment](#4-application-deployment)
5. [SSL/TLS Configuration](#5-ssltls-configuration)
6. [DNS Setup](#6-dns-setup)
7. [GitHub Actions CI/CD](#7-github-actions-cicd)
8. [Monitoring & Maintenance](#8-monitoring--maintenance)
9. [Scaling Guide](#9-scaling-guide)
10. [Rollback Procedure](#10-rollback-procedure)
11. [Troubleshooting](#11-troubleshooting)

---

## 1. Prerequisites

### Required Accounts & Services
- [x] AWS Account (EC2, optionally RDS, ElastiCache, S3)
- [x] GitHub repository with push access
- [x] OpenAI API account (for AI features)
- [x] Domain name (for SSL and subdomain routing)
- [x] Docker Hub or GitHub Container Registry (GHCR) — GHCR is pre-configured

### Recommended AWS Resources

| Resource | Minimum | Recommended | Cost/month (est.) |
|----------|---------|-------------|-------------------|
| EC2 Instance | t3.small | t3.medium | $15 – $35 |
| MySQL (RDS) | db.t3.micro | db.t3.small | $15 – $25 |
| Redis (ElastiCache) | cache.t3.micro | cache.t3.small | $12 – $25 |
| Storage (EBS) | 20 GB | 50 GB | $2 – $5 |
| **Total** | | | **~$44 – $90** |

> **Budget option**: Use Docker Compose on a single EC2 t3.medium ($35/mo) with MySQL and Redis as containers.

---

## 2. Infrastructure Setup (AWS EC2)

### 2.1 Launch EC2 Instance

1. **AMI**: Ubuntu Server 22.04 LTS (HVM) — `ami-0c7217cdde317cfec`
2. **Instance Type**: `t3.medium` (2 vCPU, 4 GiB RAM)
3. **Storage**: 30 GB gp3 EBS
4. **Security Group**: Open ports:
   - `22` (SSH) — your IP only
   - `80` (HTTP) — 0.0.0.0/0
   - `443` (HTTPS) — 0.0.0.0/0
   - `3306` (MySQL) — only within VPC (if using RDS)
   - `6379` (Redis) — only within VPC (if using ElastiCache)

### 2.2 Allocate Elastic IP

```bash
# In AWS Console: EC2 → Elastic IPs → Allocate → Associate
# Note your Elastic IP — this is your server's public IP
```

### 2.3 Create Key Pair

```bash
# Download .pem file, then set correct permissions
chmod 400 your-key.pem

# Test connection
ssh -i your-key.pem ubuntu@YOUR_ELASTIC_IP
```

---

## 3. Server Configuration

### 3.1 Install Docker

```bash
# Connect to server
ssh -i your-key.pem ubuntu@YOUR_ELASTIC_IP

# Update system
sudo apt update && sudo apt upgrade -y

# Install Docker
curl -fsSL https://get.docker.com | sh

# Add ubuntu user to docker group (no sudo needed)
sudo usermod -aG docker ubuntu

# Reconnect for group change to take effect
exit && ssh -i your-key.pem ubuntu@YOUR_ELASTIC_IP

# Verify
docker --version          # Docker version 24.x
docker compose version    # Docker Compose version 2.x
```

### 3.2 Install Additional Tools

```bash
sudo apt install -y git curl jq htop unzip
```

### 3.3 Configure Swap (Important for t3.small)

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

---

## 4. Application Deployment

### 4.1 Clone Repository

```bash
cd /home/ubuntu
git clone https://github.com/YOUR_USERNAME/AI-Powered-E-Commerce-Intelligence-Platform.git
cd AI-Powered-E-Commerce-Intelligence-Platform
```

### 4.2 Configure Environment

```bash
# Copy template
cp .env.example .env

# Edit with your values
nano .env
```

**Required values to set:**

```bash
# Application
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

# Database (if using Docker MySQL)
DB_HOST=mysql
DB_DATABASE=aicommerce
DB_USERNAME=aicommerce_user
DB_PASSWORD=CHANGE_THIS_STRONG_PASSWORD_32CHARS

# Redis (if using Docker Redis)
REDIS_HOST=redis
REDIS_PASSWORD=CHANGE_THIS_REDIS_PASSWORD

# JWT Secret (generate with openssl rand -base64 64)
JWT_SECRET=CHANGE_THIS_JWT_SECRET_MIN_32_CHARS

# AI Service (internal communication)
AI_SERVICE_URL=http://ai-service:8001
AI_SERVICE_TOKEN=CHANGE_THIS_INTERNAL_SERVICE_TOKEN

# OpenAI (required for AI features)
OPENAI_API_KEY=sk-your-openai-key-here

# Anthropic (optional fallback)
ANTHROPIC_API_KEY=sk-ant-your-claude-key

# Mail (optional, for notifications)
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailgun.org
MAIL_USERNAME=your@mailgun.username
MAIL_PASSWORD=your-mailgun-password
```

### 4.3 Build and Launch

```bash
# Build images and start all 6 services (first run: ~10 minutes)
docker compose up -d --build

# Watch logs during startup
docker compose logs -f

# Check all services are healthy
docker compose ps
```

Expected output:
```
NAME              IMAGE              STATUS              PORTS
mysql             mysql:8.0          Up (healthy)        3306/tcp
redis             redis:7-alpine     Up (healthy)        6379/tcp
backend           ...backend         Up (healthy)        9000/tcp
queue_worker      ...backend         Up                  
scheduler         ...backend         Up                  
ai-service        ...ai-service      Up (healthy)        8001/tcp
nginx             nginx:1.25-alpine  Up                  0.0.0.0:80->80/tcp
```

### 4.4 Initialize Application

```bash
# Generate Laravel application key
docker compose exec backend php artisan key:generate

# Run database migrations
docker compose exec backend php artisan migrate --force

# Seed demo data (optional but recommended for testing)
docker compose exec backend php artisan db:seed

# Generate JWT secret
docker compose exec backend php artisan jwt:secret

# Generate product embeddings for semantic search
docker compose exec backend php artisan embeddings:generate-all

# Optimize for production
docker compose exec backend php artisan config:cache
docker compose exec backend php artisan route:cache
docker compose exec backend php artisan view:cache
```

### 4.5 Verify Deployment

```bash
# Test Laravel API health
curl http://localhost/api/v1/health
# Expected: {"status":"healthy","services":{"database":"ok","redis":"ok"}}

# Test AI service health
curl http://localhost/ai/health
# Expected: {"status":"healthy","redis_connected":true,"faiss_index_loaded":true}

# Test authentication
curl -X POST http://localhost/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@demo.com","password":"password"}'
```

---

## 5. SSL/TLS Configuration

### 5.1 Install Certbot

```bash
sudo apt install -y certbot python3-certbot-nginx

# Stop nginx container temporarily
docker compose stop nginx

# Obtain SSL certificate
sudo certbot certonly --standalone \
  -d your-domain.com \
  -d www.your-domain.com \
  --agree-tos \
  --non-interactive \
  --email your@email.com
```

### 5.2 Update Nginx Config

Edit `docker/nginx/nginx.conf` — uncomment the HTTPS server block and add:

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain.com www.your-domain.com;

    ssl_certificate /etc/nginx/ssl/fullchain.pem;
    ssl_certificate_key /etc/nginx/ssl/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512;
    ssl_prefer_server_ciphers on;
    
    # ... rest of config
}

server {
    listen 80;
    server_name your-domain.com www.your-domain.com;
    return 301 https://$host$request_uri;
}
```

### 5.3 Mount Certificates in Docker Compose

Add to `docker-compose.yml` nginx service:
```yaml
volumes:
  - /etc/letsencrypt/live/your-domain.com/fullchain.pem:/etc/nginx/ssl/fullchain.pem:ro
  - /etc/letsencrypt/live/your-domain.com/privkey.pem:/etc/nginx/ssl/privkey.pem:ro
```

### 5.4 Auto-Renewal

```bash
# Test renewal
sudo certbot renew --dry-run

# Add cron job
sudo crontab -e
# Add: 0 12 * * * certbot renew --quiet && docker compose -f /home/ubuntu/AI-Powered-E-Commerce-Intelligence-Platform/docker-compose.yml restart nginx
```

---

## 6. DNS Setup

### 6.1 Main Domain

| Type | Name | Value | TTL |
|------|------|-------|-----|
| A | `@` | YOUR_ELASTIC_IP | 300 |
| A | `www` | YOUR_ELASTIC_IP | 300 |
| A | `*.` | YOUR_ELASTIC_IP | 300 |

### 6.2 Wildcard Subdomain (Multi-Tenancy)

The `*.` A record enables tenant subdomains:
- `shop1.your-domain.com` → Tenant "shop1"
- `mystore.your-domain.com` → Tenant "mystore"

Update `APP_URL` and Nginx `server_name *.your-domain.com;` accordingly.

---

## 7. GitHub Actions CI/CD

### 7.1 Required Secrets

Configure in GitHub → Settings → Secrets and Variables → Actions:

| Secret Name | Value | Description |
|-------------|-------|-------------|
| `EC2_HOST` | `52.x.x.x` | Your EC2 Elastic IP |
| `EC2_USER` | `ubuntu` | SSH username |
| `EC2_SSH_KEY` | `-----BEGIN RSA...` | Full content of .pem file |
| `EC2_DEPLOY_PATH` | `/home/ubuntu/AI-Powered-...` | App directory on server |
| `GHCR_USERNAME` | `your-github-username` | For GHCR image push |
| `GHCR_TOKEN` | `ghp_...` | GitHub PAT with packages:write |
| `OPENAI_API_KEY` | `sk-...` | For AI service tests |
| `DB_PASSWORD` | `your-db-password` | For backend tests |
| `SLACK_WEBHOOK_URL` | `https://hooks.slack.com/...` | Optional deploy notifications |

### 7.2 Pipeline Overview

The `.github/workflows/deploy.yml` runs 6 jobs:

```
Push to main
    │
    ├── Job 1: backend-test
    │   └── PHPUnit + code coverage
    │
    ├── Job 2: ai-service-test
    │   └── pytest + coverage report
    │
    ├── Job 3: frontend-lint
    │   └── HTML validation + asset checks
    │
    ├── Job 4: docker-build (needs 1,2,3)
    │   ├── Build backend image
    │   ├── Build ai-service image
    │   └── Push to GHCR
    │
    ├── Job 5: deploy (needs 4)
    │   ├── SSH to EC2
    │   ├── git pull
    │   ├── docker compose pull
    │   ├── docker compose up -d --no-build
    │   ├── php artisan migrate --force
    │   └── Zero-downtime restart
    │
    └── Job 6: security-scan (parallel)
        └── Trivy → GitHub Security tab
```

### 7.3 Manual Deploy (Emergency)

```bash
# On EC2 server
cd /home/ubuntu/AI-Powered-E-Commerce-Intelligence-Platform

# Pull latest code
git pull origin main

# Rebuild and restart
docker compose pull
docker compose up -d --no-recreate

# Run any pending migrations
docker compose exec backend php artisan migrate --force

# Clear caches
docker compose exec backend php artisan cache:clear
docker compose exec backend php artisan config:cache
```

---

## 8. Monitoring & Maintenance

### 8.1 View Logs

```bash
# All services
docker compose logs -f

# Specific service
docker compose logs -f backend
docker compose logs -f ai-service
docker compose logs -f nginx

# Laravel application logs
docker compose exec backend tail -f storage/logs/laravel.log

# AI service structured JSON logs
docker compose logs ai-service | jq .
```

### 8.2 Monitor Resources

```bash
# Container resource usage
docker stats

# Disk usage
df -h
docker system df

# MySQL size
docker compose exec mysql mysql -u root -p \
  -e "SELECT table_schema, ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'Size (MB)' FROM information_schema.tables GROUP BY table_schema;"
```

### 8.3 Backup Database

```bash
# Create backup
docker compose exec mysql mysqldump \
  -u aicommerce_user -p aicommerce \
  > backup_$(date +%Y%m%d_%H%M%S).sql

# Restore backup
cat backup_20240120_143000.sql | docker compose exec -T mysql mysql \
  -u aicommerce_user -p aicommerce
```

### 8.4 Automated Backups

```bash
# Create backup script
cat > /home/ubuntu/backup.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="/home/ubuntu/backups"
DATE=$(date +%Y%m%d_%H%M%S)
mkdir -p $BACKUP_DIR

# MySQL backup
cd /home/ubuntu/AI-Powered-E-Commerce-Intelligence-Platform
docker compose exec -T mysql mysqldump -u aicommerce_user -pPASSWORD aicommerce \
  > "$BACKUP_DIR/mysql_$DATE.sql"

# Keep only last 7 days
find $BACKUP_DIR -name "*.sql" -mtime +7 -delete

echo "Backup complete: $BACKUP_DIR/mysql_$DATE.sql"
EOF

chmod +x /home/ubuntu/backup.sh

# Schedule daily at 2 AM
crontab -e
# Add: 0 2 * * * /home/ubuntu/backup.sh >> /home/ubuntu/backup.log 2>&1
```

---

## 9. Scaling Guide

### 9.1 Vertical Scaling (Simple)

```bash
# Stop instance → Change instance type in AWS console → Start instance
# No code changes required — Docker Compose auto-scales to available CPU/RAM
```

### 9.2 Horizontal Scaling (Advanced)

For high traffic, split services:

1. **RDS for MySQL** — Replace Docker MySQL with AWS RDS (change DB_HOST)
2. **ElastiCache for Redis** — Replace Docker Redis with AWS ElastiCache
3. **Multiple Backend containers** — Update nginx upstream with multiple backends
4. **Dedicated AI service instance** — Run ai-service on GPU instance (g4dn.xlarge)

### 9.3 Queue Workers

Scale queue workers independently:

```yaml
# docker-compose.yml
queue_worker_2:
  extends:
    service: queue_worker
  command: php artisan queue:work redis --queue=embeddings --sleep=3 --tries=3
```

---

## 10. Rollback Procedure

### 10.1 Code Rollback

```bash
cd /home/ubuntu/AI-Powered-E-Commerce-Intelligence-Platform

# Find previous commit
git log --oneline -5

# Rollback to previous commit
git checkout PREVIOUS_COMMIT_HASH

# Rebuild and restart
docker compose up -d --build

# Or rollback migrations (if needed)
docker compose exec backend php artisan migrate:rollback --step=1
```

### 10.2 Docker Image Rollback

```bash
# Pull previous image from GHCR
docker pull ghcr.io/YOUR_USERNAME/aicommerce-backend:PREVIOUS_SHA

# Update docker-compose to use specific tag
# image: ghcr.io/YOUR_USERNAME/aicommerce-backend:PREVIOUS_SHA

docker compose up -d
```

---

## 11. Troubleshooting

### Container Won't Start

```bash
# Check logs
docker compose logs <service_name>

# Check container exit code
docker compose ps -a

# Restart specific service
docker compose restart <service_name>
```

### Database Connection Failed

```bash
# Verify MySQL is running
docker compose exec mysql mysqladmin -u root -p ping

# Check credentials
docker compose exec backend php artisan tinker
# DB::connection()->getPdo()
```

### AI Service Import Errors

```bash
# Check Python dependencies
docker compose exec ai-service pip list | grep -E "fastapi|torch|sentence"

# Check model download
docker compose exec ai-service ls -la /app/models_cache/
```

### Out of Disk Space

```bash
# Clean unused Docker resources
docker system prune -a --volumes

# Check what's using space
du -sh /var/lib/docker/*
```

### High Memory Usage

```bash
# Check per-container usage
docker stats --no-stream

# Reduce AI service workers
# In docker-compose.yml, set: --workers 1
# command: uvicorn main:app --host 0.0.0.0 --port 8001 --workers 1
```

---

## Quick Reference

```bash
# Start all services
docker compose up -d

# Stop all services  
docker compose down

# Restart a service
docker compose restart backend

# View real-time logs
docker compose logs -f

# Access Laravel shell
docker compose exec backend bash

# Access MySQL shell
docker compose exec mysql mysql -u aicommerce_user -p aicommerce

# Clear all caches
docker compose exec backend php artisan cache:clear
docker compose exec backend php artisan config:clear
docker compose exec backend php artisan route:clear

# Run migrations
docker compose exec backend php artisan migrate

# Check queue status
docker compose exec backend php artisan queue:monitor

# Force run scheduler (one-time)
docker compose exec backend php artisan schedule:run
```
