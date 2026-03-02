"""
AI Chatbot endpoints for store analytics and product queries.
"""
from fastapi import APIRouter, Depends, HTTPException, status
from typing import List

from app.models.schemas import (
    ChatRequest,
    ChatResponse,
    ChatHistoryItem,
)
from app.services.chatbot_service import ChatbotService
from app.utils.auth import get_current_user, get_current_tenant_id, TokenPayload
from app.utils.rate_limiter import get_rate_limiter, RateLimiter
from app.utils.logger import get_logger

logger = get_logger(__name__)

router = APIRouter(prefix="/ai", tags=["AI Chatbot"])


@router.post(
    "/chat",
    response_model=ChatResponse,
    summary="AI store analytics chatbot",
    description=(
        "Send a message to the AI chatbot and receive contextual answers about "
        "store performance, inventory, orders, and product catalog."
    ),
)
async def chat(
    request: ChatRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> ChatResponse:
    """
    AI-powered chatbot for store insights.

    Example questions:
    - "What was last month's total revenue?"
    - "Which product has the lowest stock right now?"
    - "Show me the top 5 best-selling products this week"
    - "How many orders were cancelled this month?"
    - "What's my average order value?"

    The bot uses RAG to search product context and can also interpret
    analytics query intents to retrieve structured data from the Laravel backend.
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "chat")

    chatbot_service = ChatbotService()
    response = await chatbot_service.process_message(
        message=request.message,
        tenant_id=str(tenant_id),
        conversation_history=request.conversation_history,
        context_data=request.context_data,
    )

    logger.info(
        "Chat message processed",
        extra={
            "tenant_id": tenant_id,
            "intent": response.intent,
            "message_preview": request.message[:50],
        },
    )

    return response


@router.get(
    "/chat/history/{tenant_id_param}",
    summary="Get chat history",
    description="Retrieve recent conversation history for a tenant (from Redis cache).",
)
async def get_chat_history(
    tenant_id_param: int,
    limit: int = 20,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
) -> dict:
    """
    Fetch the last N conversation turns for a tenant.

    Chat history is stored in Redis with a 24-hour TTL.
    """
    if current_user.role != "admin" and tenant_id_param != tenant_id:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Access denied",
        )

    chatbot_service = ChatbotService()
    history = await chatbot_service.get_conversation_history(
        tenant_id=str(tenant_id_param),
        limit=limit,
    )

    return {
        "tenant_id": tenant_id_param,
        "history": history,
        "count": len(history),
    }


@router.delete(
    "/chat/history/{tenant_id_param}",
    summary="Clear chat history",
    description="Clear the conversation history for a tenant from Redis.",
)
async def clear_chat_history(
    tenant_id_param: int,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
) -> dict:
    """Clear all stored chat history for a tenant."""
    if current_user.role != "admin" and tenant_id_param != tenant_id:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Access denied",
        )

    chatbot_service = ChatbotService()
    await chatbot_service.clear_conversation_history(str(tenant_id_param))

    return {"success": True, "message": "Chat history cleared"}


@router.get(
    "/chat/suggested-queries",
    summary="Get suggested chat queries",
    description="Return a list of suggested natural language queries for the chatbot.",
)
async def get_suggested_queries(
    current_user: TokenPayload = Depends(get_current_user),
) -> dict:
    """Return suggested queries to help users get started with the chatbot."""
    return {
        "suggested_queries": [
            "What was last month's total revenue?",
            "Which products are running low on stock?",
            "Show me the top 10 best-selling products",
            "How many orders are pending delivery?",
            "What is my average order value this week?",
            "Which category generates the most revenue?",
            "How many new customers registered this month?",
            "What products need to be reordered?",
            "Show me cancelled orders from this week",
            "What is the revenue growth compared to last month?",
        ]
    }
