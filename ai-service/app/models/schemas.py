from pydantic import BaseModel, Field
from typing import Optional, Any
from datetime import datetime


# ── Product Description ──

class ProductDescriptionRequest(BaseModel):
    product_name: str = Field(..., min_length=2, max_length=200)
    category: str = "General"
    keywords: list[str] = []
    tone: str = Field(default="professional", pattern="^(professional|casual|luxury|technical)$")
    language: str = Field(default="en", min_length=2, max_length=5)
    existing_description: Optional[str] = None
    price: Optional[float] = None
    attributes: dict = {}


class ProductDescriptionResponse(BaseModel):
    product_name: str
    description: str
    seo_title: str
    seo_description: str
    seo_keywords: list[str]
    bullet_points: list[str]
    meta_tags: list[str]
    tone: str
    language: str
    tokens_used: int = 0
    cost_estimate: float = 0.0


class BulkDescriptionRequest(BaseModel):
    products: list[ProductDescriptionRequest] = Field(..., max_length=20)


class BulkDescriptionResponse(BaseModel):
    results: list[dict]
    total_processed: int
    total_tokens_used: int
    total_cost_estimate: float


# ── Semantic Search ──

class SemanticSearchRequest(BaseModel):
    query: str = Field(..., min_length=2, max_length=500)
    top_k: int = Field(default=10, ge=1, le=50)
    filters: dict = {}


class SearchResult(BaseModel):
    product_id: str
    name: str
    score: float = Field(..., ge=0.0, le=1.0)
    description: Optional[str] = None
    price: Optional[float] = None
    category: Optional[str] = None
    sku: Optional[str] = None
    tags: list[str] = []


class SemanticSearchResponse(BaseModel):
    results: list[SearchResult]
    query: str
    total: int
    response_time_ms: int


class ProductIndexItem(BaseModel):
    id: str
    name: str
    description: Optional[str] = None
    category: Optional[str] = None
    price: Optional[float] = None
    sku: Optional[str] = None
    tags: list[str] = []
    attributes: dict = {}


class IndexProductsRequest(BaseModel):
    products: list[ProductIndexItem]


class IndexProductsResponse(BaseModel):
    success: bool
    indexed_count: int
    failed_count: int = 0
    message: str


# ── Embeddings ──

class EmbeddingRequest(BaseModel):
    texts: list[str] = Field(..., max_length=100)


class EmbeddingResponse(BaseModel):
    embeddings: list[list[float]]
    model: str
    dimensions: int
    count: int


class UpdateEmbeddingsRequest(BaseModel):
    products: list[ProductIndexItem]


class UpdateEmbeddingsResponse(BaseModel):
    success: bool
    updated_count: int
    message: str


# ── Demand Prediction ──

class HistoricalDataPoint(BaseModel):
    date: str = Field(..., description="Date in YYYY-MM-DD format")
    quantity: int = Field(..., ge=0)


class DemandPredictionRequest(BaseModel):
    product_id: str
    historical_data: list[HistoricalDataPoint] = Field(..., min_length=7)
    forecast_days: int = Field(default=30, ge=7, le=365)
    current_stock: Optional[int] = None
    lead_time_days: int = Field(default=7, ge=1)


class ForecastPoint(BaseModel):
    date: str
    predicted: float
    lower_bound: float
    upper_bound: float


class DemandPredictionResponse(BaseModel):
    product_id: str
    predicted_total_demand: int
    daily_average: float
    confidence: float
    daily_forecast: list[ForecastPoint]
    reorder_point: int
    reorder_alert: bool
    days_until_stockout: Optional[int] = None
    next_reorder_date: Optional[str] = None
    model_used: str
    seasonal_trend: Optional[str] = None


class BulkPredictionRequest(BaseModel):
    products: list[DemandPredictionRequest] = Field(..., max_length=50)


class BulkPredictionResponse(BaseModel):
    results: list[dict]
    total_processed: int
    reorder_alerts: list[dict]


# ── Chat ──

class ChatHistoryItem(BaseModel):
    role: str = Field(..., pattern="^(user|assistant|system)$")
    content: str
    timestamp: Optional[str] = None


class ChatRequest(BaseModel):
    message: str = Field(..., min_length=1, max_length=2000)
    conversation_history: list[ChatHistoryItem] = []
    context_data: Optional[dict] = None


class ChatResponse(BaseModel):
    response: str
    intent: str
    data_query: Optional[dict] = None
    sources: list[str] = []
    suggested_followups: list[str] = []
    tokens_used: int = 0


# ── Health ──

class HealthResponse(BaseModel):
    status: str
    version: str
    faiss_loaded: bool
    redis_connected: bool
    timestamp: str
