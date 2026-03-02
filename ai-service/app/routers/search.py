"""
RAG-based semantic search endpoints.
"""
from fastapi import APIRouter, Depends, HTTPException, status
from typing import List

from app.models.schemas import (
    SemanticSearchRequest,
    SemanticSearchResponse,
    IndexProductsRequest,
    IndexProductsResponse,
)
from app.services.rag_service import RAGService
from app.utils.auth import get_current_user, get_current_tenant_id, TokenPayload
from app.utils.rate_limiter import get_rate_limiter, RateLimiter
from app.utils.logger import get_logger

logger = get_logger(__name__)

router = APIRouter(prefix="/ai", tags=["Semantic Search"])


@router.post(
    "/semantic-search",
    response_model=SemanticSearchResponse,
    summary="Natural language product search",
    description="Perform RAG-based semantic search over a tenant's product catalog using natural language queries.",
)
async def semantic_search(
    request: SemanticSearchRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> SemanticSearchResponse:
    """
    Semantic product search using FAISS vector similarity.

    Example queries:
    - "budget gaming laptops under 50k with RTX"
    - "wireless noise-cancelling headphones for office"
    - "cotton summer dresses in blue"

    Results are ranked by semantic relevance score.
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "semantic-search")

    rag_service = RAGService()
    results = await rag_service.semantic_search(
        query=request.query,
        tenant_id=str(tenant_id),
        top_k=request.top_k,
        filters=request.filters,
    )

    logger.info(
        "Semantic search performed",
        extra={"tenant_id": tenant_id, "query": request.query[:50], "results": len(results.results)},
    )

    return results


@router.post(
    "/index-products",
    response_model=IndexProductsResponse,
    summary="Index products for semantic search",
    description="Generate embeddings for all provided products and store in FAISS vector index for tenant.",
)
async def index_products(
    request: IndexProductsRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> IndexProductsResponse:
    """
    Index a batch of products into FAISS for semantic search.

    Call this after creating/updating products to keep the search index fresh.
    Existing entries for the same product IDs will be updated.
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "embeddings")

    rag_service = RAGService()
    result = await rag_service.index_products(
        products=request.products,
        tenant_id=str(tenant_id),
    )

    logger.info(
        "Products indexed",
        extra={"tenant_id": tenant_id, "count": result.indexed_count},
    )

    return result


@router.delete(
    "/index/{tenant_id_param}",
    summary="Clear tenant search index",
    description="Remove all vectors for a tenant from the FAISS index. Use when deleting a tenant.",
)
async def clear_tenant_index(
    tenant_id_param: int,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
) -> dict:
    """
    Delete all indexed vectors belonging to a specific tenant.

    Only admins can clear another tenant's index. Tenants can only clear their own.
    """
    if current_user.role != "admin" and tenant_id_param != tenant_id:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="You can only clear your own index",
        )

    rag_service = RAGService()
    deleted_count = await rag_service.clear_tenant_index(str(tenant_id_param))

    logger.info(
        "Tenant index cleared",
        extra={"tenant_id": tenant_id_param, "deleted": deleted_count},
    )

    return {
        "success": True,
        "message": f"Cleared {deleted_count} vectors for tenant {tenant_id_param}",
        "deleted_count": deleted_count,
    }


@router.post(
    "/index/rebuild/{tenant_id_param}",
    summary="Rebuild tenant search index",
    description="Rebuild FAISS index from scratch for a tenant using provided products.",
)
async def rebuild_tenant_index(
    tenant_id_param: int,
    request: IndexProductsRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> IndexProductsResponse:
    """Rebuild the entire search index for a tenant."""
    if current_user.role != "admin" and tenant_id_param != tenant_id:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="You can only rebuild your own index",
        )

    await rate_limiter.check_tenant_limit(str(tenant_id), "embeddings")

    rag_service = RAGService()
    # Clear existing index first
    await rag_service.clear_tenant_index(str(tenant_id_param))
    # Re-index all products
    result = await rag_service.index_products(
        products=request.products,
        tenant_id=str(tenant_id_param),
    )

    logger.info(
        "Tenant index rebuilt",
        extra={"tenant_id": tenant_id_param, "count": result.indexed_count},
    )

    return result
