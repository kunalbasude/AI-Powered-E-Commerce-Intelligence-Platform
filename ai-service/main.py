"""
AI-Powered E-Commerce Intelligence - AI Microservice
FastAPI application for AI features: descriptions, search, predictions, chatbot
"""

from contextlib import asynccontextmanager
from datetime import datetime, timezone
import time

from fastapi import FastAPI, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse

from app.config import get_settings
from app.models.schemas import HealthResponse
from app.routers import chat, description, embeddings, prediction, search
from app.services.vector_store import VectorStore
from app.utils.logger import configure_logging, get_logger

settings = get_settings()
configure_logging(settings.LOG_LEVEL)
logger = get_logger(__name__)

# Global vector store instance
vector_store = VectorStore()


@asynccontextmanager
async def lifespan(app: FastAPI):
    """Startup and shutdown events."""
    logger.info("Starting AI microservice...")
    try:
        vector_store.load_index()
        logger.info("FAISS index loaded successfully")
    except Exception as e:
        logger.warning(f"No existing FAISS index found, will create on first use: {e}")

    app.state.vector_store = vector_store
    yield

    logger.info("Shutting down AI microservice...")
    try:
        vector_store.save_index()
        logger.info("FAISS index saved")
    except Exception as exc:
        logger.error(f"Failed to save FAISS index: {exc}")


app = FastAPI(
    title="E-Commerce Intelligence AI Service",
    description=(
        "AI microservice providing: product description generation, "
        "RAG-based semantic search, demand prediction, and AI chatbot."
    ),
    version="1.0.0",
    docs_url="/docs",
    redoc_url="/redoc",
    lifespan=lifespan,
)

# CORS
allowed_origins = [o.strip() for o in settings.ALLOWED_ORIGINS.split(",") if o.strip()]
app.add_middleware(
    CORSMiddleware,
    allow_origins=allowed_origins,
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


# Request timing middleware
@app.middleware("http")
async def add_process_time_header(request: Request, call_next):
    start = time.time()
    response = await call_next(request)
    duration_ms = round((time.time() - start) * 1000, 2)
    response.headers["X-Process-Time-Ms"] = str(duration_ms)
    return response


# Global exception handler
@app.exception_handler(Exception)
async def global_exception_handler(request: Request, exc: Exception):
    logger.error(f"Unhandled exception on {request.url}: {exc}", exc_info=True)
    return JSONResponse(
        status_code=500,
        content={"error": "Internal server error", "detail": str(exc)},
    )


# Health check
@app.get("/health", response_model=HealthResponse, tags=["Health"])
async def health_check():
    """Service health check endpoint."""
    return HealthResponse(
        status="healthy",
        version="1.0.0",
        faiss_loaded=vector_store.is_loaded,
        redis_connected=True,
        timestamp=datetime.now(timezone.utc).isoformat(),
    )


@app.get("/", tags=["Health"])
async def root():
    """Root endpoint."""
    return {"service": "AI Intelligence Service", "version": "1.0.0", "status": "running"}


# Include routers (prefix already set in each router)
app.include_router(description.router, prefix="/api/v1")
app.include_router(search.router, prefix="/api/v1")
app.include_router(prediction.router, prefix="/api/v1")
app.include_router(chat.router, prefix="/api/v1")
app.include_router(embeddings.router, prefix="/api/v1")


if __name__ == "__main__":
    import uvicorn
    uvicorn.run(
        "main:app",
        host="0.0.0.0",
        port=8001,
        reload=settings.DEBUG,
        log_config=None,  # Use our custom logger
    )
