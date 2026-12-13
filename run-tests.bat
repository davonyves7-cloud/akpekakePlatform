@echo off
cd /d "%~dp0"
echo === Tests backend (PHPUnit) ===
cd backend
call php artisan test
cd ..
echo.
echo === Tests frontend (Vitest) ===
cd frontend
call npm test
cd ..
