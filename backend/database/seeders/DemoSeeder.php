<?php

namespace Database\Seeders;

use App\Models\BusinessMember;
use App\Models\Claim;
use App\Models\ClaimMessage;
use App\Models\Courier;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\BusinessProvisioner;
use App\Services\ConfirmationEngine;
use App\Services\DeliveryService;
use App\Services\Notifier;
use App\Services\OrderService;
use App\Support\Tenant;
use Illuminate\Database\Seeder;

/**
 * DONNÉES DE DÉMONSTRATION (jamais en production) : php artisan db:seed --class=DemoSeeder
 * Tous les comptes ont le mot de passe  Demo!2026pass  (voir documentation/INSTALLATION.md).
 *   demo@akpekaka.test (propriétaire) · gestionnaire.demo@akpekaka.test · livreur.demo@akpekaka.test · livreur2.demo@akpekaka.test
 *   boutique expirée : expiree.demo@akpekaka.test
 */
class DemoSeeder extends Seeder
{
    private const PWD = 'Demo!2026pass';

    public function run(): void
    {
        if (app()->environment('production')) { $this->command?->error('DemoSeeder refusé en production.'); return; }
        $this->call(ReferenceSeeder::class);
        if (User::where('email', 'demo@akpekaka.test')->exists()) { $this->command?->warn('Données de démonstration déjà présentes.'); return; }

        $owner = User::create(['name' => 'Vendeur Démo', 'email' => 'demo@akpekaka.test', 'password' => self::PWD, 'role' => 'owner']);
        $b = app(BusinessProvisioner::class)->create($owner, '[DÉMO] Boutique Exemple', '+22890000000', 'equipe');
        Subscription::withoutGlobalScopes()->where('business_id', $b->id)->update(['ends_at' => now()->addMonth()]);

        Tenant::run($b, function () use ($b, $owner) {
            $mgr = User::create(['name' => 'Gestionnaire Démo', 'email' => 'gestionnaire.demo@akpekaka.test', 'password' => self::PWD, 'role' => 'manager']);
            BusinessMember::create(['business_id' => $b->id, 'user_id' => $mgr->id, 'role' => 'manager', 'permissions' => ['orders.view', 'orders.manage', 'customers.manage']]);

            $p1 = Product::create(['name' => '[Démo] Robe wax', 'sku' => 'DEMO-1', 'price' => 15000, 'stock' => 20]);
            $p2 = Product::create(['name' => '[Démo] Sac en cuir', 'sku' => 'DEMO-2', 'price' => 22000, 'stock' => 8]);
            $p3 = Product::create(['name' => '[Démo] Sandales', 'sku' => 'DEMO-3', 'price' => 8000, 'stock' => 0, 'is_available' => false]);

            $c1 = Courier::create(['user_id' => User::create(['name' => 'Livreur Démo', 'email' => 'livreur.demo@akpekaka.test', 'password' => self::PWD, 'role' => 'courier'])->id, 'name' => 'Livreur Démo', 'phone' => '+22891000001']);
            $c2 = Courier::create(['user_id' => User::create(['name' => 'Livreur Démo 2', 'email' => 'livreur2.demo@akpekaka.test', 'password' => self::PWD, 'role' => 'courier'])->id, 'name' => 'Livreur Démo 2', 'phone' => '+22891000002']);

            $svc = app(OrderService::class);
            $dlv = app(DeliveryService::class);
            $eng = app(ConfirmationEngine::class);
            $mk = fn ($n, $ph, $ch, $item, $extra = []) => $svc->create(array_merge(['customer_name' => "Client Démo $n", 'customer_phone' => $ph, 'channel' => $ch, 'delivery_fee' => 1000, 'items' => [$item]], $extra), $owner);

            // 1. En attente de réponse (message SIMULÉ)
            $o1 = $mk(1, '90 00 00 01', 'whatsapp', ['product_id' => $p1->id, 'quantity' => 1], ['district' => 'Tokoin', 'landmark' => 'Pharmacie Tokoin']);
            $eng->start($o1, $owner);
            // 2. Numéro incomplet : risque élevé, à vérifier
            $o2 = $mk(2, '9000', 'instagram', ['product_id' => $p2->id, 'quantity' => 2]);
            $svc->setConfirmation($o2, 'to_verify', $owner, 'Numéro incomplet : à contrôler');
            // 3. Confirmée et attribuée
            $o3 = $mk(3, '90 00 00 03', 'facebook', ['product_id' => $p1->id, 'quantity' => 2], ['district' => 'Bè', 'landmark' => 'Marché de Bè', 'availability' => 'afternoon']);
            $svc->validateManually($o3, $owner);
            $d3 = $svc->assign($o3->fresh(), $c1, $owner);
            // 4. Livrée (confirmation par le vendeur)
            $o4 = $mk(4, '90 00 00 04', 'whatsapp', ['product_id' => $p2->id, 'quantity' => 1], ['district' => 'Adidogomé', 'landmark' => 'École', 'availability' => 'morning']);
            $svc->validateManually($o4, $owner);
            $d4 = $svc->assign($o4->fresh(), $c1, $owner);
            $dlv->vendorConfirm($d4, $owner, 'Livrée (démo)');
            // 5. Confirmée mais livraison échouée
            $o5 = $mk(5, '90 00 00 05', 'tiktok', ['product_id' => $p1->id, 'quantity' => 1], ['district' => 'Agoè', 'landmark' => 'Station']);
            $svc->validateManually($o5, $owner);
            $d5 = $svc->assign($o5->fresh(), $c2, $owner);
            $dlv->fail($d5, 'absent', 'Téléphone éteint (démo)', $owner);
            // 6. Annulée
            $o6 = $mk(6, '90 00 00 06', 'manual', ['product_id' => $p3->id, 'quantity' => 1]);
            $svc->cancel($o6, $owner, 'Annulée (démo)');
            // 7. Sans réponse : expirée
            $o7 = $mk(7, '90 00 00 07', 'whatsapp', ['product_id' => $p1->id, 'quantity' => 1]);
            $svc->setConfirmation($o7, 'expired', null, 'Aucune réponse après les relances (démo)');

            Notifier::push('order_confirmed', 'Commande confirmée : '.$o3->reference, 'Client Démo 3 a confirmé sa commande.');
            Notifier::push('delivery_failed', 'Livraison échouée : '.$o5->reference, 'Motif : absent');
            Notifier::push('order_expired', 'Sans réponse : '.$o7->reference, 'Contactez le client manuellement.');
            Notifier::push('new_delivery', 'Nouvelle livraison attribuée', $o3->reference.' → Livreur Démo');

            $claim = Claim::create(['user_id' => $owner->id, 'category' => 'whatsapp', 'subject' => '[Démo] Message WhatsApp non distribué']);
            $claim->update(['number' => 'REC-'.str_pad((string) $claim->id, 5, '0', STR_PAD_LEFT)]);
            ClaimMessage::create(['claim_id' => $claim->id, 'user_id' => $owner->id, 'author_role' => 'vendor', 'body' => 'Un message de confirmation n’est pas parti (démo).']);
        });

        // Boutique à l'abonnement expiré : lecture seule, données conservées
        $o2 = User::create(['name' => 'Vendeur Expiré', 'email' => 'expiree.demo@akpekaka.test', 'password' => self::PWD, 'role' => 'owner']);
        $b2 = app(BusinessProvisioner::class)->create($o2, '[DÉMO] Boutique expirée', '+22890000009', 'starter');
        Tenant::run($b2, fn () => app(OrderService::class)->create(['customer_name' => 'Client Démo X', 'customer_phone' => '90 00 00 10', 'items' => [['name' => 'Article démo', 'quantity' => 1, 'unit_price' => 5000]]], $o2));
        Subscription::withoutGlobalScopes()->where('business_id', $b2->id)->update(['ends_at' => now()->subDays(3)]);
    }
}
