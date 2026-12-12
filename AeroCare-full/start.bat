@echo off
setlocal
cd /d "%~dp0"

echo ============================================
echo   AeroCare - Aircraft Maintenance ^& Safety
echo   frontend :5173   backend :8000
echo ============================================
echo.

set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"

set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
if not exist "%MYSQL%" set "MYSQL=mysql"

set "BUN=%USERPROFILE%\.bun\bin\bun.exe"
if not exist "%BUN%" set "BUN=bun"

"%PHP%" -v >nul 2>nul
if errorlevel 1 (
  echo [ERROR] PHP was not found.
  echo Install XAMPP, or add PHP to PATH, then run this file again.
  echo Expected: C:\xampp\php\php.exe
  pause
  exit /b 1
)

"%MYSQL%" -u root -N -e "SELECT 1" >nul 2>nul
if errorlevel 1 (
  echo [ERROR] MySQL is not reachable on 127.0.0.1:3306 with user root.
  echo Open the XAMPP Control Panel and start MySQL, then try again.
  pause
  exit /b 1
)

"%MYSQL%" -u root -N -e "SHOW DATABASES LIKE 'aerocare'" | findstr /i aerocare >nul
if errorlevel 1 (
  echo [SETUP] Creating the AeroCare database for the first time...
  "%PHP%" backend\database\install.php
  if errorlevel 1 (
    echo [ERROR] Database installation failed.
    pause
    exit /b 1
  )
)

echo [OK] MySQL is running and the aerocare database exists.
echo [OK] Starting the API on http://127.0.0.1:8000 ...
start "AeroCare API" cmd /k ""%PHP%" -S 127.0.0.1:8000 -t backend\public backend\router.php"

"%BUN%" --version >nul 2>nul
if errorlevel 1 (
  echo [WARN] Bun not found; falling back to PHP static server for frontend.
  echo [OK] Starting the frontend on http://127.0.0.1:5173 ...
  echo.
  echo   Frontend : http://127.0.0.1:5173
  echo   API      : http://127.0.0.1:8000/api/health
  echo   Logins   : admin / admin123
  echo              engineer / engineer123
  echo              tanvir / tech123
  echo              nusrat / inspect123
  echo              store / store123
  echo.
  echo The API runs in its own window. Close both windows to stop AeroCare.
  echo Press Ctrl+C to stop the frontend.
  echo.
  start "" cmd /c "timeout /t 2 >nul & start http://127.0.0.1:5173"
  "%PHP%" -S 127.0.0.1:5173 -t frontend
  exit /b 0
)

echo [OK] Starting the Bun frontend dev server on http://127.0.0.1:5173 ...
echo      /api/* is proxied to the PHP backend (same-origin, connected).
echo.
echo   Frontend : http://127.0.0.1:5173
echo   API      : http://127.0.0.1:8000/api/health  (proxied at /api)
echo   Logins   : admin / admin123
echo              engineer / engineer123
echo              tanvir / tech123
echo              nusrat / inspect123
echo              store / store123
echo.
echo The API runs in its own window. Close both windows to stop AeroCare.
echo Press Ctrl+C to stop the frontend.
echo.

start "" cmd /c "timeout /t 2 >nul & start http://127.0.0.1:5173"
"%BUN%" dev-server.mjs
