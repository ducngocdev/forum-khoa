@echo off
title Forum Khoa - Dev
cd /d "%~dp0"

echo [1/2] Khoi dong Vite...
start "Vite Dev" cmd /k "npm run dev"

echo [2/2] Khoi dong Laravel...
pushd "%~dp0public"
start "Laravel Dev" cmd /k "php -d extension=fileinfo -d extension=pdo_mysql -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
popd

timeout /t 3 /nobreak >nul
start "" "http://127.0.0.1:8000"
