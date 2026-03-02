"""Chatbot Service - AI-powered e-commerce insights chatbot."""

import logging

from app.services.llm_service import llm_service
from app.services.rag_service import RAGService
from app.services.vector_store import VectorStore

logger = logging.getLogger(__name__)


class ChatbotService:
    def __init__(self, vector_store: VectorStore):
        self.rag = RAGService(vector_store)
        self.llm = llm_service

    async def process_message(
        self,
        message: str,
        tenant_id: int,
        conversation_history: list[dict] = None,
    ) -> dict:
        """Process a chat message and return AI response."""
        intent = self.llm.detect_intent(message)

        # Build context based on intent
        context = ""
        data_query = None
        sources = []

        if intent == "revenue_query":
            data_query = {
                "type": "revenue",
                "description": "Fetch revenue data from analytics API",
                "endpoint": "/api/v1/analytics/dashboard",
            }
            context = "The user is asking about revenue/sales data. Provide helpful analysis based on available data."
            sources.append("analytics_dashboard")

        elif intent == "stock_query":
            data_query = {
                "type": "inventory",
                "description": "Fetch inventory/stock data",
                "endpoint": "/api/v1/inventory/low-stock",
            }
            context = "The user is asking about stock/inventory. Provide inventory insights."
            sources.append("inventory_data")

        elif intent == "product_query":
            # Use RAG for product-related queries
            rag_context = self.rag.get_context_for_chat(message, tenant_id)
            context = f"Product catalog context:\n{rag_context}"
            sources.append("product_catalog_rag")

        elif intent == "order_query":
            data_query = {
                "type": "orders",
                "description": "Fetch order data",
                "endpoint": "/api/v1/orders-recent",
            }
            context = "The user is asking about orders. Provide order insights."
            sources.append("order_data")

        else:
            # General query - use RAG as fallback context
            try:
                rag_context = self.rag.get_context_for_chat(message, tenant_id, top_k=3)
                context = f"Available context:\n{rag_context}"
            except Exception:
                context = "No specific data context available."

        # Generate response
        result = await self.llm.generate_chat_response(
            message=message,
            context=context,
            conversation_history=conversation_history,
        )

        return {
            "response": result["response"],
            "intent": intent,
            "data_query": data_query,
            "sources": sources,
        }
