#!/usr/bin/env bash
# One-time setup on macOS or Linux.
#   ./scripts/setup.sh          uses MySQL (edit web/.env first, see docs/setup-mac.md)
#   ./scripts/setup.sh sqlite   uses a local SQLite file, no MySQL needed
set -e
cd "$(dirname "$0")/.."
ROOT="$(pwd)"

for cmd in php composer; do
  command -v "$cmd" >/dev/null || { echo "Missing: $cmd. See docs/setup-mac.md."; exit 1; }
done

# macOS ships an old python3, so prefer a newer one from Homebrew when it is there.
PY=""
for c in python3.13 python3.12 python3.11 python3; do
  if command -v "$c" >/dev/null && "$c" -c 'import sys; sys.exit(0 if sys.version_info >= (3, 11) else 1)'; then PY="$c"; break; fi
done
[ -n "$PY" ] || { echo "Python 3.11 or newer is needed. Run: brew install python@3.12"; exit 1; }
echo "Using $($PY --version)"

echo "1/4 Installing PHP packages"
cd "$ROOT/web"
composer install --no-interaction --prefer-dist
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force

if [ "$1" = "sqlite" ]; then
  echo "Using SQLite"
  sed -i.bak -e 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' -e 's/^DB_HOST=/# DB_HOST=/' -e 's/^DB_PORT=/# DB_PORT=/' \
    -e 's/^DB_DATABASE=/# DB_DATABASE=/' -e 's/^DB_USERNAME=/# DB_USERNAME=/' -e 's/^DB_PASSWORD=/# DB_PASSWORD=/' .env && rm -f .env.bak
  touch database/database.sqlite
fi

echo "2/4 Creating the Python environment"
cd "$ROOT"
"$PY" -m venv ml/.venv
ml/.venv/bin/pip install --upgrade pip >/dev/null
ml/.venv/bin/pip install -r ml/requirements.txt

echo "3/4 Creating the database tables and demo data"
cd "$ROOT/web"
php artisan migrate:fresh --seed --force

echo "4/4 Done. Start the platform with: ./scripts/start.sh"
