"""
Redis-based rate limiter for per-tenant API request throttling.
"""
import time
from typing import Optional
import redis.asyncio as aioredis
from fastapi import HTTPException, status

from app.config import get_settings
from app.utils.logger import get_logger

logger = get_logger(__name__)
settings = get_settings()


class RateLimiter:
    """
    Sliding window rate limiter backed by Redis.
    Supports per-tenant and per-IP rate limiting.
    """

    def __init__(self, redis_client: Optional[aioredis.Redis] = None):
        self._redis: Optional[aioredis.Redis] = redis_client

    async def _get_redis(self) -> aioredis.Redis:
        if self._redis is None:
            self._redis = await aioredis.from_url(
                settings.REDIS_URL,
                encoding="utf-8",
                decode_responses=True,
            )
        return self._redis

    async def is_allowed(
        self,
        key: str,
        limit: int,
        window_seconds: int,
    ) -> tuple[bool, dict]:
        """
        Check if the request is within rate limits using a sliding window.

        Args:
            key: Unique identifier (e.g. tenant_id or IP)
            limit: Max requests allowed per window
            window_seconds: Time window in seconds

        Returns:
            Tuple of (allowed: bool, headers: dict with rate limit info)
        """
        redis = await self._get_redis()
        now = time.time()
        window_start = now - window_seconds
        redis_key = f"rate_limit:{key}"

        pipe = redis.pipeline()
        # Remove expired entries
        pipe.zremrangebyscore(redis_key, 0, window_start)
        # Add current request timestamp
        pipe.zadd(redis_key, {str(now): now})
        # Count requests in window
        pipe.zcard(redis_key)
        # Set key expiry
        pipe.expire(redis_key, window_seconds + 1)
        results = await pipe.execute()

        current_count = results[2]
        remaining = max(0, limit - current_count)
        reset_time = int(now + window_seconds)

        headers = {
            "X-RateLimit-Limit": str(limit),
            "X-RateLimit-Remaining": str(remaining),
            "X-RateLimit-Reset": str(reset_time),
        }

        if current_count > limit:
            logger.warning(
                "Rate limit exceeded",
                extra={"key": key, "count": current_count, "limit": limit},
            )
            return False, headers

        return True, headers

    async def check_tenant_limit(
        self, tenant_id: str, endpoint: str = "default"
    ) -> dict:
        """
        Enforce per-tenant rate limit and raise HTTP 429 if exceeded.

        Args:
            tenant_id: Tenant identifier
            endpoint: Endpoint name for granular limits

        Returns:
            Rate limit response headers

        Raises:
            HTTPException 429 if limit exceeded
        """
        limits = {
            "chat": (20, 60),           # 20 req/min
            "generate-description": (30, 60),  # 30 req/min
            "semantic-search": (60, 60),       # 60 req/min
            "predict-demand": (10, 60),        # 10 req/min
            "embeddings": (20, 60),            # 20 req/min
            "default": (100, 60),              # 100 req/min
        }

        limit, window = limits.get(endpoint, limits["default"])
        key = f"tenant:{tenant_id}:{endpoint}"
        allowed, headers = await self.is_allowed(key, limit, window)

        if not allowed:
            raise HTTPException(
                status_code=status.HTTP_429_TOO_MANY_REQUESTS,
                detail={
                    "error": "Rate limit exceeded",
                    "message": f"Too many requests. Limit: {limit} per {window}s",
                    "retry_after": headers.get("X-RateLimit-Reset"),
                },
                headers=headers,
            )

        return headers


# Singleton instance
_rate_limiter: Optional[RateLimiter] = None


def get_rate_limiter() -> RateLimiter:
    """Get the global RateLimiter singleton."""
    global _rate_limiter
    if _rate_limiter is None:
        _rate_limiter = RateLimiter()
    return _rate_limiter
