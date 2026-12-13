@echo off
setlocal
cd /d "%~dp0"
echo === AKPEKAKA : installation ===

where php >nul 2>nul || (echo [ERREUR] PHP 8.2+ introuvable. Voir INSTALL_WINDOWS.md & exit /b 1)
where composer >nul 2>nul || (echo [ERREUR] Composer introuvable. Voir INSTALL_WINDOWS.md & exit /b 1)
where node >nul 2>nul || (echo [ERREUR] Node.js 18+ introuvable. Voir INSTALL_WINDOWS.md & exit /b 1)

echo.
echo --- Backend Laravel ---
cd backend
call composer install || (echo [ERREUR] composer install a echoue & exit /b 1)
if not exist .env copy .env.example .env >nul
call php artisan key:generate --force
where mysql >nul 2>nul && mysql -u root -e "CREATE DATABASE IF NOT EXISTS akpekaka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
call php artisan migrate --seed --force || (echo [ERREUR] migration echouee. Verifiez que MySQL est demarre, que la base 'akpekaka' existe et les identifiants DB_ dans backend\.env & exit /b 1)
call php artisan storage:link
cd ..

echo.
echo --- Frontend React ---
cd frontend
call npm install || (echo [ERREUR] npm install a echoue & exit /b 1)
cd ..

echo.
echo === Installation terminee ===
echo Lancez start.bat pour demarrer l'application.
echo Compte administrateur : voir ADMIN_EMAIL / ADMIN_PASSWORD dans backend\.env
echo Donnees de DEMONSTRATION (facultatif) : cd backend ^&^& php artisan db:seed --class=DemoSeeder
endlocal
