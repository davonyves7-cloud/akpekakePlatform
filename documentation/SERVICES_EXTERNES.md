# Services externes à configurer

## 1. WhatsApp Business Platform (Cloud API officielle de Meta)
Sans cela : **mode simulation** (aucun envoi).
1. Créer un compte Meta Business et une application « Business » sur https://developers.facebook.com.
2. Ajouter le produit **WhatsApp**, enregistrer un numéro professionnel (non utilisé sur l’appli WhatsApp classique).
3. Relever : **Phone number ID**, **WhatsApp Business Account ID**, créer un **jeton d’accès permanent** (utilisateur système).
4. Dans `backend/.env` : `WHATSAPP_APP_SECRET` (Paramètres de l’appli › De base) et `WHATSAPP_VERIFY_TOKEN` (chaîne aléatoire de votre choix).
5. Configurer le webhook chez Meta : URL `https://VOTRE-API/api/v1/webhooks/whatsapp`, jeton de vérification = `WHATSAPP_VERIFY_TOKEN`, abonner le champ **messages**. (En local, utiliser un tunnel HTTPS type ngrok.)
6. Dans l’application : *Paramètres › WhatsApp* → mode « Connecté », saisir Phone number ID et jeton.
7. **Modèle de message** : pour écrire à un client qui ne vous a pas écrit dans les 24 h, Meta impose un modèle approuvé. Créez dans le gestionnaire WhatsApp un modèle `Utility` en français avec 4 variables ({{1}} nom, {{2}} boutique, {{3}} montant…), attendez l’approbation, puis `WHATSAPP_CONFIRMATION_TEMPLATE=nom_du_modele` (variables envoyées : nom client, boutique, montant dû). Les réponses suivantes (boutons/texte) sont libres pendant 24 h.
8. Coûts : facturation par conversation par Meta ; suivez-la dans votre compte Meta (non gérée par AKPEKAKA).

## 2. Mobile Money (Flooz / TMoney)
Non branché. Il faut : contrat avec Moov Africa (Flooz) / Togocom (TMoney) ou un agrégateur agréé, identifiants API, URL de rappel. Ensuite : implémenter l’adaptateur dans `SubscriptionController::checkout`, un webhook de confirmation qui passe `payments.status` à `paid` et active l’abonnement, puis `MOBILE_MONEY_ENABLED=true`. D’ici là, l’administrateur enregistre les paiements reçus (*Admin › Paiements*).

## 3. E-mail (réinitialisation du mot de passe)
Par défaut `MAIL_MAILER=log` (les e-mails vont dans `backend/storage/logs/laravel.log`). Pour la production, renseigner SMTP (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`). Pour que le lien pointe vers le frontend, adapter l’URL de réinitialisation (`ResetPassword::createUrlUsing`) — à faire avant ouverture publique.

## 4. Hébergement, domaine, HTTPS, sauvegardes
Voir `DEPLOIEMENT.md`.
