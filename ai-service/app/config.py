from pydantic_settings import BaseSettings
from typing import Optional


class Settings(BaseSettings):
    # API Keys
    openai_api_key: str = ""
    anthropic_api_key: str = ""
    ai_service_api_key: str = ""

    # Redis
    redis_url: str = "redis://localhost:6379/2"

    # FAISS
    faiss_index_path: str = "./data/faiss_index"

    # Models
    model_name: str = "gpt-4"
    embedding_model: str = "all-MiniLM-L6-v2"

    # JWT
    jwt_secret: str = "your-jwt-secret"
    jwt_algorithm: str = "HS256"

    # CORS
    allowed_origins: str = "http://localhost:8000,http://localhost:3000"

    # Logging
    log_level: str = "info"

    # Rate Limiting
    rate_limit_per_minute: int = 60

    class Config:
        env_file = ".env"
        env_file_encoding = "utf-8"


settings = Settings()
