"""Demand Prediction Service - Time series forecasting for inventory."""

import logging
from datetime import datetime, timedelta

import numpy as np
import pandas as pd
from sklearn.linear_model import LinearRegression

logger = logging.getLogger(__name__)


class PredictionService:

    async def predict_demand(
        self,
        product_id: int,
        historical_data: list[dict],
        forecast_days: int = 30,
    ) -> dict:
        """Predict future demand using time series analysis."""
        if len(historical_data) < 7:
            return {
                "product_id": product_id,
                "error": "Insufficient data. Need at least 7 data points.",
                "predicted_demand": 0,
                "confidence": 0.0,
                "daily_forecast": [],
                "reorder_point": 0,
                "reorder_alert": False,
            }

        try:
            return await self._prophet_forecast(product_id, historical_data, forecast_days)
        except Exception as e:
            logger.warning(f"Prophet failed, falling back to regression: {e}")
            return self._regression_forecast(product_id, historical_data, forecast_days)

    async def _prophet_forecast(
        self, product_id: int, historical_data: list[dict], forecast_days: int
    ) -> dict:
        """Forecast using Facebook Prophet."""
        try:
            from prophet import Prophet

            df = pd.DataFrame(historical_data)
            df.columns = ["ds", "y"] if len(df.columns) == 2 else df.columns
            if "ds" not in df.columns:
                df = df.rename(columns={"date": "ds", "quantity": "y"})

            df["ds"] = pd.to_datetime(df["ds"])
            df["y"] = pd.to_numeric(df["y"], errors="coerce").fillna(0)

            model = Prophet(
                daily_seasonality=False,
                weekly_seasonality=True,
                yearly_seasonality=len(df) > 365,
                changepoint_prior_scale=0.05,
            )
            model.fit(df)

            future = model.make_future_dataframe(periods=forecast_days)
            forecast = model.predict(future)

            # Extract forecast for future dates
            future_forecast = forecast.tail(forecast_days)
            daily_forecast = [
                {
                    "date": row["ds"].strftime("%Y-%m-%d"),
                    "predicted": max(0, round(row["yhat"])),
                    "lower": max(0, round(row["yhat_lower"])),
                    "upper": max(0, round(row["yhat_upper"])),
                }
                for _, row in future_forecast.iterrows()
            ]

            total_predicted = sum(d["predicted"] for d in daily_forecast)
            avg_daily = total_predicted / forecast_days if forecast_days > 0 else 0

            # Calculate confidence from prediction intervals
            avg_width = np.mean([d["upper"] - d["lower"] for d in daily_forecast])
            confidence = max(0.0, min(1.0, 1.0 - (avg_width / (avg_daily + 1)) * 0.1))

            # Reorder calculations
            lead_time_days = 7
            safety_stock = int(avg_daily * 3)
            reorder_point = int(avg_daily * lead_time_days + safety_stock)

            current_stock = historical_data[-1].get("quantity", 0) if historical_data else 0
            days_until_reorder = max(0, int((current_stock - reorder_point) / max(avg_daily, 1)))
            next_reorder = (datetime.now() + timedelta(days=days_until_reorder)).strftime("%Y-%m-%d")

            return {
                "product_id": product_id,
                "predicted_demand": total_predicted,
                "confidence": round(confidence, 2),
                "daily_forecast": daily_forecast,
                "reorder_point": reorder_point,
                "reorder_alert": current_stock <= reorder_point,
                "next_reorder_date": next_reorder,
                "method": "prophet",
            }
        except ImportError:
            raise Exception("Prophet not available")

    def _regression_forecast(
        self, product_id: int, historical_data: list[dict], forecast_days: int
    ) -> dict:
        """Fallback: Linear regression forecast."""
        df = pd.DataFrame(historical_data)
        if "date" in df.columns:
            df = df.rename(columns={"date": "ds", "quantity": "y"})

        df["ds"] = pd.to_datetime(df["ds"])
        df["y"] = pd.to_numeric(df["y"], errors="coerce").fillna(0)
        df = df.sort_values("ds")

        # Create numeric feature (days since start)
        df["day_num"] = (df["ds"] - df["ds"].min()).dt.days
        X = df[["day_num"]].values
        y = df["y"].values

        model = LinearRegression()
        model.fit(X, y)

        # Predict future
        last_day = df["day_num"].max()
        future_days = np.arange(last_day + 1, last_day + forecast_days + 1).reshape(-1, 1)
        predictions = model.predict(future_days)
        predictions = np.maximum(predictions, 0).astype(int)

        start_date = df["ds"].max() + timedelta(days=1)
        daily_forecast = [
            {
                "date": (start_date + timedelta(days=i)).strftime("%Y-%m-%d"),
                "predicted": int(predictions[i]),
                "lower": max(0, int(predictions[i] * 0.8)),
                "upper": int(predictions[i] * 1.2),
            }
            for i in range(forecast_days)
        ]

        total_predicted = int(predictions.sum())
        avg_daily = total_predicted / forecast_days if forecast_days > 0 else 0

        r_squared = model.score(X, y)
        reorder_point = int(avg_daily * 7 + avg_daily * 3)

        return {
            "product_id": product_id,
            "predicted_demand": total_predicted,
            "confidence": round(max(0, r_squared), 2),
            "daily_forecast": daily_forecast,
            "reorder_point": reorder_point,
            "reorder_alert": True,
            "next_reorder_date": start_date.strftime("%Y-%m-%d"),
            "method": "linear_regression",
        }


prediction_service = PredictionService()
