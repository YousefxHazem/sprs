@echo off
REM Starts the prediction service (in its own window) and the website.
REM Close both windows to stop.
setlocal
cd /d "%~dp0.."
set ROOT=%cd%

start "SPRS prediction service" "%ROOT%\ml\.venv\Scripts\python.exe" "%ROOT%\ml\service\app.py"
echo Waiting for the prediction service
timeout /t 30 /nobreak >nul

cd /d "%ROOT%\web"
php artisan sprs:demo-setup
echo Open http://localhost:8000 in your browser.
php artisan serve --port=8000
