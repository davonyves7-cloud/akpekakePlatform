# Installation sous Windows (pas à pas)

## 1. Prérequis (à installer une seule fois)
| Outil | Version | Où le télécharger |
|---|---|---|
| PHP | 8.2 ou plus | https://windows.php.net/download (Thread Safe, x64) — ou via **Laragon** (recommandé, tout-en-un : https://laragon.org) |
| Composer | 2.x | https://getcomposer.org/download/ |
| Node.js | 18 LTS ou plus | https://nodejs.org |
| MySQL | 8 | inclus dans **Laragon** (recommandé), sinon https://dev.mysql.com/downloads/installer/ |
| VS Code | — | https://code.visualstudio.com |

**Si vous installez PHP à la main :** copiez `php.ini-development` en `php.ini`, puis dans `php.ini` retirez le `;` devant :
`extension=curl`, `extension=fileinfo`, `extension=mbstring`, `extension=openssl`, `extension=pdo_mysql`, `extension=zip`.
Ajoutez le dossier de PHP à la variable d’environnement `PATH`.

Vérification (dans un terminal) : `php -v`, `composer -V`, `node -v`.

## 2. Installer le projet
1. Dézippez le dossier **akpekaka** (par ex. `C:\akpekaka`).
2. Ouvrez VS Code → *Fichier › Ouvrir un espace de travail* → `akpekaka.code-workspace`.
3. **Démarrez MySQL** (Laragon › Démarrer tout), puis double-cliquez sur **`setup.bat`** (ou, dans le terminal VS Code : `.\setup.bat`).
   Il installe les dépendances PHP et JavaScript, crée `.env`, la base SQLite, les tables et les données de référence.

## 3. Lancer
Double-cliquez sur **`start.bat`**. Trois fenêtres s’ouvrent :
- **API Laravel** → http://127.0.0.1:8000
- **Planificateur** (relances automatiques, expiration des abonnements) — à laisser ouvert
- **Frontend React** → http://localhost:5173 (s’ouvre dans le navigateur)

## 4. Premiers pas
- Cliquez sur *Essayer gratuitement* pour créer un compte vendeur (offre Découverte).
- Administrateur : `http://localhost:5173/connexion` avec `ADMIN_EMAIL` / `ADMIN_PASSWORD` de `backend\.env`
  (par défaut `admin@akpekaka.test` / `ChangeMe!2026` — **à changer**).
- Données de démonstration (facultatif, jamais en production) :
  `cd backend` puis `php artisan db:seed --class=DemoSeeder` → `demo@akpekaka.test` / `Demo!2026pass`
  (offre Équipe ; mot de passe identique pour tous les comptes de démo : voir `documentation/INSTALLATION.md`).
- Sans configuration WhatsApp, l’application fonctionne en **mode simulation** (bandeau orange, aucun envoi réel).

## 5. Tests
`run-tests.bat` (PHPUnit + Vitest).

## Problèmes fréquents
| Message | Solution |
|---|---|
| `could not find driver` | Activer `pdo_mysql` dans `php.ini` |
| `Access denied` / `Unknown database` | Démarrer MySQL, créer la base `akpekaka`, vérifier `DB_USERNAME`/`DB_PASSWORD` dans `backend\.env`, puis `php artisan migrate --seed` |
| `Class "ZipArchive" not found` / lenteur composer | Activer `extension=zip` |
| Page blanche / erreur réseau côté React | Vérifier que la fenêtre « API Laravel » est ouverte (port 8000) |
| Port 5173 ou 8000 occupé | Fermer l’ancienne fenêtre ou changer le port dans `start.bat` / `vite.config.js` |
| Test rapide sans MySQL | Dans `backend\.env` : `DB_CONNECTION=sqlite`, créer un fichier vide `database\database.sqlite`, `php artisan migrate --seed` |
