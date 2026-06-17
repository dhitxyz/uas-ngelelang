@echo off
setlocal enabledelayedexpansion

set "ROOT_DIR=%~dp0"
if "%ROOT_DIR:~-1%"=="\" set "ROOT_DIR=%ROOT_DIR:~0,-1%"
set "BACKEND_DIR=%ROOT_DIR%\backend"
set "FRONTEND_DIR=%ROOT_DIR%\frontend"

echo.
echo  ╔════════════════════════════╗
echo  ║     Ngelelang Starter      ║
echo  ╚════════════════════════════╝
echo.
echo    1) Docker   (semua service sekaligus)
echo    2) Manual   (buka terminal per service)
echo    3) Keluar
echo.
set /p pilihan="Pilih [1/2/3]: "

if "%pilihan%"=="1" goto :run_docker
if "%pilihan%"=="2" goto :run_manual
if "%pilihan%"=="3" goto :done
echo Pilihan tidak valid.
exit /b 1

:: ─── Docker ──────────────────────────────────
:run_docker
echo Menjalankan dengan Docker...
where docker >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Docker tidak ditemukan. Install Docker Desktop terlebih dahulu.
    exit /b 1
)
cd /d "%ROOT_DIR%"
docker compose up --build
goto :done

:: ─── Manual ──────────────────────────────────
:run_manual
echo Memeriksa dependensi...

where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan. Install PHP ^>= 8.2 terlebih dahulu.
    exit /b 1
)

where composer >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Composer tidak ditemukan. Install Composer terlebih dahulu.
    exit /b 1
)

where node >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Node.js tidak ditemukan. Install Node.js ^>= 20 terlebih dahulu.
    exit /b 1
)

echo Semua dependensi tersedia.

if not exist "%BACKEND_DIR%\vendor" (
    echo Menginstall PHP dependencies...
    cd /d "%BACKEND_DIR%"
    composer install
)

if not exist "%BACKEND_DIR%\.env" (
    echo Membuat file .env backend...
    copy "%BACKEND_DIR%\.env.example" "%BACKEND_DIR%\.env" >nul
    cd /d "%BACKEND_DIR%"
    php artisan key:generate
)

if not exist "%FRONTEND_DIR%\node_modules" (
    echo Menginstall Node dependencies frontend...
    cd /d "%FRONTEND_DIR%"
    npm install
)

echo Menjalankan migrasi database...
cd /d "%BACKEND_DIR%"
php artisan migrate --force

if not exist "%BACKEND_DIR%\public\storage" (
    php artisan storage:link
)

echo.
echo Membuka terminal untuk setiap service...
timeout /t 1 /nobreak >nul

start "Backend (Laravel)"  cmd /k "cd /d "%BACKEND_DIR%" ^&^& php artisan serve"
timeout /t 1 /nobreak >nul

start "WebSocket (Reverb)" cmd /k "cd /d "%BACKEND_DIR%" ^&^& php artisan reverb:start --host=0.0.0.0 --port=8080"
timeout /t 1 /nobreak >nul

start "Queue Worker"       cmd /k "cd /d "%BACKEND_DIR%" ^&^& php artisan queue:work --tries=3"
timeout /t 1 /nobreak >nul

start "Scheduler"          cmd /k "cd /d "%BACKEND_DIR%" ^&^& php artisan schedule:work"
timeout /t 1 /nobreak >nul

start "Frontend (Vue)"     cmd /k "cd /d "%FRONTEND_DIR%" ^&^& npm run dev"

echo.
echo Semua service berhasil dijalankan!
echo.
echo   Frontend    : http://localhost:5173
echo   Backend     : http://localhost:8000
echo   WebSocket   : ws://localhost:8080
echo   Queue Worker: berjalan di background
echo.

:done
endlocal
