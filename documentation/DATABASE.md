# Base de données (MySQL)
Généré depuis `backend/database/migrations`. Montants en entiers FCFA. Toute table portant `business_id` est automatiquement filtrée par boutique (portée globale `BelongsToBusiness`).

## roles
`id`, `slug` string, `name` string

## permissions
`id`, `key` string, `label` string

## personal_access_tokens
`id`, `name` text, `token` string, `abilities` text, `last_used_at` timestamp, `expires_at` timestamp

## subscription_plans
`id`, `slug` string, `name` string, `description` text nullable, `price_xof` unsignedBigInteger, `duration_days` unsignedSmallInteger, `max_orders_per_month` unsignedInteger, `features` json, `is_active` boolean, `position` unsignedSmallInteger

## businesses
`id`, `name` string, `slug` string, `owner_id` (FK), `phone` string, `address` string, `country` string, `currency` string, `timezone` string, `status` string

Clés/contraintes : owner_id → users

## business_members
`id`, `business_id` (FK), `user_id` (FK), `role` string, `permissions` json, `is_active` boolean

Clés/contraintes : business_id → businesss ; user_id → users ; unique ['business_id', 'user_id']

## business_settings
`id`, `business_id` (FK), `key` string, `value` json

Clés/contraintes : business_id → businesss ; unique ['business_id', 'key']

## customers
`id`, `business_id` (FK), `name` string, `phone` string, `address` string, `district` string, `landmark` string, `notes` text, `last_order_at` timestamp

Clés/contraintes : business_id → businesss ; unique ['business_id', 'phone']

## products
`id`, `business_id` (FK), `name` string, `sku` string, `description` text, `image_path` string, `price` unsignedBigInteger, `stock` integer, `is_available` boolean

Clés/contraintes : business_id → businesss ; unique ['business_id', 'sku']

## couriers
`id`, `business_id` (FK), `user_id` (FK), `name` string, `phone` string, `is_active` boolean

Clés/contraintes : business_id → businesss ; user_id → users ; unique 'user_id'

## orders
`id`, `business_id` (FK), `seq` unsignedInteger, `reference` string, `customer_id` (FK), `customer_name` string, `customer_phone` string, `channel` string, `subtotal` unsignedBigInteger, `delivery_fee` unsignedBigInteger, `total` unsignedBigInteger, `amount_due` unsignedBigInteger, `address` string, `district` string, `landmark` string, `latitude` decimal, `longitude` decimal, `gps_consent` boolean, `desired_delivery_at` dateTime, `availability` string, `confirmation_status` string, `delivery_status` string, `courier_id` (FK), `risk_level` string, `risk_reasons` json, `change_count` unsignedSmallInteger, `notes` text, `created_by` (FK)

Clés/contraintes : business_id → businesss ; customer_id → customers ; courier_id → couriers ; created_by → users ; unique ['business_id', 'seq']

## order_items
`id`, `business_id` (FK), `order_id` (FK), `product_id` (FK), `name` string, `quantity` unsignedInteger, `unit_price` unsignedBigInteger, `line_total` unsignedBigInteger

Clés/contraintes : business_id → businesss ; order_id → orders ; product_id → products

## order_status_histories
`id`, `business_id` (FK), `order_id` (FK), `type` string, `from_status` string, `to_status` string, `user_id` (FK), `note` text

Clés/contraintes : business_id → businesss ; order_id → orders ; user_id → users

## delivery_addresses
`id`, `business_id` (FK), `order_id` (FK), `address` string, `district` string, `landmark` string, `latitude` decimal, `longitude` decimal, `gps_consent` boolean

Clés/contraintes : business_id → businesss ; order_id → orders

## deliveries
`id`, `business_id` (FK), `order_id` (FK), `courier_id` (FK), `status` string, `otp_hash` string, `otp_expires_at` dateTime, `otp_attempts` unsignedTinyInteger, `delivered_at` dateTime, `failure_reason` string, `comment` text, `proof_photo_path` string, `photo_consent` boolean, `confirmed_by` string

Clés/contraintes : business_id → businesss ; order_id → orders ; courier_id → couriers

## delivery_events
`id`, `business_id` (FK), `delivery_id` (FK), `type` string, `note` text, `user_id` (FK)

Clés/contraintes : business_id → businesss ; delivery_id → deliverys ; user_id → users

## social_channels
`id`, `key` string, `name` string, `supports_messaging` boolean

## channel_connections
`id`, `business_id` (FK), `social_channel_id` (FK), `status` string, `phone_number_id` string, `waba_id` string, `access_token` text, `settings` json

Clés/contraintes : business_id → businesss ; social_channel_id → social_channels ; unique ['business_id', 'social_channel_id']

## automation_scenarios
`id`, `business_id` (FK), `key` string, `name` string, `is_active` boolean, `config` json

