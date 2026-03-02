"""
Demand prediction endpoints using Prophet / ML models.
"""
from fastapi import APIRouter, Depends
from typing import List

from app.models.schemas import (
    DemandPredictionRequest,
    DemandPredictionResponse,
    BulkPredictionRequest,
    BulkPredictionResponse,
)
from app.services.prediction_service import PredictionService
from app.utils.auth import get_current_user, get_current_tenant_id, TokenPayload
from app.utils.rate_limiter import get_rate_limiter, RateLimiter
from app.utils.logger import get_logger

logger = get_logger(__name__)

router = APIRouter(prefix="/ai", tags=["Demand Prediction"])


@router.post(
    "/predict-demand",
    response_model=DemandPredictionResponse,
    summary="Predict product demand",
    description=(
        "Forecast future demand for a single product using historical sales data. "
        "Uses Facebook Prophet for time-series forecasting with linear regression fallback."
    ),
)
async def predict_demand(
    request: DemandPredictionRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> DemandPredictionResponse:
    """
    Predict inventory demand for a product.

    Provide at least 30 days of historical sales data for accurate predictions.
    Returns:
    - Daily forecast values for requested period
    - 80% and 95% confidence intervals
    - Reorder point recommendation
    - Reorder alert flag
    - Seasonal trend decomposition
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "predict-demand")

    prediction_service = PredictionService()
    result = await prediction_service.predict_demand(
        product_id=request.product_id,
        historical_data=request.historical_data,
        forecast_days=request.forecast_days,
        current_stock=request.current_stock,
        lead_time_days=request.lead_time_days,
    )

    logger.info(
        "Demand prediction generated",
        extra={
            "tenant_id": tenant_id,
            "product_id": request.product_id,
            "forecast_days": request.forecast_days,
            "model": result.model_used,
        },
    )

    return result


@router.post(
    "/predict-demand/bulk",
    response_model=BulkPredictionResponse,
    summary="Bulk predict demand for multiple products",
    description="Generate demand forecasts for up to 50 products in a single request.",
)
async def predict_demand_bulk(
    request: BulkPredictionRequest,
    current_user: TokenPayload = Depends(get_current_user),
    tenant_id: int = Depends(get_current_tenant_id),
    rate_limiter: RateLimiter = Depends(get_rate_limiter),
) -> BulkPredictionResponse:
    """
    Bulk demand prediction for multiple products.

    Ideal for generating inventory reports and identifying products
    that need restocking before a seasonal period.
    """
    await rate_limiter.check_tenant_limit(str(tenant_id), "predict-demand")

    prediction_service = PredictionService()
    results = []
    reorder_alerts = []

    for item in request.products[:50]:  # max 50
        try:
            pred = await prediction_service.predict_demand(
                product_id=item.product_id,
                historical_data=item.historical_data,
                forecast_days=item.forecast_days,
                current_stock=item.current_stock,
                lead_time_days=item.lead_time_days,
            )
            results.append({
                "product_id": item.product_id,
                "success": True,
                "data": pred,
            })
            if pred.reorder_alert:
                reorder_alerts.append({
                    "product_id": item.product_id,
                    "reorder_point": pred.reorder_point,
                    "days_until_stockout": pred.days_until_stockout,
                })
        except Exception as exc:
            logger.error(
                "Bulk prediction failed",
                extra={"product_id": item.product_id, "error": str(exc)},
            )
            results.append({
                "product_id": item.product_id,
                "success": False,
                "error": str(exc),
            })

    logger.info(
        "Bulk predictions generated",
        extra={
            "tenant_id": tenant_id,
            "count": len(results),
            "alerts": len(reorder_alerts),
        },
    )

    return BulkPredictionResponse(
        results=results,
        total_processed=len(results),
        reorder_alerts=reorder_alerts,
    )
