<?php

return [
    // URL de la plateforme centrale et clé d'API de cette application.
    'url' => env('SUPERVISION_URL'),
    'key' => env('SUPERVISION_KEY'),

    // Délai max (secondes) avant de basculer sur le fallback local.
    'timeout' => (float) env('SUPERVISION_TIMEOUT', 3),

    // Fallback local : vérification sur la dernière synchronisation si l'API est injoignable.
    'fallback' => [
        'enabled' => env('SUPERVISION_FALLBACK', true),
        // Âge maximum (heures) de la copie locale utilisable en fallback ; null = illimité.
        'max_age' => env('SUPERVISION_FALLBACK_MAX_AGE', 168),
        'max_attempts' => 5,
        'lock_seconds' => 900,
    ],

    // Dossier contenant la copie locale (snapshot) et les validations en attente de remontée.
    'storage_path' => env('SUPERVISION_STORAGE_PATH', storage_path('app/private/supervision')),

    // Fréquence de synchronisation planifiée (expression cron) ; null pour désactiver.
    'schedule' => env('SUPERVISION_SCHEDULE', '*/5 * * * *'),

    /*
     * Catalogue des opérations supervisées (App\Support\ServicePermissions::supervisable()), déclaré à la plateforme par `php artisan supervision:sync`.
     * 'posts.delete' => 'Supprimer un article'
     * ou 'posts.delete' => ['label' => 'Supprimer un article', 'group' => 'Articles', 'description' => '…']
     */
    'permissions' => \App\Support\ServicePermissions::catalog(),

    // Supprimer côté plateforme les permissions qui ne sont plus déclarées ici.
    'prune_permissions' => false,
];
