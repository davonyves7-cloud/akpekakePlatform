# Guide de déploiement (production)

## Architecture conseillée
Un VPS Linux (Ubuntu 22/24) : Nginx + PHP-FPM 8.2+ + MySQL 8, domaine `app.votredomaine.com` (frontend statique) et `api.votredomaine.com` (Laravel), HTTPS Let’s Encrypt.

## Backend
```bash
git clone … && cd akpekaka/backend
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
# .env : APP_ENV=production APP_DEBUG=false APP_URL=https://api.votredomaine.com
#        FRONTEND_URL=https://app.votredomaine.com  DB_CONNECTION=mysql (+ DB_*)
#        ADMIN_PASSWORD=<mot de passe fort>  WHATSAPP_*  MAIL_*
php artisan migrate --seed --force
php artisan storage:link && php artisan config:cache && php artisan route:cache
```
Nginx : racine `backend/public`. Droits d’écriture : `storage/`, `bootstrap/cache/`.
**Planificateur** (obligatoire pour les relances et l’expiration horaire des abonnements) : cron `* * * * * cd /chemin/backend && php artisan schedule:run >> /dev/null 2>&1`.

## Frontend
```bash
cd frontend && echo "VITE_API_URL=https://api.votredomaine.com/api/v1" > .env.production && npm ci && npm run build
```
Servir `frontend/dist` avec Nginx, avec repli SPA : `try_files $uri /index.html;`.

## Sécurité
HTTPS partout · `APP_DEBUG=false` · mot de passe admin changé · pare-feu (80/443/22) · mises à jour régulières · `FRONTEND_URL` = origine exacte (CORS).

## Sauvegardes et conservation
- Base : `mysqldump` quotidien chiffré, conservé 30 jours, copie hors serveur ; tester la restauration.
- Fichiers : `backend/storage/app/public` (images produits).
- Webhooks bruts purgés après 90 jours (`data:purge-old-webhooks`). Définir et publier votre durée de conservation des conversations et données clients.
- Export / suppression des données d’un client ou d’une boutique à la demande : à faire pour l’instant par requête SQL/artisan (aucun écran dédié).

## Mises à jour
`git pull && composer install --no-dev && php artisan migrate --force && php artisan config:cache route:cache` puis rebuild du frontend.
