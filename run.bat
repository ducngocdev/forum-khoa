@echo off
cd /d "%~dp0"
if not exist artisan (
  echo Khong tim thay artisan. Hay dat run.bat trong thu muc du an.
  pause
  exit /b 1
)

where php >nul 2>&1 || (
  echo Chua co PHP trong PATH.
  pause
  exit /b 1
)
where npm >nul 2>&1 || (
  echo Chua co Node.js/npm trong PATH.
  pause
  exit /b 1
)
where composer >nul 2>&1 || (
  echo Chua co Composer trong PATH.
  pause
  exit /b 1
)

if not exist ".env" (
  copy /y ".env.example" ".env" >nul
)
if not exist "vendor\autoload.php" (
  echo Dang cai dat PHP dependencies...
  composer install --no-interaction --ignore-platform-req=ext-fileinfo
  if errorlevel 1 (
    echo Cai dat PHP dependencies that bai.
    pause
    exit /b 1
  )
)
if not exist "node_modules\.bin\vite.cmd" (
  echo Dang cai dat frontend dependencies...
  npm install
  if errorlevel 1 (
    echo Cai dat frontend dependencies that bai.
    pause
    exit /b 1
  )
)
php -d extension=fileinfo -d extension=pdo_mysql artisan key:generate --force
if errorlevel 1 (
  echo Tao APP_KEY that bai.
  pause
  exit /b 1
)

start "Vite" cmd /k npm run dev
pushd "%~dp0public"
start "Laravel" cmd /k php -d extension=fileinfo -d extension=pdo_mysql -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
popd
timeout /t 4 /nobreak >nul
start "" "http://127.0.0.1:8000"
