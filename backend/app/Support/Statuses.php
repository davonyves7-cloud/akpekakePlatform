<?php

namespace App\Support;

class Statuses
{
    public const CONFIRMATION = ['pending', 'message_sent', 'awaiting_reply', 'confirmed', 'to_verify', 'cancelled', 'expired'];
    public const DELIVERY = ['not_prepared', 'ready', 'assigned', 'out_for_delivery', 'delivered', 'failed', 'returned'];
    public const CHANNELS = ['manual', 'whatsapp', 'facebook', 'instagram', 'tiktok', 'form', 'api'];
    public const PERMISSIONS = [
        'orders.view' => 'Voir les commandes',
        'orders.manage' => 'Créer et modifier les commandes',
        'customers.manage' => 'Gérer les clients',
        'products.manage' => 'Gérer les produits',
        'couriers.manage' => 'Gérer les livreurs',
        'deliveries.manage' => 'Suivre et attribuer les livraisons',
        'conversations.manage' => 'Conversations et messages',
        'automations.manage' => 'Configurer les automatisations',
        'reports.view' => 'Voir les rapports',
        'settings.manage' => 'Paramètres de la boutique',
    ];
}
