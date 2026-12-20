#!/bin/bash
# Starts SPRS: the prediction service, the nightly scheduler and the website, then opens the browser.
cd "$(dirname "$0")/.." || exit 1
ROOT="$(pwd)"
xattr -dr com.apple.quarantine "$ROOT" 2>/dev/null
PY="$ROOT/runtime/python/bin/python3.12"
PHP="$ROOT/runtime/php/php"
chmod +x "$PY" "$PHP" 2>/dev/null
export PHPRC="$ROOT/runtime/php"
export DYLD_LIBRARY_PATH="$ROOT/runtime/python/lib/python3.12/site-packages/sklearn/.dylibs"

# First start from a fresh copy: create the settings file with new private keys.
if [ ! -f "$ROOT/app/web/.env" ]; then
  echo "First start: creating the settings file..."
  cp "$ROOT/app/web/.env.portable" "$ROOT/app/web/.env" || { echo "Settings template missing."; read -r -p "Press Enter to close."; exit 1; }
  ( cd "$ROOT/app/web" && "$PHP" artisan key:generate --force >/dev/null ) || { echo "Could not create the app key."; read -r -p "Press Enter to close."; exit 1; }
  K="$(LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c 40)"
  sed -i '' "s/^SPRS_API_KEY=.*/SPRS_API_KEY=$K/" "$ROOT/app/web/.env"
fi

# stop anything left running from an earlier start
pkill -f "$ROOT/runtime" 2>/dev/null; sleep 1

fail() { echo; echo "Something went wrong. Take a photo of this window and send it."; read -r -p "Press Enter to close."; exit 1; }

echo "Starting the prediction service (the first start can take up to a minute)..."
"$PY" "$ROOT/app/ml/service/app.py" > "$ROOT/service.log" 2>&1 &
SVC=$!
for i in $(seq 1 150); do
  curl -s -o /dev/null -m 2 http://127.0.0.1:5001/health && break
  if ! kill -0 $SVC 2>/dev/null || [ "$i" = 150 ]; then
    echo "The prediction service did not start. Its messages:"; cat "$ROOT/service.log"; fail
  fi
  sleep 1
done
echo "Prediction service ready."

cd "$ROOT/app/web" || fail
if [ ! -f database/database.sqlite ]; then
  echo "First start: building the demo data with today's dates..."
  touch database/database.sqlite
  "$PHP" artisan sprs:demo-reset --force || fail
else
  "$PHP" artisan sprs:demo-setup || fail
fi
"$PHP" artisan schedule:work > "$ROOT/scheduler.log" 2>&1 &

cleanup() { pkill -f "$ROOT/runtime" 2>/dev/null; }
trap cleanup EXIT INT TERM
(sleep 4; open "http://localhost:8000") &
echo
echo " SPRS is running at http://localhost:8000"
echo " Keep this window open while you use it. To stop SPRS, close this window."
echo
"$PHP" artisan serve --host=127.0.0.1 --port=8000