Clés/contraintes : business_id → businesss ; unique ['business_id', 'key']

## automation_steps
`id`, `business_id` (FK), `scenario_id` (FK), `position` unsignedSmallInteger, `key` string, `template` text, `options` json

Clés/contraintes : business_id → businesss ; scenario_id → automation_scenarios ; unique ['scenario_id', 'key']

## conversations
`id`, `business_id` (FK), `customer_id` (FK), `order_id` (FK), `channel` string, `contact_phone` string, `status` string, `last_message_at` dateTime

Clés/contraintes : business_id → businesss ; customer_id → customers ; order_id → orders

## messages
`id`, `business_id` (FK), `conversation_id` (FK), `direction` string, `body` text, `status` string, `external_id` string, `error` text, `simulated` boolean, `step_key` string, `sent_at` dateTime

Clés/contraintes : business_id → businesss ; conversation_id → conversations

## confirmation_sessions
`id`, `business_id` (FK), `order_id` (FK), `conversation_id` (FK), `step` string, `status` string, `reminders_sent` unsignedTinyInteger, `next_reminder_at` dateTime, `last_step_sent` string, `completed_at` dateTime

Clés/contraintes : business_id → businesss ; order_id → orders ; conversation_id → conversations

## webhook_events
`id`, `provider` string, `business_id` (FK), `event_hash` string, `signature_valid` boolean, `payload` json, `processed_at` dateTime, `error` text

Clés/contraintes : business_id → businesss

## subscriptions
`id`, `business_id` (FK), `plan_id` (FK), `status` string, `activation_type` (`registration|paid|manual`), `starts_at` dateTime, `ends_at` dateTime

Clés/contraintes : business_id → businesss ; plan_id → subscription_plans

## subscription_events
Journal immuable des activations, changements, prolongations et désactivations : `id`, `business_id` (FK), `subscription_id` (FK nullable), `plan_id` (FK nullable), `admin_id` (FK nullable), `action`, `activation_type`, `starts_at`, `ends_at`, `reason`, `reason_details`, `comment`.

Clés/contraintes : business_id → businesses ; subscription_id → subscriptions ; plan_id → subscription_plans ; admin_id → users

## payments
`id`, `business_id` (FK), `plan_id` (FK), `subscription_id` (FK), `amount` unsignedBigInteger, `currency` string, `provider` string, `provider_ref` string, `status` string, `paid_at` dateTime, `meta` json

Clés/contraintes : business_id → businesss ; plan_id → subscription_plans ; subscription_id → subscriptions

Une activation manuelle n’insère aucune ligne dans `payments`; les revenus sont calculés uniquement depuis les paiements `paid`.

## notifications
`id`, `business_id` (FK), `user_id` (FK), `type` string, `title` string, `body` text, `read_at` dateTime

Clés/contraintes : business_id → businesss ; user_id → users

## activity_logs
`id`, `business_id` (FK), `user_id` (FK), `action` string, `subject_type` string, `subject_id` unsignedBigInteger, `ip` string, `meta` json

Clés/contraintes : business_id → businesss ; user_id → users

## contact_messages
`id`, `name` string, `email` string, `message` text, `ip` string

## claims
`id`, `business_id` (FK), `user_id` (FK), `number` string, `category` string, `subject` string, `status` string, `resolved_at` dateTime

Clés/contraintes : business_id → businesss ; user_id → users

## claim_messages
`id`, `business_id` (FK), `claim_id` (FK), `user_id` (FK), `author_role` string, `body` text

Clés/contraintes : business_id → businesss ; claim_id → claims ; user_id → users

Tables Laravel : `users` (+`password_reset_tokens`, `sessions`), `cache`, `jobs`.

## Correspondance avec la liste du cahier des charges
| Demandé | Réalisé |
|---|---|
| business_user | `business_members` |
| role_permissions | permissions stockées dans `business_members.permissions` (JSON) ; catalogue dans `permissions` |
| plan_features | `subscription_plans.features` (JSON) |
| order_modifications | `order_status_histories` (type `edit`) + `orders.change_count` |
| order_events | `order_status_histories` |
| delivery_otps | colonnes `otp_hash`, `otp_expires_at`, `otp_attempts` de `deliveries` (code haché) |
| automation_settings | `automation_scenarios.config` + `business_settings` |
| scheduled_reminders | `confirmation_sessions.next_reminder_at` + `reminders_sent` |
| whatsapp_accounts | `channel_connections` (jeton chiffré) |
| risk_settings | `business_settings` (clé `risk_rules`) |
| risk_assessments | `orders.risk_level` + `orders.risk_reasons` (détail des critères) |
| security_logs | `activity_logs` (actions `auth.*`, `webhook.invalid_signature`, `admin.*`) |
| contact_messages, claims, claim_messages | tables du même nom |
