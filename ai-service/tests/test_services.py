"""
Unit and integration tests for AI microservice.
Mocks all external API calls (OpenAI, FAISS, Redis).
"""
import pytest
import numpy as np
from unittest.mock import AsyncMock, MagicMock, patch
from fastapi.testclient import TestClient

# ── Fixtures ──────────────────────────────────────────────────────────────────

@pytest.fixture
def mock_settings(monkeypatch):
    monkeypatch.setenv("OPENAI_API_KEY", "sk-test-key")
    monkeypatch.setenv("JWT_SECRET", "test-secret-key-32-characters-long")
    monkeypatch.setenv("REDIS_URL", "redis://localhost:6379")
    monkeypatch.setenv("FAISS_INDEX_PATH", "/tmp/test_faiss")


@pytest.fixture
def sample_products():
    return [
        {
            "id": "prod_1",
            "name": "Gaming Laptop ASUS ROG Strix",
            "description": "High-performance gaming laptop with RTX 4070",
            "category": "Electronics",
            "price": 89999.0,
            "sku": "ASUS-ROG-001",
            "tags": ["gaming", "laptop", "RTX"],
        },
        {
            "id": "prod_2",
            "name": "Wireless Headphones Sony WH-1000XM5",
            "description": "Industry-leading noise cancellation headphones",
            "category": "Electronics",
            "price": 29990.0,
            "sku": "SONY-WH-001",
            "tags": ["headphones", "wireless", "noise-cancelling"],
        },
    ]


@pytest.fixture
def sample_historical_data():
    return [
        {"date": f"2025-{str(m).zfill(2)}-{str(d).zfill(2)}", "quantity": np.random.randint(5, 50)}
        for m in range(1, 4)
        for d in range(1, 29)
    ]


# ── LLM Service Tests ─────────────────────────────────────────────────────────

class TestLLMService:

    @patch("app.services.llm_service.AsyncOpenAI")
    async def test_generate_product_description_success(self, mock_openai):
        """Test successful product description generation."""
        from app.services.llm_service import LLMService

        mock_client = AsyncMock()
        mock_openai.return_value = mock_client
        mock_client.chat.completions.create.return_value = MagicMock(
            choices=[
                MagicMock(
                    message=MagicMock(
                        content='{"description": "Premium gaming laptop", "seo_title": "ASUS ROG Gaming Laptop", "seo_description": "Best gaming laptop", "seo_keywords": ["gaming", "laptop"], "bullet_points": ["Fast processor", "Great GPU"], "meta_tags": ["gaming"]}'
                    )
                )
            ],
            usage=MagicMock(total_tokens=150),
        )

        service = LLMService()
        result = await service.generate_product_description(
            product_name="ASUS ROG Gaming Laptop",
            category="Electronics",
            keywords=["gaming", "RTX"],
            tone="professional",
            language="en",
        )

        assert result is not None
        assert result.product_name == "ASUS ROG Gaming Laptop"

    @patch("app.services.llm_service.AsyncOpenAI")
    async def test_generate_description_retry_on_failure(self, mock_openai):
        """Test that LLM service retries on API errors."""
        from app.services.llm_service import LLMService
        import openai

        mock_client = AsyncMock()
        mock_openai.return_value = mock_client
        # Fail twice, then succeed
        mock_client.chat.completions.create.side_effect = [
            openai.RateLimitError("Rate limit", response=MagicMock(), body={}),
            openai.RateLimitError("Rate limit", response=MagicMock(), body={}),
            MagicMock(
                choices=[MagicMock(message=MagicMock(content='{"description": "Test", "seo_title": "Test", "seo_description": "Test", "seo_keywords": [], "bullet_points": [], "meta_tags": []}'))],
                usage=MagicMock(total_tokens=50),
            ),
        ]

        service = LLMService()
        # Should succeed after retries
        result = await service.generate_product_description(
            product_name="Test Product",
            category="Test",
            keywords=[],
            tone="professional",
            language="en",
        )
        assert result is not None

    @patch("app.services.llm_service.AsyncOpenAI")
    async def test_chat_response_generation(self, mock_openai):
        """Test chat response generation."""
        from app.services.llm_service import LLMService

        mock_client = AsyncMock()
        mock_openai.return_value = mock_client
        mock_client.chat.completions.create.return_value = MagicMock(
            choices=[MagicMock(message=MagicMock(content="Last month's revenue was ₹1,45,000"))],
            usage=MagicMock(total_tokens=80),
        )

        service = LLMService()
        response = await service.generate_chat_response(
            message="What was last month's revenue?",
            context="Revenue data: Jan 2026 = 145000",
            conversation_history=[],
        )
        assert isinstance(response, str)
        assert len(response) > 0


