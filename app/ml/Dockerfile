# SPRS prediction service: the XGBoost model and SHAP explanations behind a small Flask API.
FROM python:3.12-slim
ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1 SPRS_HOST=0.0.0.0 SPRS_PORT=5001
WORKDIR /app/ml
COPY requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt
COPY . ./
EXPOSE 5001
CMD ["python", "service/app.py"]
