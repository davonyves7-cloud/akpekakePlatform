<?php

return [
    'frontend_url' => trim(explode(',', env('FRONTEND_URL', 'http://localhost:5173'))[0]),
    'whatsapp' => [
        'graph_url' => env('WHATSAPP_GRAPH_URL', 'https://graph.facebook.com/v21.0'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'confirmation_template' => env('WHATSAPP_CONFIRMATION_TEMPLATE'),
        'template_lang' => env('WHATSAPP_TEMPLATE_LANG', 'fr'),
    ],
    'mobile_money' => [
        // Aucun prestataire n'est branché par défaut. Renseigner ces valeurs uniquement
        // après avoir contracté avec Flooz / TMoney / agrégateur et écrit l'adaptateur.
        'enabled' => (bool) env('MOBILE_MONEY_ENABLED', false),
        'provider' => env('MOBILE_MONEY_PROVIDER'),
        'api_key' => env('MOBILE_MONEY_API_KEY'),
    ],
];
