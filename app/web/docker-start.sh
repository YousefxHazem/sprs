#!/bin/sh
# Container start for the SPRS website.
set -e
cd /app/web
if [ ! -f .env ]; then cp .env.portable .env; php artisan key:generate --force >/dev/null; fi
# "php artisan serve" does not pass every environment variable on, so write these into .env.
setenv() { grep -v "^$1=" .env > .env.tmp || true; echo "$1=$2" >> .env.tmp; mv .env.tmp .env; }
setenv DB_CONNECTION sqlite
setenv DB_DATABASE "$DB_DATABASE"
setenv SPRS_SERVICE_URL "$SPRS_SERVICE_URL"
setenv SPRS_API_KEY "$SPRS_API_KEY"
mkdir -p "$(dirname "$DB_DATABASE")"
echo "Waiting for the prediction service at $SPRS_SERVICE_URL ..."
php -r '$u=getenv("SPRS_SERVICE_URL")."/health"; for($i=0;$i<120;$i++){ if(@file_get_contents($u)!==false) exit(0); sleep(1);} exit(1);'
if [ ! -f "$DB_DATABASE" ]; then
  touch "$DB_DATABASE"
  php artisan sprs:demo-reset --force
else
  php artisan sprs:demo-setup
fi
php artisan schedule:work > /tmp/scheduler.log 2>&1 &
exec php artisan serve --host=0.0.0.0 --port=8000
