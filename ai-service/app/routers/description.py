"""
AI Product Description Generator endpoints.
"""
from fastapi import APIRouter, Depends, BackgroundTasks
from typing import List

from app.models.schemas import (
    ProductDescriptionRequest,
    ProductDescriptionResponse,
    BulkDescriptionRequest,
    BulkDescriptionResponse,
)
from app.services.llm_service import LLMService
from app.utils.auth import get_current_user, get_current_tenant_id, TokenPayload
from app.utils.rate_limiter import get_rate_limiter, RateLimiter
from app.utils.logger import get_logger

logger = get_logger(__name__)

router = APIRouter(prefix="/ai", tags=["AI Description Generator"])


@router.post(
    "/generate-description",
    response_model=ProductDescriptionResponse,
    summary="Generate AI product description",
    description="Generate SEO-optimized product description using LLM. Supports tone customization and multi-language output.",
)
async def generate_description(
    request: ProductDescriptionRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> ProductDescriptionResponse:
    """
    Generate an SEO-optimized product description.

    - **product_name**: Name of the product
    - **category**: Product category for context
    - **keywords**: List of target keywords for SEO
    - **tone**: Writing tone (professional, casual, luxury, technical)
    - **language**: Output language code (en, es, fr, de, hi, etc.)
    - **existing_description**: Optional existing description to improve
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "generate-description")

    llm_service = LLMService()
    result = await llm_service.generate_product_description(
        product_name=request.product_name,
        category=request.category,
        keywords=request.keywords,
        tone=request.tone,
        language=request.language,
        existing_description=request.existing_description,
    )

    logger.info(
        "Description generated",
        extra={"tenant_id": tenant_id, "product": request.product_name, "lang": request.language},
    )

    return result


@router.post(
    "/generate-description/bulk",
    response_model=BulkDescriptionResponse,
    summary="Bulk generate AI product descriptions",
    description="Generate descriptions for multiple products in a single request (max 20).",
)
async def generate_bulk_descriptions(
    request: BulkDescriptionRequest,
    background_tasks: BackgroundTasks,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> BulkDescriptionResponse:
    """
    Generate descriptions for up to 20 products concurrently.

    Returns all generated descriptions with token usage and cost estimates.
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "generate-description")

    llm_service = LLMService()
    results = []
    total_tokens = 0
    total_cost = 0.0

    for item in request.products[:20]:  # enforce max 20
        try:
            desc = await llm_service.generate_product_description(
                product_name=item.product_name,
                category=item.category,
                keywords=item.keywords,
                tone=item.tone,
                language=item.language,
                existing_description=item.existing_description,
            )
            results.append({"product_name": item.product_name, "success": True, "data": desc})
            total_tokens += desc.tokens_used
            total_cost += desc.cost_estimate
        except Exception as exc:
            logger.error("Bulk description failed", extra={"product": item.product_name, "error": str(exc)})
            results.append({"product_name": item.product_name, "success": False, "error": str(exc)})

    logger.info(
        "Bulk descriptions generated",
        extra={"tenant_id": tenant_id, "count": len(results), "tokens": total_tokens},
    )

    return BulkDescriptionResponse(
        results=results,
        total_processed=len(results),
        total_tokens_used=total_tokens,
        total_cost_estimate=total_cost,
    )
