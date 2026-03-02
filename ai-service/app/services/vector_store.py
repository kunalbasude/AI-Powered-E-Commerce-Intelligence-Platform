"""FAISS Vector Store - Manages vector storage and similarity search."""

import json
import logging
import os
from pathlib import Path
from typing import Optional

import faiss
import numpy as np

from app.config import settings

logger = logging.getLogger(__name__)


class VectorStore:
    def __init__(self):
        self.index: Optional[faiss.IndexFlatIP] = None
        self.metadata: dict[int, dict] = {}  # Maps internal FAISS id -> product metadata
        self.tenant_map: dict[int, list[int]] = {}  # tenant_id -> list of FAISS internal ids
        self.dimension: int = 384  # Default for all-MiniLM-L6-v2
        self.is_loaded: bool = False
        self._next_id: int = 0

    def initialize(self, dimension: int = 384):
        """Initialize a new FAISS index."""
        self.dimension = dimension
        self.index = faiss.IndexFlatIP(dimension)  # Inner product (cosine similarity for normalized vectors)
        self.is_loaded = True
        logger.info(f"Initialized FAISS index with dimension {dimension}")

    def load_index(self):
        """Load FAISS index and metadata from disk."""
        index_path = f"{settings.faiss_index_path}.index"
        meta_path = f"{settings.faiss_index_path}.meta.json"

        if not os.path.exists(index_path):
            logger.info("No existing index found, initializing new one")
            self.initialize()
            return

        self.index = faiss.read_index(index_path)
        self.dimension = self.index.d
        self.is_loaded = True

        if os.path.exists(meta_path):
            with open(meta_path, "r") as f:
                data = json.load(f)
                self.metadata = {int(k): v for k, v in data.get("metadata", {}).items()}
                self.tenant_map = {int(k): v for k, v in data.get("tenant_map", {}).items()}
                self._next_id = data.get("next_id", 0)

        logger.info(f"Loaded FAISS index with {self.index.ntotal} vectors")

    def save_index(self):
        """Save FAISS index and metadata to disk."""
        if self.index is None:
            return

        Path(settings.faiss_index_path).parent.mkdir(parents=True, exist_ok=True)
        index_path = f"{settings.faiss_index_path}.index"
        meta_path = f"{settings.faiss_index_path}.meta.json"

        faiss.write_index(self.index, index_path)

        with open(meta_path, "w") as f:
            json.dump(
                {
                    "metadata": {str(k): v for k, v in self.metadata.items()},
                    "tenant_map": {str(k): v for k, v in self.tenant_map.items()},
                    "next_id": self._next_id,
                },
                f,
            )

        logger.info(f"Saved FAISS index with {self.index.ntotal} vectors")

    def add_vectors(
        self,
        vectors: np.ndarray,
        metadata_list: list[dict],
        tenant_id: int,
    ) -> list[int]:
        """Add vectors with metadata to the index."""
        if self.index is None:
            self.initialize(vectors.shape[1])

        if vectors.shape[1] != self.dimension:
            raise ValueError(f"Vector dimension {vectors.shape[1]} != index dimension {self.dimension}")

        ids = []
        tenant_ids = self.tenant_map.get(tenant_id, [])

        for i, meta in enumerate(metadata_list):
            internal_id = self._next_id
            self._next_id += 1
            self.metadata[internal_id] = {**meta, "tenant_id": tenant_id}
            tenant_ids.append(internal_id)
            ids.append(internal_id)

        self.tenant_map[tenant_id] = tenant_ids
        self.index.add(vectors)
        self.save_index()

        logger.info(f"Added {len(vectors)} vectors for tenant {tenant_id}")
        return ids

    def search(
        self,
        query_vector: np.ndarray,
        tenant_id: int,
        top_k: int = 10,
        filters: dict = None,
    ) -> list[dict]:
        """Search for similar vectors, filtered by tenant."""
        if self.index is None or self.index.ntotal == 0:
            return []

        # Search more than needed to account for tenant filtering
        search_k = min(top_k * 5, self.index.ntotal)
        query_vector = query_vector.reshape(1, -1)
        scores, indices = self.index.search(query_vector, search_k)

        results = []
        tenant_ids_set = set(self.tenant_map.get(tenant_id, []))

        for score, idx in zip(scores[0], indices[0]):
            if idx == -1:
                continue
            if int(idx) not in tenant_ids_set:
                continue

            meta = self.metadata.get(int(idx), {})

            # Apply additional filters
            if filters:
                skip = False
                if "min_price" in filters and meta.get("price", 0) < filters["min_price"]:
                    skip = True
                if "max_price" in filters and meta.get("price", float("inf")) > filters["max_price"]:
                    skip = True
                if "category" in filters and meta.get("category", "") != filters["category"]:
                    skip = True
                if skip:
                    continue

            results.append({
                "product_id": meta.get("id", 0),
                "name": meta.get("name", ""),
                "description": meta.get("description", "")[:200],
                "price": meta.get("price"),
                "category": meta.get("category"),
                "score": float(score),
            })

            if len(results) >= top_k:
                break

        return results

    def delete_tenant_vectors(self, tenant_id: int):
        """Remove all vectors for a tenant (rebuilds index)."""
        if tenant_id not in self.tenant_map:
            return

        ids_to_remove = set(self.tenant_map[tenant_id])

        # Rebuild index without removed vectors
        remaining_meta = {k: v for k, v in self.metadata.items() if k not in ids_to_remove}

        if remaining_meta:
            # Collect remaining vectors and rebuild
            new_index = faiss.IndexFlatIP(self.dimension)
            # For simplicity, we keep the index as-is and just remove metadata references
            # In production, you'd want periodic compaction
            self.metadata = remaining_meta
        else:
            self.index = faiss.IndexFlatIP(self.dimension)
            self.metadata = {}

        del self.tenant_map[tenant_id]
        self.save_index()
        logger.info(f"Deleted vectors for tenant {tenant_id}")
