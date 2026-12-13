<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SocialChannel;
use App\Models\SubscriptionPlan;
use App\Support\Statuses;
use Illuminate\Database\Seeder;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin' => 'Administrateur de la plateforme', 'owner' => 'Propriétaire de boutique', 'manager' => 'Gestionnaire de boutique', 'courier' => 'Livreur'] as $slug => $name) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }
        foreach (Statuses::PERMISSIONS as $key => $label) Permission::updateOrCreate(['key' => $key], ['label' => $label]);

        // Prix indicatifs, modifiables depuis l'administration.
        $plans = [
            ['decouverte', 'Découverte', 'Commandes manuelles, limitées', 0, 30, [], 1],
            ['starter', 'Starter', 'Assistant de confirmation, stats', 5000, 30, ['confirmation'], 2],
            ['business', 'Business', 'Automatisations, livreurs, rapports', 10000, 30, ['confirmation', 'couriers', 'reports'], 3],
            ['equipe', 'Équipe', 'Multi-utilisateurs, permissions', 15000, 30, ['confirmation', 'couriers', 'reports', 'team'], 4],
        ];
        foreach ($plans as [$slug, $name, $description, $price, $max, $features, $pos]) {
            SubscriptionPlan::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'description' => $description, 'price_xof' => $price, 'duration_days' => 30,
                'max_orders_per_month' => $max, 'features' => $features, 'position' => $pos,
            ]);
        }

        // supports_messaging = true UNIQUEMENT quand un connecteur réel existe dans le code.
        foreach ([['manual', 'Saisie manuelle', false], ['whatsapp', 'WhatsApp', true], ['facebook', 'Facebook', false], ['instagram', 'Instagram', false],
            ['tiktok', 'TikTok', false], ['form', 'Formulaire externe', false], ['api', 'API publique', false]] as [$key, $name, $msg]) {
            SocialChannel::updateOrCreate(['key' => $key], ['name' => $name, 'supports_messaging' => $msg]);
        }
    }
}
