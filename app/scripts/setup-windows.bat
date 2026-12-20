@echo off
REM One-time setup on Windows.
REM   scripts\setup-windows.bat          uses MySQL (edit web\.env first, see docs\setup-windows.md)
REM   scripts\setup-windows.bat sqlite   uses a local SQLite file, no MySQL needed
setlocal
cd /d "%~dp0.."
set ROOT=%cd%

where php >nul 2>nul || (echo Missing: php. See docs\setup-windows.md & exit /b 1)
where composer >nul 2>nul || (echo Missing: composer. See docs\setup-windows.md & exit /b 1)
where python >nul 2>nul || (echo Missing: python. See docs\setup-windows.md & exit /b 1)

echo 1/4 Installing PHP packages
cd /d "%ROOT%\web"
call composer install --no-interaction --prefer-dist || exit /b 1
if not exist .env copy .env.example .env >nul
findstr /b /c:"APP_KEY=base64" .env >nul || php artisan key:generate --force

if /i "%1"=="sqlite" (
  echo Using SQLite
  powershell -NoProfile -Command "(Get-Content .env) -replace '^DB_CONNECTION=.*','DB_CONNECTION=sqlite' -replace '^(DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD)=','# $1=' | Set-Content .env"
  if not exist database\database.sqlite type nul > database\database.sqlite
)

echo 2/4 Creating the Python environment
cd /d "%ROOT%"
python -m venv ml\.venv || exit /b 1
ml\.venv\Scripts\python -m pip install --upgrade pip >nul
ml\.venv\Scripts\pip install -r ml\requirements.txt || exit /b 1

echo 3/4 Creating the database tables and demo data
cd /d "%ROOT%\web"
php artisan migrate:fresh --seed --force || exit /b 1

echo 4/4 Done. Start the platform with: scripts\start-windows.bat
