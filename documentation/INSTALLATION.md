# Installation (Windows et Linux)

## Prérequis
PHP 8.2+ (extensions : curl, fileinfo, mbstring, openssl, pdo_mysql, zip, xml) · Composer 2 · Node.js 18+ · **MySQL 8** (ou MariaDB 10.6+) · VS Code.
Windows : le plus simple est **Laragon** (https://laragon.org) qui fournit PHP, MySQL, Composer et Node.

## 1. Base MySQL
```sql
CREATE DATABASE akpekaka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
(Windows/Laragon : `setup.bat` tente de la créer avec `mysql -u root` si la commande `mysql` est disponible.)

## 2. Windows (automatique)
1. Démarrer MySQL (Laragon › Démarrer tout).
2. Double-clic sur **`setup.bat`** (installe, configure `.env`, migre, charge les données de référence).
3. Si votre MySQL a un mot de passe ou un autre utilisateur : éditer `backend\.env` (`DB_USERNAME`, `DB_PASSWORD`) puis relancer `cd backend && php artisan migrate --seed`.
4. Double-clic sur **`start.bat`** → API (8000), planificateur, frontend (5173).

## 3. Linux / macOS (manuel)
```bash
cd backend
composer install
cp .env.example .env && php artisan key:generate
# éditer .env : DB_USERNAME / DB_PASSWORD
php artisan migrate --seed
php artisan storage:link
php artisan serve                      # API :8000
php artisan schedule:work              # relances, expiration des abonnements (autre terminal)
# facultatif : php artisan queue:work  (non nécessaire en v1, envois synchrones)

cd ../frontend
npm install
npm run dev                            # http://localhost:5173
```

## 4. Données de démonstration (jamais en production)
`cd backend && php artisan db:seed --class=DemoSeeder` — mot de passe de **tous** les comptes de démo : `Demo!2026pass`
| Compte | Rôle |
|---|---|
| `demo@akpekaka.test` | Propriétaire (offre Équipe : tout activé) |
| `gestionnaire.demo@akpekaka.test` | Gestionnaire (commandes + clients seulement) |
| `livreur.demo@akpekaka.test`, `livreur2.demo@akpekaka.test` | Livreurs |
| `expiree.demo@akpekaka.test` | Boutique à l'abonnement expiré (lecture seule) |
Administrateur : `ADMIN_EMAIL` / `ADMIN_PASSWORD` de `backend/.env` (créé par `php artisan migrate --seed`).
Les données de démo contiennent des commandes de chaque statut, des messages **simulés**, une réclamation, des notifications. Elles sont étiquetées `[DÉMO]`.

## 5. Tests
`run-tests.bat` ou `cd backend && php artisan test` (SQLite en mémoire, sans toucher à MySQL) puis `cd frontend && npm test`.

## 6. Webhooks WhatsApp, e-mail, workers
Voir `SERVICES_EXTERNES.md`. Workers : `schedule:work` est **requis** (relances). La file `queue:work` n'est pas utilisée en v1.

## Dépannage
`could not find driver` → activer `pdo_mysql` dans `php.ini` · `Access denied for user` → `.env` DB_* · erreur réseau côté React → API non démarrée (port 8000) · CORS → `FRONTEND_URL` doit être l'origine exacte du frontend.
