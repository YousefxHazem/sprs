@echo off
cd /d "%~dp0.."
set "SPRS_ROOT=%cd%"
powershell -NoProfile -Command "Get-Process -ErrorAction SilentlyContinue | Where-Object { $_.Path -and $_.Path.StartsWith($env:SPRS_ROOT) } | Stop-Process -Force -ErrorAction SilentlyContinue"
echo SPRS stopped.
timeout /t 2 >nul
