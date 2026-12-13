# API REST (`/api/v1`)
Authentification : `Authorization: Bearer <jeton>` (obtenu via `/auth/login`). Réponses JSON, erreurs `{ "message": "…", "errors": {…}, "code": "…" }`.
Codes métier : `subscription_expired` (402), `feature_locked` (403), `quota_reached` (403), `payment_provider_unavailable` (503).

## Public
| Méthode | Route | Description |
|---|---|---|
| GET | `/public/plans` | Offres actives avec nom, description, prix, durée et fonctionnalités |
| POST | `/public/contact` | Message de contact |
| POST | `/auth/register` | Crée propriétaire + boutique + offre Découverte |
| POST | `/auth/login` | 5 essais/min par email+IP |
| POST | `/auth/forgot-password`, `/auth/reset-password` | Réinitialisation |
| GET/POST | `/webhooks/whatsapp` | Vérification Meta / réception (signature HMAC) |

## Session
`GET /auth/me` · `POST /auth/logout`

## Réclamations (vendeur, permission settings.manage ; fonctionne même si l'abonnement est expiré)
`GET /claims[?status=]` · `GET /claims/{id}` · `POST /claims {category, subject, body}` · `POST /claims/{id}/messages {body}` (une réponse rouvre une réclamation résolue)

## Vendeur (owner / manager) — permission requise entre crochets
| Route | |
|---|---|
| `GET /dashboard?period=today\|7d\|30d` | [orders.view] mesuré + estimations séparées |
| `GET /reports` | [reports.view] + offre `reports` |
| `GET /orders` (filtres `q, confirmation_status, delivery_status, channel, risk`) · `GET /orders/{id}` | [orders.view] |
| `POST /orders` · `PUT /orders/{id}` | [orders.manage] ; `start_confirmation:true` lance l’assistant |
| `POST /orders/{id}/start-confirmation` | [orders.manage] + offre `confirmation` |
| `POST /orders/{id}/validate` · `/cancel` · `/ready` | [orders.manage] |
| `POST /orders/{id}/assign {courier_id}` | [deliveries.manage] + offre `couriers` ; commande confirmée et livreur actif requis |
| `CRUD /customers` | [customers.manage] (lecture aussi avec orders.manage) |
| `CRUD /products` (`POST /products/{id}` multipart pour l’image) | [products.manage] |
| `GET /couriers` | [couriers.manage] ou [deliveries.manage] + offre `couriers` |
| `POST/PUT /couriers` | [couriers.manage] + offre `couriers`; création avec téléphone valide et unique par boutique, email et mot de passe de connexion |
| `GET /couriers/incidents`, `GET /couriers/assignable-orders` | [deliveries.manage] + offre `couriers` |
| `GET /couriers/{id}/deliveries` | [couriers.manage] ou [deliveries.manage] + offre `couriers` |
| `GET /deliveries`, `POST /deliveries/{id}/vendor-confirm`, `/return`, `/resolve-incident` | [deliveries.manage] |
| `GET /conversations[/{id}]`, `POST /conversations/{id}/messages`, `/take-over` | [conversations.manage] |
| `GET /automations`, `PUT /automations/{id}`, `GET /automations/history` | [automations.manage] + offre `confirmation`; configuration de `is_active`, `address_verification_enabled`, `availability_enabled`, `reminders_enabled` (désactivé par défaut), délai/nombre maximal, templates et historique par boutique |
| `GET /channels` | [settings.manage] ou [automations.manage] ; le jeton n’est jamais renvoyé |
| `PUT /channels/whatsapp` | [settings.manage] ; le jeton est chiffré et n’est jamais renvoyé |
| `PUT /settings/account`, `/settings/business`, `GET/PUT /settings/risk-rules` | |
| `GET/POST/PUT /team` | propriétaire + offre `team` |
| `GET /subscription`, `POST /subscription/checkout` | propriétaire (`GET` renvoie le dernier état d’abonnement et les paiements paginés; checkout indisponible tant qu’un adaptateur réel n’existe pas) |
| `GET /notifications`, `POST /notifications/read/{id?}` | |

## Livreur
`GET /courier/stats` · `GET /courier/deliveries?scope=active\|history` · `GET /courier/deliveries/{id}` · `POST …/start` (génère l’OTP, envoyé au client) · `POST …/deliver {otp, comment}` (5 essais max) · `POST …/fail {reason: courier_absent|bad_address|absent|refused|loading_problem|other, comment}`. Un livreur désactivé perd ses jetons et ne peut plus accéder à l’espace livreur.

## Administrateur
`GET /admin/messages-overview` (compteurs uniquement) · `GET /admin/subscriptions?status=active|expired|pending|manual|paid&q=…&plan_id=…&ends_from=YYYY-MM-DD&ends_to=YYYY-MM-DD` · `GET /admin/subscriptions/{businessId}/history`.

`POST /admin/businesses/{businessId}/subscription-activation` (admin uniquement) accepte `action=activate|change` avec `plan_id`, `duration_days` (1–3650), `reason=trial|promotion|partnership|complimentary|other`, et `reason_details`/`comment` facultatifs; `action=extend` prolonge un abonnement manuel actif et `action=deactivate` l’annule. Ces opérations sont journalisées et ne créent aucun paiement. Le statut du compte boutique reste séparé via `PUT /admin/businesses/{id}/status`.

`GET /admin/stats, /admin/businesses, /admin/users, /admin/plans, /admin/payments, /admin/logs, /admin/services` · `PUT /admin/users/{id}/active` · `POST|PUT /admin/plans` (nom, description, prix, durée en jours, limites, fonctionnalités, visibilité) · `POST /admin/payments` (paiement **réellement reçu**; active l’abonnement et crée une ligne de paiement) · `PUT /admin/payments/{id}`. `/admin/payments?business_id=…` filtre l’historique d’une boutique. `/admin/logs` accepte `q`, `type` (préfixe d’action), `date_from`, `date_to` et `per_page` (1–50). Les accès refusés authentifiés et les changements sensibles sont journalisés; les journaux ne contiennent pas le corps des conversations. Les plans gratuits ne peuvent pas être enregistrés comme paiements.

Mobile Money reste indisponible tant qu’aucun adaptateur réel n’est branché. Une variable d’environnement seule ne rend pas les paiements disponibles et aucune transaction n’est simulée.
