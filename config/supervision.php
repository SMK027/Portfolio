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

    // Noms des champs lus par le middleware « supervised » et le composant <x-supervision::fields />.
    'fields' => [
        'identifier' => 'supervisor_identifier',
        'pin' => 'supervisor_pin',
    ],

    /*
     * Interface : formulaire commun d'identification superviseur.
     * Aucun style n'est imposé : chaque élément reçoit les classes ci-dessous (vides par défaut),
     * à adapter au framework CSS de l'application (Bootstrap, Tailwind…). Publier les vues reste possible.
     */
    'ui' => [
        // Préfixe des routes de la page de validation (GET/POST /supervision/validation/{id}).
        'route_prefix' => 'supervision',
        'route_middleware' => ['web'],

        // Gabarit de l'application qu'étend la page de validation (null = page HTML autonome) et section remplie.
        'layout' => null,
        'section' => 'content',

        // Feuille de style minimale du package, injectée dans la page autonome et le composant (false = aucune).
        'stylesheet' => false,

        // Proposer « Valider sur mobile » (application mobile des superviseurs) sur la page de validation.
        'mobile' => (bool) env('SUPERVISION_MOBILE', true),

        // Durée de validité (minutes) d'une demande de validation en attente.
        'ttl' => 10,

        'classes' => [
            'page' => '',          // conteneur de la page de validation
            'title' => '',
            'summary' => '',       // rappel de l'opération demandée
            'form' => '',
            'fieldset' => '',
            'legend' => '',
            'group' => '',         // bloc libellé + champ
            'label' => '',
            'input' => '',
            'input_error' => '',   // ajoutée au champ en erreur (ex. « is-invalid »)
            'help' => '',
            'error' => '',
            'actions' => '',
            'submit' => '',
            'cancel' => '',
        ],
    ],

    // Supprimer côté plateforme les permissions qui ne sont plus déclarées ici.
    'prune_permissions' => false,
];
