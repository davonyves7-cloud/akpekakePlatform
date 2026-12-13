# Architecture

## Vue d’ensemble
SPA React ⇄ API REST Laravel (`/api/v1`, jetons Bearer Sanctum) ⇄ SQLite (dev) / MySQL (prod). Le frontend ne contient aucun secret : clés WhatsApp et Mobile Money restent côté serveur (chiffrées en base via `encrypted` cast ou dans `.env`).

## Backend (`backend/app`)
| Dossier | Rôle |
|---|---|
| `Models/` | Eloquent. Les modèles de boutique utilisent le trait `Concerns/BelongsToBusiness`. |
| `Support/Tenant.php` | Boutique courante. **Sans boutique : aucune ligne n’est visible** (`WHERE 1=0`) → isolation par défaut. |
| `Http/Middleware/` | `role`, `business` (résout la boutique, refuse boutique suspendue), `perm` (permission, « a\|b » = au moins une), `feature` (selon l’offre), `subscribed` (lecture seule si expiré). |
| `Services/` | `OrderService`, `ConfirmationEngine`, `RiskAnalyzer`, `WhatsAppClient`, `Messenger`, `DeliveryService`, `BusinessProvisioner`, `Notifier`. |
| `Http/Controllers/Api/` | Contrôleurs fins. Pas de route-model-binding implicite : les `findOrFail($id)` passent par la portée boutique → un identifiant d’une autre boutique renvoie **404**. |
| `Console/Commands/` | `orders:send-reminders` (5 min), `subscriptions:expire` (1 h), `data:purge-old-webhooks` (jour). |

### Isolation multi-boutique
1. `ResolveBusiness` fixe `Tenant` selon le membre (vendeur) ou le livreur connecté.
2. Chaque requête Eloquent sur un modèle de boutique reçoit `business_id = Tenant::id()`; chaque création le renseigne.
3. Les exceptions (`withoutGlobalScopes`) sont limitées à l’admin (agrégats), au webhook (résolution de la boutique par `phone_number_id`) et au planificateur — toujours suivies de `Tenant::run($business, …)`.
4. Tests : `SecurityTest::test_scenario8…`.

### Rôles
`admin` (plateforme, aucune route vendeur) · `owner` (tout dans sa boutique) · `manager` (permissions de `business_members.permissions`) · `courier` (routes `/courier/*` filtrées sur son `courier_id`).
Permissions : `orders.view`, `orders.manage`, `customers.manage`, `products.manage`, `couriers.manage`, `deliveries.manage`, `conversations.manage`, `automations.manage`, `reports.view`, `settings.manage`. Équipe et abonnement : propriétaire uniquement.

### Offres (fonctionnalités)
`decouverte` : 30 commandes/mois, pas d’assistant · `starter` : `confirmation` · `business` : + `couriers`, `reports` · `equipe` : + `team`. Modifiables dans l’administration.

### Machine à états de la confirmation
Commande : `pending → message_sent → awaiting_reply → confirmed | to_verify | cancelled | expired`.
Session : confirmation explicite, puis étapes d’adresse et de disponibilité selon les réglages. La commande n’est confirmée qu’après une réponse positive du client; la désactivation de l’automatisation bloque les étapes suivantes et les relances.
Livraison : `not_prepared → ready → assigned → out_for_delivery → delivered | failed → returned`.

Les relances sont limitées par boutique et s’arrêtent quand la session est clôturée ou que la commande est confirmée/annulée. Chaque message conserve son résultat (`simulated`, `sent` ou `failed`) dans l’historique d’automatisation. Les incidents de livraison sont historisés dans `delivery_events` et peuvent être marqués comme traités sans effacer l’échec.

### WhatsApp
Envoi : `WhatsAppClient` (Graph API). Statut message : `simulated` (pas d’envoi réel), `sent` (identifiant API reçu), `failed` (erreur + notification vendeur). Réception : `POST /api/v1/webhooks/whatsapp` — signature `X-Hub-Signature-256` vérifiée sur le corps brut, idempotence par hash de l’événement et par `messages.external_id`.

## Base de données (30 tables)
`users, roles, permissions, businesses, business_members, business_settings, customers, products, orders, order_items, order_status_histories, delivery_addresses, couriers, deliveries, delivery_events, confirmation_sessions, automation_scenarios, automation_steps, conversations, messages, social_channels, channel_connections, webhook_events, subscription_plans, subscriptions, payments, notifications, activity_logs, personal_access_tokens` (+ `password_reset_tokens, sessions, cache, jobs` de Laravel).
Clés étrangères et index dans `database/migrations/2026_12_01_*`. Montants en entiers FCFA.

## Frontend (`frontend/src`)
`api.js` (axios + jeton + 401) · `auth.jsx` (contexte, rôles, permissions, fonctionnalités) · `components/` (UI, layouts, gardes) · `pages/{public,vendor,courier,admin}`.
Responsive : mobile (< 768 px) barre haute + navigation basse + bouton flottant « Commande », tableaux transformés en cartes ; tablette (768–1023) menu latéral compact ; ordinateur (≥ 1024) menu latéral complet. Boutons ≥ 48 px, code scindé (React / graphiques) pour les connexions lentes.
