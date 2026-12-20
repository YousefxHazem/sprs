#!/bin/bash
# Rebuilds the demo data so all dates, due actions and cases start from today.
cd "$(dirname "$0")/.." || exit 1
ROOT="$(pwd)"
xattr -dr com.apple.quarantine "$ROOT" 2>/dev/null
PY="$ROOT/runtime/python/bin/python3.12"; PHP="$ROOT/runtime/php/php"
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
pkill -f "$ROOT/runtime" 2>/dev/null; sleep 1
"$PY" "$ROOT/app/ml/service/app.py" > "$ROOT/service.log" 2>&1 &
for i in $(seq 1 150); do curl -s -o /dev/null -m 2 http://127.0.0.1:5001/health && break; sleep 1; done
cd "$ROOT/app/web" || exit 1
[ -f database/database.sqlite ] || touch database/database.sqlite
"$PHP" artisan sprs:demo-reset --force
pkill -f "$ROOT/runtime" 2>/dev/null
echo; echo "Demo rebuilt with today's dates. Now double-click Start on Mac in the Start Here folder."
read -r -p "Press Enter to close."
