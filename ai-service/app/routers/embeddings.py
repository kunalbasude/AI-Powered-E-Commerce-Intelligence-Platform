"""
Embedding generation and management endpoints.
"""
from fastapi import APIRouter, Depends
from typing import List

from app.models.schemas import (
    EmbeddingRequest,
    EmbeddingResponse,
    UpdateEmbeddingsRequest,
    UpdateEmbeddingsResponse,
)
from app.services.embedding_service import EmbeddingService
from app.services.rag_service import RAGService
from app.utils.auth import get_current_user, get_current_tenant_id, TokenPayload
from app.utils.rate_limiter import get_rate_limiter, RateLimiter
from app.utils.logger import get_logger

logger = get_logger(__name__)

router = APIRouter(prefix="/ai", tags=["Embeddings"])


@router.post(
    "/embeddings/generate",
    response_model=EmbeddingResponse,
    summary="Generate text embeddings",
    description=(
        "Convert a list of text strings into dense vector embeddings "
        "using the sentence-transformers model."
    ),
)
async def generate_embeddings(
    request: EmbeddingRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> EmbeddingResponse:
    """
    Generate vector embeddings for a list of texts.

    Embeddings are cached in Redis for 1 hour to avoid duplicate computation.
    Useful for custom integrations or batch processing pipelines.

    - **texts**: List of strings to embed (max 100 per request)
    - **model**: Embedding model override (optional)
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "embeddings")

    embedding_service = EmbeddingService()
    embeddings = await embedding_service.generate_embeddings(
        texts=request.texts[:100],  # enforce max 100
        use_cache=True,
    )

    logger.info(
        "Embeddings generated",
        extra={"tenant_id": tenant_id, "count": len(request.texts)},
    )

    return EmbeddingResponse(
        embeddings=embeddings.tolist(),
        model=embedding_service.model_name,
        dimensions=embeddings.shape[1] if len(embeddings.shape) > 1 else len(embeddings[0]),
        count=len(embeddings),
    )


@router.post(
    "/embeddings/update",
    response_model=UpdateEmbeddingsResponse,
    summary="Update product embeddings in vector store",
    description=(
        "Update or insert embeddings for specific products in the FAISS index. "
        "Use when product details change to keep search results accurate."
    ),
)
async def update_embeddings(
    request: UpdateEmbeddingsRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> UpdateEmbeddingsResponse:
    """
    Update embeddings for specific products in the vector store.

    Call this endpoint whenever product names, descriptions, categories,
    or tags are updated to ensure search results stay accurate.
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "embeddings")

    rag_service = RAGService()
    updated_count = await rag_service.update_product_embeddings(
        products=request.products,
        tenant_id=str(tenant_id),
    )

    logger.info(
        "Embeddings updated",
        extra={"tenant_id": tenant_id, "updated": updated_count},
    )

    return UpdateEmbeddingsResponse(
        success=True,
        updated_count=updated_count,
        message=f"Successfully updated embeddings for {updated_count} products",
    )


@router.get(
    "/embeddings/stats/{tenant_id_param}",
    summary="Get embedding stats for a tenant",
    description="Return statistics about the FAISS index for a tenant.",
)
async def get_embedding_stats(
    tenant_id_param: int,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
) -> dict:
    """Return FAISS index statistics for a tenant."""
    rag_service = RAGService()
    stats = await rag_service.get_index_stats(str(tenant_id_param))

    return {
        "tenant_id": tenant_id_param,
        "stats": stats,
    }
