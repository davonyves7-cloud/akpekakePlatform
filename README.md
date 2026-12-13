# AKPEKAKA

SaaS de confirmation, vérification et suivi des commandes pour les vendeurs WhatsApp / Facebook / Instagram / TikTok (lancement : Lomé, Togo — FCFA, Africa/Lome).

```
akpekaka/
├─ backend/    Laravel 12 (PHP 8.2+) · API REST `/api/v1` · Sanctum · MySQL
├─ frontend/   React 18 · Vite · React Router · Recharts
├─ documentation/  API, base de données, installation, architecture, déploiement, état du projet
├─ setup.bat · start.bat · run-tests.bat   (Windows)
└─ INSTALL_WINDOWS.md
```
**Démarrage rapide (Windows)** : voir [INSTALL_WINDOWS.md](INSTALL_WINDOWS.md).

## Documentation
- [documentation/INSTALLATION.md](documentation/INSTALLATION.md) — Windows et Linux
- [documentation/DATABASE.md](documentation/DATABASE.md) — schéma des tables
- [documentation/ETAT_DU_PROJET.md](documentation/ETAT_DU_PROJET.md) — **ce qui est testé, ce qui ne l’est pas, ce qui reste à faire (à lire en premier)**
- [documentation/ARCHITECTURE.md](documentation/ARCHITECTURE.md) — modules, modèle de données, sécurité, multi-boutique
- [documentation/API.md](documentation/API.md) — endpoints
- [documentation/SERVICES_EXTERNES.md](documentation/SERVICES_EXTERNES.md) — WhatsApp Business, Mobile Money, e-mail
- [documentation/DEPLOIEMENT.md](documentation/DEPLOIEMENT.md) — mise en production

## Principes respectés
- Aucun message n’est déclaré « envoyé » sans accusé de l’API ; sans configuration → mode **simulation** visible.
- Une commande n’est « Confirmée » qu’après réponse explicite du client (ou validation manuelle du vendeur).
- Aucun paiement simulé ; le paiement Mobile Money est désactivé tant qu’aucun prestataire n’est branché.
- Données isolées par boutique ; l’administrateur n’a pas accès aux conversations des vendeurs.