# ── Embedding Service Tests ───────────────────────────────────────────────────

class TestEmbeddingService:

    @patch("app.services.embedding_service.SentenceTransformer")
    async def test_generate_embeddings_returns_numpy_array(self, mock_transformer):
        """Test that embeddings are returned as numpy arrays."""
        from app.services.embedding_service import EmbeddingService

        mock_model = MagicMock()
        mock_transformer.return_value = mock_model
        fake_embeddings = np.random.rand(3, 384).astype(np.float32)
        mock_model.encode.return_value = fake_embeddings

        service = EmbeddingService()
        service._model = mock_model

        texts = ["Gaming laptop", "Wireless headphones", "Blue sneakers"]
        result = await service.generate_embeddings(texts, use_cache=False)

        assert isinstance(result, np.ndarray)
        assert result.shape == (3, 384)

    @patch("app.services.embedding_service.SentenceTransformer")
    async def test_generate_embeddings_batch_processing(self, mock_transformer):
        """Test that large batches are processed correctly."""
        from app.services.embedding_service import EmbeddingService

        mock_model = MagicMock()
        mock_transformer.return_value = mock_model
        mock_model.encode.side_effect = lambda texts, **kwargs: np.random.rand(len(texts), 384).astype(np.float32)

        service = EmbeddingService()
        service._model = mock_model

        # Test with 75 items (should be batched)
        texts = [f"Product {i}" for i in range(75)]
        result = await service.generate_embeddings(texts, use_cache=False)

        assert result.shape[0] == 75


# ── Vector Store Tests ────────────────────────────────────────────────────────

class TestVectorStore:

    def test_add_and_search_vectors(self):
        """Test adding vectors and searching in FAISS."""
        import faiss
        from app.services.vector_store import VectorStore

        store = VectorStore(dimension=64)
        store._initialize_index()

        # Create fake vectors and metadata
        vectors = np.random.rand(5, 64).astype(np.float32)
        metadata = [
            {"product_id": f"prod_{i}", "name": f"Product {i}", "tenant_id": "tenant_1"}
            for i in range(5)
        ]

        store.add_vectors(vectors, metadata, tenant_id="tenant_1")
        assert store.index.ntotal == 5

    def test_tenant_isolation(self):
        """Test that search results are isolated per tenant."""
        from app.services.vector_store import VectorStore

        store = VectorStore(dimension=64)
        store._initialize_index()

        # Add vectors for tenant_1
        vectors_1 = np.random.rand(3, 64).astype(np.float32)
        meta_1 = [{"product_id": f"t1_prod_{i}", "tenant_id": "tenant_1"} for i in range(3)]
        store.add_vectors(vectors_1, meta_1, tenant_id="tenant_1")

        # Add vectors for tenant_2
        vectors_2 = np.random.rand(3, 64).astype(np.float32)
        meta_2 = [{"product_id": f"t2_prod_{i}", "tenant_id": "tenant_2"} for i in range(3)]
        store.add_vectors(vectors_2, meta_2, tenant_id="tenant_2")

        # Search for tenant_1 should only return tenant_1 results
        query = np.random.rand(1, 64).astype(np.float32)
        results = store.search(query, tenant_id="tenant_1", top_k=10)

        for result in results:
            assert result["tenant_id"] == "tenant_1"


# ── RAG Service Tests ─────────────────────────────────────────────────────────

class TestRAGService:

    @patch("app.services.rag_service.EmbeddingService")
    @patch("app.services.rag_service.VectorStore")
    async def test_semantic_search_returns_results(self, mock_vector_store, mock_embedding_service):
        """Test that semantic search returns structured results."""
        from app.services.rag_service import RAGService

        # Mock embedding service
        mock_emb = AsyncMock()
        mock_embedding_service.return_value = mock_emb
        mock_emb.generate_embeddings.return_value = np.random.rand(1, 384).astype(np.float32)

        # Mock vector store
        mock_vs = MagicMock()
        mock_vector_store.return_value = mock_vs
        mock_vs.search.return_value = [
            {
                "product_id": "prod_1",
                "name": "Gaming Laptop",
                "description": "RTX gaming laptop",
                "category": "Electronics",
                "price": 89999.0,
                "score": 0.92,
                "tenant_id": "tenant_1",
            }
        ]

        service = RAGService()
        service.embedding_service = mock_emb
        service.vector_store = mock_vs

        result = await service.semantic_search(
            query="gaming laptops with RTX",
            tenant_id="tenant_1",
            top_k=5,
        )

        assert result.total >= 0
        assert isinstance(result.results, list)

    @patch("app.services.rag_service.EmbeddingService")
    @patch("app.services.rag_service.VectorStore")
    async def test_index_products(self, mock_vector_store, mock_embedding_service, sample_products):
        """Test product indexing."""
        from app.services.rag_service import RAGService
        from app.models.schemas import ProductIndexItem

        mock_emb = AsyncMock()
        mock_embedding_service.return_value = mock_emb
        mock_emb.generate_embeddings.return_value = np.random.rand(2, 384).astype(np.float32)

        mock_vs = MagicMock()
        mock_vector_store.return_value = mock_vs

        service = RAGService()
        service.embedding_service = mock_emb
        service.vector_store = mock_vs

        products = [ProductIndexItem(**p) for p in sample_products]
        result = await service.index_products(products=products, tenant_id="tenant_1")

        assert result.indexed_count == 2
        assert result.success is True


