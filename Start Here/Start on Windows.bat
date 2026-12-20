@echo off
title SPRS
cd /d "%~dp0.."
set "SPRS_ROOT=%cd%"
set "PHP=%SPRS_ROOT%\runtime-windows\php\php.exe"
set "PY=%SPRS_ROOT%\runtime-windows\python\python.exe"
set "PATH=%SPRS_ROOT%\runtime-windows\php;%SPRS_ROOT%\runtime-windows\python;%PATH%"
REM point PHP to its extensions in this folder, wherever the folder was unzipped
copy /y "%SPRS_ROOT%\runtime-windows\php\php.ini.template" "%SPRS_ROOT%\runtime-windows\php\php.ini" >nul
>>"%SPRS_ROOT%\runtime-windows\php\php.ini" echo extension_dir="%SPRS_ROOT%\runtime-windows\php\ext"
REM First start from a fresh copy: create the settings file with new private keys.
if exist "%SPRS_ROOT%\app\web\.env" goto haveenv
echo First start: creating the settings file...
copy /y "%SPRS_ROOT%\app\web\.env.portable" "%SPRS_ROOT%\app\web\.env" >nul
pushd "%SPRS_ROOT%\app\web"
"%PHP%" artisan key:generate --force >nul
popd
powershell -NoProfile -Command "$k = -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 40 | ForEach-Object { [char]$_ }); $f = $env:SPRS_ROOT + '\app\web\.env'; (Get-Content $f) -replace '^SPRS_API_KEY=.*', ('SPRS_API_KEY=' + $k) | Set-Content $f"
:haveenv
REM stop anything left running from an earlier start
powershell -NoProfile -Command "Get-Process -ErrorAction SilentlyContinue | Where-Object { $_.Path -and $_.Path.StartsWith($env:SPRS_ROOT) } | Stop-Process -Force -ErrorAction SilentlyContinue"
echo Starting the prediction service (the first start can take up to a minute)...
if exist "%SPRS_ROOT%\service.log" del "%SPRS_ROOT%\service.log"
start "SPRS prediction service" /min cmd /c ""%PY%" "%SPRS_ROOT%\app\ml\service\app.py" > "%SPRS_ROOT%\service.log" 2>&1"
set /a tries=0
:wait
curl.exe -s -o nul -m 2 http://127.0.0.1:5001/health && goto ready
set /a tries+=1
if %tries% geq 150 goto svcfailed
timeout /t 1 /nobreak >nul
goto wait
:svcfailed
echo.
echo The prediction service did not start. Its messages:
type "%SPRS_ROOT%\service.log"
goto failed
:ready
echo Prediction service ready.
cd /d "%SPRS_ROOT%\app\web"
if not exist database\database.sqlite goto firstrun
"%PHP%" artisan sprs:demo-setup
goto run
:firstrun
echo First start: building the demo data with today's dates...
type nul > database\database.sqlite
"%PHP%" artisan sprs:demo-reset --force
if errorlevel 1 goto failed
:run
start "SPRS nightly predictions" /min "%PHP%" artisan schedule:work
start "" /b powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep 4; Start-Process 'http://localhost:8000'"
echo.
echo  SPRS is running at http://localhost:8000
echo  Keep this window open while you use it. To stop SPRS, double-click "Stop on Windows" in the Start Here folder.
echo.
"%PHP%" artisan serve --host=127.0.0.1 --port=8000
goto end
:failed
echo.
echo Something went wrong. Take a photo of this window and send it.
pause
:end
