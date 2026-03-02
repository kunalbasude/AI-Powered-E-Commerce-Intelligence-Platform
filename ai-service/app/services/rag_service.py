"""RAG Service - Retrieval-Augmented Generation for semantic product search."""

import logging
import time

from app.services.embedding_service import embedding_service
from app.services.vector_store import VectorStore

logger = logging.getLogger(__name__)


class RAGService:
    def __init__(self, vector_store: VectorStore):
        self.vector_store = vector_store
        self.embedding = embedding_service

    def index_products(self, products: list[dict], tenant_id: int) -> dict:
        """Generate embeddings and index products for a tenant."""
        if not products:
            return {"status": "no_products", "count": 0}

        # Delete existing vectors for this tenant
        self.vector_store.delete_tenant_vectors(tenant_id)

        # Generate text for each product
        texts = [self.embedding.format_product_text(p) for p in products]

        # Generate embeddings
        vectors = self.embedding.generate_embeddings(texts)

        # Add metadata
        metadata_list = [
            {
                "id": p.get("id", i),
                "name": p.get("name", ""),
                "description": p.get("description", "")[:500],
                "category": p.get("category", ""),
                "price": p.get("price", 0),
                "tags": p.get("tags", ""),
            }
            for i, p in enumerate(products)
        ]

        # Store in FAISS
        ids = self.vector_store.add_vectors(vectors, metadata_list, tenant_id)

        logger.info(f"Indexed {len(products)} products for tenant {tenant_id}")
        return {"status": "indexed", "count": len(ids)}

    def semantic_search(
        self,
        query: str,
        tenant_id: int,
        top_k: int = 10,
        filters: dict = None,
    ) -> dict:
        """Perform semantic search over indexed products."""
        start_time = time.time()

        # Generate query embedding
        query_vector = self.embedding.generate_single_embedding(query)

        # Search FAISS
        results = self.vector_store.search(query_vector, tenant_id, top_k, filters)

        elapsed_ms = int((time.time() - start_time) * 1000)

        return {
            "results": results,
            "query": query,
            "total": len(results),
            "response_time_ms": elapsed_ms,
        }

    def get_context_for_chat(self, query: str, tenant_id: int, top_k: int = 5) -> str:
        """Get relevant product context for chatbot responses."""
        results = self.semantic_search(query, tenant_id, top_k)

        if not results.get("results"):
            return "No relevant products found in the catalog."

        context_parts = []
        for r in results["results"]:
            context_parts.append(
                f"- {r['name']} (${r.get('price', 'N/A')}): {r.get('description', 'No description')}"
            )

        return "Relevant products:\n" + "\n".join(context_parts)