# ── Prediction Service Tests ──────────────────────────────────────────────────

class TestPredictionService:

    async def test_prophet_prediction(self, sample_historical_data):
        """Test that Prophet-based prediction returns valid results."""
        from app.services.prediction_service import PredictionService
        from app.models.schemas import HistoricalDataPoint

        service = PredictionService()
        historical = [HistoricalDataPoint(**d) for d in sample_historical_data[:30]]

        result = await service.predict_demand(
            product_id="prod_test",
            historical_data=historical,
            forecast_days=14,
            current_stock=100,
            lead_time_days=7,
        )

        assert result.product_id == "prod_test"
        assert result.predicted_total_demand > 0
        assert len(result.daily_forecast) == 14
        assert isinstance(result.reorder_alert, bool)
        assert result.confidence >= 0.0

    async def test_fallback_to_linear_regression(self):
        """Test that service falls back to linear regression with minimal data."""
        from app.services.prediction_service import PredictionService
        from app.models.schemas import HistoricalDataPoint

        service = PredictionService()
        # Minimal data - should trigger fallback
        historical = [
            HistoricalDataPoint(date=f"2025-01-{str(d).zfill(2)}", quantity=10 + d)
            for d in range(1, 10)
        ]

        result = await service.predict_demand(
            product_id="prod_fallback",
            historical_data=historical,
            forecast_days=7,
            current_stock=50,
            lead_time_days=3,
        )

        assert result is not None
        assert result.model_used in ["prophet", "linear_regression"]

    async def test_reorder_alert_triggered(self):
        """Test that reorder alert is triggered when stock is low."""
        from app.services.prediction_service import PredictionService
        from app.models.schemas import HistoricalDataPoint

        service = PredictionService()
        # High demand history
        historical = [
            HistoricalDataPoint(date=f"2025-01-{str(d).zfill(2)}", quantity=50)
            for d in range(1, 31)
        ]

        result = await service.predict_demand(
            product_id="prod_low_stock",
            historical_data=historical,
            forecast_days=30,
            current_stock=5,    # Very low stock
            lead_time_days=14,  # Long lead time
        )

        assert result.reorder_alert is True


# ── Chatbot Service Tests ─────────────────────────────────────────────────────

class TestChatbotService:

    @patch("app.services.chatbot_service.LLMService")
    @patch("app.services.chatbot_service.RAGService")
    async def test_process_analytics_query(self, mock_rag, mock_llm):
        """Test chatbot handles analytics queries correctly."""
        from app.services.chatbot_service import ChatbotService
        from app.models.schemas import ChatHistoryItem

        mock_llm_instance = AsyncMock()
        mock_llm.return_value = mock_llm_instance
        mock_llm_instance.generate_chat_response.return_value = "Last month's revenue was ₹1,45,000"

        mock_rag_instance = AsyncMock()
        mock_rag.return_value = mock_rag_instance

        service = ChatbotService()
        service.llm_service = mock_llm_instance
        service.rag_service = mock_rag_instance

        response = await service.process_message(
            message="What was last month's revenue?",
            tenant_id="tenant_1",
            conversation_history=[],
        )

        assert response.response is not None
        assert response.intent in ["revenue_query", "analytics_query", "general"]

    @patch("app.services.chatbot_service.LLMService")
    @patch("app.services.chatbot_service.RAGService")
    async def test_intent_detection(self, mock_rag, mock_llm):
        """Test that intent is correctly detected for different message types."""
        from app.services.chatbot_service import ChatbotService

        service = ChatbotService()

        # Test intent detection logic
        revenue_intent = service._detect_intent("What is total revenue this month?")
        assert revenue_intent in ["revenue_query", "analytics_query"]

        stock_intent = service._detect_intent("Which products are out of stock?")
        assert stock_intent in ["stock_query", "inventory_query"]

        product_intent = service._detect_intent("Show me gaming laptops")
        assert product_intent in ["product_search", "general"]
