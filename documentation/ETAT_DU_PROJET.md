# État du projet — à lire en premier

Version : **v1.1**. Voici l'état réel, sans enjolivement.

## Vérifié automatiquement avant livraison
| Élément | Résultat |
|---|---|
| Frontend : compilation de production | ✅ |
| Frontend : tests Vitest (formats, connexion, redirection par rôle, gardes) | ✅ 5/5 |
| Backend : syntaxe PHP de tous les fichiers | ✅ 0 erreur |
| Backend : chaque route pointe vers une méthode existante | ✅ |

## NON exécuté (à faire chez vous, en premier)
- **Le backend Laravel n'a jamais été lancé et les 34 tests PHPUnit n'ont jamais été exécutés** : l'environnement de génération n'avait pas accès à Packagist (`composer install` impossible). Lancez `run-tests.bat` dès l'installation. Des échecs sont probables (petites incompatibilités) : ce sont de vraies corrections à faire, le backend n'est **pas validé** tant que tout n'est pas vert.
- Les migrations n'ont pas été exécutées sur MySQL réel. Le frontend n'a pas été essayé contre l'API réelle.

## Écarts avec votre cahier des charges (assumés)
| Demandé | Réalisé |
|---|---|
| PDF de 42 pages comme référence | **Aucun PDF n'a été reçu** : la référence utilisée est la maquette interactive de 42 écrans réalisée dans cette conversation. |
| Phase 1 validée avant de coder | Non respecté : tout a été enchaîné. Valider l'architecture/la base avant d'aller plus loin reste possible : `ARCHITECTURE.md`, `DATABASE.md`. |
| React + TanStack Query, Zustand, React Hook Form, Zod, Tailwind, date-fns, hot-toast | **Non utilisés.** Pile réelle : React 18, Vite, React Router, Axios, Recharts, Lucide, CSS maison (états et formulaires gérés à la main). Une migration vers votre pile est possible mais représente un chantier à part. |
| Structure `features/`, `stores/`, `services/` | Structure plus simple : `pages/{public,vendor,courier,admin}`, `components/`, `auth.jsx`, `api.js`. |
| Laravel Form Requests, Policies, API Resources, Events/Listeners, Jobs, Actions | **Non utilisés** : validation dans les contrôleurs, autorisations par middlewares (`role`, `perm`, `feature`, `subscribed`) + portée globale par boutique, logique dans `Services/`. Envois de messages synchrones (pas de Jobs) ; seul le planificateur est utilisé. |
| Réponses `{success,message,data}` | Réponses Laravel standard (ressource directe, `message`/`errors` en cas d'erreur). |
| Pest/PHPUnit + Pint | PHPUnit (tests écrits, non exécutés). Pint non lancé. |
| Tables de la liste | Certaines fusionnées (voir tableau de correspondance dans `DATABASE.md`). |

## Fonctionnel (code écrit)
Authentification (jetons Sanctum, 5 essais/min) · réinitialisation de mot de passe avec lien vers le frontend · 4 rôles + permissions · isolation par boutique · commandes (historique, deux statuts) · clients · produits · risque configurable et explicable · assistant de confirmation (relances limitées, dédoublonnage, prise en main) · WhatsApp Cloud API officielle + simulation · webhook signé HMAC + idempotence · livreurs, OTP haché (5 essais), échecs, retours · tableau de bord (mesuré ≠ estimé) · rapports (offre Business, contrôlé côté serveur) · offres/quotas · abonnement expiré = lecture seule, données conservées · **réclamations** (vendeur ↔ admin, sans accès aux conversations) · **pilotage global des messages** (compteurs uniquement) · **abonnements admin** (filtres, commandes consommées) · paiements saisis manuellement · journaux · notifications · responsive mobile/tablette/ordinateur · données de démonstration complètes (`DemoSeeder`).
API versionnée `/api/v1`. MySQL par défaut (SQLite possible pour un test rapide).

## Non implémenté ou partiel
| Sujet | État |
|---|---|
| Paiement Mobile Money (Flooz/TMoney) | Désactivé tant qu'aucun prestataire réel : le serveur répond « non activé ». Pas de vérification automatique de transaction. L'admin enregistre les paiements reçus. |
| Facebook / Instagram / TikTok | Origine de commande uniquement, aucune messagerie. |
| Formulaire de commande externe, API publique de commandes | Non écrits. |
| Photo de preuve de livraison | Non implémentée (OTP et confirmation vendeur : oui). |
| Blocage **temporaire** après échecs OTP | Blocage après 5 essais jusqu'au redémarrage de la livraison par le vendeur (pas de délai automatique). |
| Date de livraison souhaitée, position GPS dans le formulaire de commande | Champs gérés par l'API, non demandés dans l'écran. |
| Fiches détail client / livreur / boutique (admin), graphique de répartition des commandes | Non faits. |
| Notifications « abonnement expirant », « paiement reçu », « nouvelle livraison attribuée » | Seule « nouvelle livraison » est dans les données de démo ; les déclencheurs automatiques ne sont pas tous écrits. |
| E-mails de notification | Seul l'e-mail de réinitialisation existe (journal par défaut, SMTP à configurer). |
| Modèles WhatsApp approuvés | Support technique présent ; à créer et faire approuver chez Meta. Hors fenêtre de 24 h sans modèle, l'envoi échoue et est marqué **failed**. |
| Sauvegardes, export/suppression RGPD | Procédure écrite (`DEPLOIEMENT.md`), aucun outil. |
| Jeton de connexion | Stocké dans le navigateur (`localStorage`) ; durcissement possible par cookies HttpOnly. |
| Test responsive réel | Non fait : aucune capture d'écran n'a été contrôlée. |

## Avant toute mise en ligne
Changer `ADMIN_PASSWORD`, `APP_DEBUG=false`, HTTPS, `WHATSAPP_APP_SECRET`/`VERIFY_TOKEN`, ne jamais lancer `DemoSeeder` (il refuse en production), faire relire le code par un développeur Laravel.
