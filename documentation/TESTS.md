# Tests
Lancer : `run-tests.bat` (ou `php artisan test` dans `backend`, `npm test` dans `frontend`). Voir `ETAT_DU_PROJET.md` : les tests PHP n’ont pas encore été exécutés.

| Scénario du cahier des charges | Test |
|---|---|
| 1. Création + confirmation client | `ConfirmationFlowTest::test_scenario1…` |
| 2. Client sans réponse | `…test_scenario2…` (2 relances max puis « expirée », jamais confirmée) |
| 3. Demande de modification | `…test_scenario3…` |
| 4. Annulation | `…test_scenario4…` |
| 5. Confirmé mais livraison échouée | `DeliveryTest::test_scenario5…` |
| 6. Livraison avec OTP | `DeliveryTest::test_scenario6…` (+ code erroné, 5 essais max) |
| 7. Gestionnaire sans permission | `SecurityTest::test_scenario7…` |
| 8. Boutique A → données boutique B | `SecurityTest::test_scenario8…` |
| 9. Échec d’envoi WhatsApp | `ConfirmationFlowTest::test_scenario9…` |
| 10. Abonnement expiré | `SecurityTest::test_scenario10…` |
Autres : risque (`RiskAnalyzerTest`), signature webhook + idempotence, secrets jamais renvoyés, paiement non simulé, quota Découverte, offres/fonctionnalités, admin sans accès aux conversations, livreur cloisonné.
Frontend (`src/test/app.test.jsx`) : formats, erreur de connexion, redirection par rôle, gardes.
