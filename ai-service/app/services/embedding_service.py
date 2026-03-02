"""Embedding Service - Generate text embeddings using sentence-transformers."""

import logging
from typing import Optional

import numpy as np
from sentence_transformers import SentenceTransformer

from app.config import settings

logger = logging.getLogger(__name__)


class EmbeddingService:
    _instance: Optional["EmbeddingService"] = None
    _model: Optional[SentenceTransformer] = None

    def __new__(cls):
        if cls._instance is None:
            cls._instance = super().__new__(cls)
        return cls._instance

    def __init__(self):
        if self._model is None:
            logger.info(f"Loading embedding model: {settings.embedding_model}")
            self._model = SentenceTransformer(settings.embedding_model)
            self.dimension = self._model.get_sentence_embedding_dimension()
            logger.info(f"Model loaded. Embedding dimension: {self.dimension}")

    def generate_embeddings(self, texts: list[str]) -> np.ndarray:
        """Generate embeddings for a list of texts."""
        if not texts:
            return np.array([])

        embeddings = self._model.encode(
            texts,
            batch_size=32,
            show_progress_bar=False,
            normalize_embeddings=True,
        )
        return np.array(embeddings, dtype=np.float32)

    def generate_single_embedding(self, text: str) -> np.ndarray:
        """Generate embedding for a single text."""
        embedding = self._model.encode(
            [text],
            normalize_embeddings=True,
        )
        return np.array(embedding[0], dtype=np.float32)

    def format_product_text(self, product: dict) -> str:
        """Format product data into text for embedding."""
        parts = [
            product.get("name", ""),
            product.get("description", ""),
            f"Category: {product.get('category', '')}",
            f"Price: ${product.get('price', 0):.2f}" if product.get("price") else "",
            f"Tags: {product.get('tags', '')}",
        ]
        return " ".join(p for p in parts if p)


embedding_service = EmbeddingService()
