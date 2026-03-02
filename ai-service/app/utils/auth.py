"""
JWT authentication utilities for verifying tokens issued by the Laravel backend.
"""
from typing import Optional
from fastapi import Depends, HTTPException, status
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from jose import JWTError, jwt
from pydantic import BaseModel

from app.config import get_settings
from app.utils.logger import get_logger

logger = get_logger(__name__)
settings = get_settings()

security = HTTPBearer()


class TokenPayload(BaseModel):
    """JWT token payload structure matching Laravel JWT claims."""
    sub: str                       # User ID
    tenant_id: Optional[int] = None
    role: Optional[str] = None
    iss: Optional[str] = None
    exp: Optional[int] = None
    iat: Optional[int] = None


def verify_token(token: str) -> TokenPayload:
    """
    Verify and decode a JWT token from the Laravel backend.

    Args:
        token: Raw JWT token string

    Returns:
        Decoded TokenPayload

    Raises:
        HTTPException 401 if token is invalid or expired
    """
    credentials_exception = HTTPException(
        status_code=status.HTTP_401_UNAUTHORIZED,
        detail="Could not validate credentials",
        headers={"WWW-Authenticate": "Bearer"},
    )

    try:
        payload = jwt.decode(
            token,
            settings.JWT_SECRET,
            algorithms=["HS256"],
            options={"verify_aud": False},
        )
        user_id: Optional[str] = payload.get("sub")
        if user_id is None:
            raise credentials_exception

        return TokenPayload(
            sub=str(user_id),
            tenant_id=payload.get("tenant_id"),
            role=payload.get("role"),
            iss=payload.get("iss"),
            exp=payload.get("exp"),
            iat=payload.get("iat"),
        )

    except JWTError as exc:
        logger.warning("JWT verification failed", extra={"error": str(exc)})
        raise credentials_exception


async def get_current_user(
    credentials: HTTPAuthorizationCredentials = Depends(security),
) -> TokenPayload:
    """
    FastAPI dependency: extract and verify JWT from Authorization header.

    Returns:
        Decoded TokenPayload for the authenticated user
    """
    return verify_token(credentials.credentials)


async def get_current_tenant_id(
    current_user: TokenPayload = Depends(get_current_user),
) -> int:
    """
    FastAPI dependency: extract tenant_id from verified JWT.

    Returns:
        Tenant ID integer

    Raises:
        HTTPException 403 if tenant_id not present in token
    """
    if current_user.tenant_id is None:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Tenant context not found in token",
        )
    return current_user.tenant_id


def require_role(*roles: str):
    """
    FastAPI dependency factory: enforce role-based access.

    Usage:
        @router.get("/admin", dependencies=[Depends(require_role("admin"))])
    """
    async def _check_role(
        current_user: TokenPayload = Depends(get_current_user),
    ) -> TokenPayload:
        if current_user.role not in roles:
            raise HTTPException(
                status_code=status.HTTP_403_FORBIDDEN,
                detail=f"Role '{current_user.role}' not permitted. Required: {list(roles)}",
            )
        return current_user

    return _check_role
