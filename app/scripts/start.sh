#!/usr/bin/env bash
# Starts the prediction service and the website. Press Ctrl+C to stop both.
set -e
cd "$(dirname "$0")/.."
ROOT="$(pwd)"

"$ROOT/ml/.venv/bin/python" "$ROOT/ml/service/app.py" &
SERVICE=$!
trap 'kill $SERVICE 2>/dev/null' EXIT

echo "Waiting for the prediction service"
for i in $(seq 1 120); do
  curl -s http://127.0.0.1:5001/health >/dev/null 2>&1 && break
  sleep 1
done

cd "$ROOT/web"
php artisan sprs:demo-setup || true
echo "Open http://localhost:8000 in your browser."
php artisan serve --port=8000
