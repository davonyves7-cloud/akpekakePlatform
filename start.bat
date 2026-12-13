@echo off
cd /d "%~dp0"
echo Demarrage de AKPEKAKA...
start "AKPEKAKA API (Laravel :8000)" cmd /k "cd /d %~dp0backend && php artisan serve --host=127.0.0.1 --port=8000"
start "AKPEKAKA Planificateur (relances)" cmd /k "cd /d %~dp0backend && php artisan schedule:work"
start "AKPEKAKA Frontend (React :5173)" cmd /k "cd /d %~dp0frontend && npm run dev"
timeout /t 5 >nul
start http://localhost:5173
