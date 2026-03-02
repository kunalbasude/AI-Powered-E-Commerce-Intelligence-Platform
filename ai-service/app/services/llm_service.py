"""LLM Service - Handles AI text generation via OpenAI/Anthropic APIs."""

import json
import logging
from typing import Optional

from openai import OpenAI

from app.config import settings

logger = logging.getLogger(__name__)


class LLMService:
    def __init__(self):
        self.client = OpenAI(api_key=settings.openai_api_key)
        self.model = settings.model_name

    async def generate_product_description(
        self,
        product_name: str,
        category: str = "General",
        keywords: list[str] = None,
        tone: str = "professional",
        language: str = "en",
        current_description: Optional[str] = None,
        price: Optional[float] = None,
        attributes: dict = None,
    ) -> dict:
        """Generate SEO-optimized product description with AI."""
        keywords_str = ", ".join(keywords or [])
        attrs_str = json.dumps(attributes or {})
        price_str = f"${price:.2f}" if price else "N/A"

        prompt = f"""Generate a comprehensive, SEO-optimized product listing for the following product.
Return a JSON object with these exact keys:
- "description": A compelling 2-3 paragraph product description
- "seo_title": SEO title (max 60 chars)
- "seo_description": Meta description (max 155 chars)
- "seo_keywords": Comma-separated keywords
- "bullet_points": Array of 5 key feature bullet points
- "meta_tags": Array of relevant meta tags

Product Details:
- Name: {product_name}
- Category: {category}
- Price: {price_str}
- Keywords: {keywords_str}
- Attributes: {attrs_str}
- Current Description: {current_description or 'None'}

Requirements:
- Tone: {tone}
- Language: {language}
- SEO optimized with natural keyword placement
- Compelling and conversion-focused
- Highlight unique selling points

Return ONLY valid JSON, no markdown formatting."""

        try:
            response = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {"role": "system", "content": "You are an expert e-commerce copywriter and SEO specialist. Always return valid JSON."},
                    {"role": "user", "content": prompt},
                ],
                temperature=0.7,
                max_tokens=1500,
            )

            content = response.choices[0].message.content.strip()
            # Strip markdown code blocks if present
            if content.startswith("```"):
                content = content.split("\n", 1)[1].rsplit("```", 1)[0]

            result = json.loads(content)
            result["tokens_used"] = response.usage.total_tokens if response.usage else 0
            return result

        except json.JSONDecodeError as e:
            logger.error(f"Failed to parse LLM JSON response: {e}")
            return {
                "description": content if 'content' in dir() else "",
                "seo_title": product_name[:60],
                "seo_description": f"Buy {product_name} - {category}",
                "seo_keywords": keywords_str,
                "bullet_points": [],
                "meta_tags": [],
                "tokens_used": 0,
            }
        except Exception as e:
            logger.error(f"LLM generation error: {e}")
            raise

    async def generate_chat_response(
        self,
        message: str,
        context: str = "",
        conversation_history: list[dict] = None,
    ) -> dict:
        """Generate contextual chatbot response."""
        messages = [
            {
                "role": "system",
                "content": f"""You are an AI assistant for an e-commerce analytics platform.
You help store owners understand their business data, sales trends, inventory status, and more.
Use the following context data when answering questions:

{context}

Guidelines:
- Be concise and data-driven
- Reference specific numbers when available
- Suggest actionable insights
- If you don't have enough data, say so clearly""",
            }
        ]

        # Add conversation history
        for msg in (conversation_history or []):
            messages.append({"role": msg.get("role", "user"), "content": msg.get("content", "")})

        messages.append({"role": "user", "content": message})

        try:
            response = self.client.chat.completions.create(
                model=self.model,
                messages=messages,
                temperature=0.5,
                max_tokens=800,
            )

            return {
                "response": response.choices[0].message.content,
                "tokens_used": response.usage.total_tokens if response.usage else 0,
            }
        except Exception as e:
            logger.error(f"Chat generation error: {e}")
            raise

    def detect_intent(self, message: str) -> str:
        """Detect user intent from message."""
        message_lower = message.lower()

        revenue_keywords = ["revenue", "sales", "income", "earning", "profit", "money"]
        stock_keywords = ["stock", "inventory", "low stock", "out of stock", "reorder"]
        product_keywords = ["product", "item", "catalog", "bestseller", "top selling"]
        order_keywords = ["order", "delivery", "shipped", "pending"]

        if any(kw in message_lower for kw in revenue_keywords):
            return "revenue_query"
        elif any(kw in message_lower for kw in stock_keywords):
            return "stock_query"
        elif any(kw in message_lower for kw in product_keywords):
            return "product_query"
        elif any(kw in message_lower for kw in order_keywords):
            return "order_query"
        else:
            return "general"


llm_service = LLMService()
