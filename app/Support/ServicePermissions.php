<?php

namespace App\Support;

/**
 * Autorisations attribuables aux comptes de service (API) et aux bots (panel),
 * regroupées dans l'ordre du menu de navigation.
 */
final class ServicePermissions
{
    public const GROUPS = [
        'Présentation' => [
            'profile.read'  => 'Consulter la présentation (identité, à propos, réseaux)',
            'profile.write' => 'Modifier la présentation',
        ],
        'Formations' => self::CRUD['educations'],
        'Expériences' => self::CRUD['experiences'],
        'Diplômes' => self::CRUD['diplomas'],
        'Certifications' => self::CRUD['certifications'],
        'Compétences' => self::CRUD['skills'],
        'Loisirs' => self::CRUD['hobbies'],
        'Thèmes' => self::CRUD['themes'],
        'Projets' => [
            'projects.read'   => 'Lire les projets',
            'projects.write'  => 'Créer et modifier des projets',
            'projects.delete' => 'Supprimer des projets',
        ],
        'Articles de veille' => [
            'articles.read'    => 'Lire les articles (brouillons compris)',
            'articles.write'   => 'Créer et modifier des articles, y compris l\'auteur et les co-auteurs (brouillons, soumission à validation)',
            'articles.publish' => 'Publier, programmer, dépublier et épingler des articles',
            'articles.delete'  => 'Supprimer des articles',
        ],
        'Recherche de stage' => [
            'internship.read'           => 'Consulter et exporter le suivi de recherche de stage (entreprises et remarques)',
            'internship.create'         => 'Ajouter des entreprises contactées',
            'internship.update'         => 'Modifier des entreprises contactées',
            'internship.delete'         => 'Supprimer des entreprises contactées',
            'internship_remarks.create' => 'Ajouter des remarques sur la recherche de stage',
            'internship_remarks.update' => 'Modifier des remarques sur la recherche de stage',
            'internship_remarks.delete' => 'Supprimer des remarques sur la recherche de stage',
        ],
        'Statistiques' => [
            'stats.read' => 'Consulter les statistiques de visite',
        ],
        'Annonces' => [
            'announcements.read'   => 'Lire les annonces',
            'announcements.write'  => 'Créer et modifier des annonces',
            'announcements.delete' => 'Supprimer des annonces',
        ],
        'Succès' => [
            'achievements.read'   => 'Consulter les succès et leurs statistiques de déblocage',
            'achievements.write'  => 'Modifier les réglages et les succès',
            'achievements.delete' => 'Supprimer des succès et effacer la progression des visiteurs',
        ],
        'Easter eggs' => [
            'easter_eggs.read'   => 'Consulter la page d\'easter eggs et ses réglages (déclencheurs compris)',
            'easter_eggs.write'  => 'Modifier les réglages et les éléments de la page d\'easter eggs',
            'easter_eggs.delete' => 'Supprimer des éléments de la page d\'easter eggs',
        ],
        'Messages' => [
            'messages.read'   => 'Lire les messages de contact (données personnelles)',
            'messages.delete' => 'Supprimer des messages de contact',
        ],
        'Recommandations' => [
            'recommendations.read'   => 'Consulter les recommandations et les invitations (liens compris)',
            'recommendations.write'  => 'Créer des invitations, modérer et modifier les recommandations',
            'recommendations.delete' => 'Supprimer des recommandations',
        ],
        'Rendez-vous' => [
            'appointments.read'   => 'Consulter les rendez-vous (données personnelles) et les disponibilités',
            'appointments.write'  => 'Confirmer ou refuser les rendez-vous, modifier les disponibilités',
            'appointments.delete' => 'Supprimer des rendez-vous',
        ],
        'Pages & visibilité' => [
            'pages.read'  => 'Consulter les pages et leur visibilité',
            'pages.write' => 'Modifier les pages (titres, introductions, public / privé)',
        ],
        'Import / export' => [
            'content.export' => 'Exporter le contenu (JSON)',
            'content.import' => 'Importer du contenu (JSON)',
        ],
        'Référencement' => [
            'seo.read'  => 'Consulter les réglages de référencement',
            'seo.write' => 'Modifier le référencement (indexation par les moteurs)',
        ],
        'Mode terminal' => self::CRUD['terminal'],
        'Modules' => [
            'modules.manage' => 'Activer et désactiver les modules du portfolio',
        ],
        'Audits qualité' => [
            'audits.write' => 'Envoyer les résultats des audits Lighthouse et axe (intégration continue)',
        ],
        'Maintenance' => [
            'maintenance.read'   => 'Consulter l\'état du mode maintenance',
            'maintenance.manage' => 'Activer, programmer et désactiver le mode maintenance',
            'maintenance.bypass' => 'Accéder aux pages publiques pendant une maintenance',
        ],
        'File d\'attente' => [
            'waiting_room.read'   => 'Consulter l\'état de la file d\'attente',
            'waiting_room.manage' => 'Régler, déclencher et lever la file d\'attente',
        ],
        'Comptes' => [
            'users.read'   => 'Consulter la liste des comptes',
            'users.write'  => 'Créer et modifier des comptes contributeurs (jamais d\'administrateurs)',
            'users.delete' => 'Supprimer des comptes contributeurs',
        ],
    ];

    /**
     * Opérations que seuls les superviseurs peuvent valider (jamais attribuées
     * à un bot ni à un compte), pour des actions sensibles des administrateurs.
     */
    public const SUPERVISION_ONLY = [
        'Sécurité' => [
            'ip_bans.self' => 'Bannir sa propre adresse IP (super-administrateurs)',
        ],
        'Limitation de débit' => [
            'throttle.bypass' => 'Débloquer une requête refusée pour « trop de requêtes » (erreur 429), hors connexion et double authentification',
        ],
        'Formulaire de contact' => [
            'contact.skip_verification' => 'Envoyer un message de contact sans le code de vérification reçu par e-mail',
        ],
        // Pages des super-administrateurs, ouvertes requête par requête aux autres comptes
        'Super-administration' => [
            'audit.read'               => 'Consulter le journal d\'activité et l\'historique d\'une IP',
            'audit.purge'              => 'Purger le journal d\'activité',
            'diagnostics.read'         => 'Consulter le diagnostic du serveur',
            'ip_bans.manage'           => 'Gérer les adresses IP bannies et les pays bloqués',
            'notifications.manage'     => 'Gérer les notifications Discord (URL du webhook comprise)',
            'login_path.manage'        => 'Modifier l\'adresse de la page de connexion',
            'sandbox.manage'           => 'Administrer la machine SSH bac à sable',
            'service_accounts.manage'  => 'Gérer les comptes de service, les bots et leurs codes',
            'supervisors.manage'       => 'Gérer les superviseurs',
            'two_factor.reset'         => 'Réinitialiser la double authentification d\'un compte contributeur',
        ],
    ];

    /**
     * Opérations réservées aux super-administrateurs : débloquables pour tout
     * autre compte (administrateurs compris), par un superviseur super-administrateur
     * qui n'est pas le demandeur.
     */
    public const SUPER_ADMIN = [
        'audit.read', 'audit.purge', 'diagnostics.read', 'ip_bans.manage', 'notifications.manage',
        'login_path.manage', 'sandbox.manage', 'service_accounts.manage', 'supervisors.manage', 'two_factor.reset',
    ];

    /** @param list<string> $operations */
    public static function superAdminOnly(array $operations): bool
    {
        return $operations !== [] && array_diff($operations, self::SUPER_ADMIN) === [];
    }

    /** Sections de contenu à lecture / écriture / suppression. */
    private const CRUD = [
        'educations'     => ['educations.read' => 'Lire les formations', 'educations.write' => 'Créer et modifier des formations', 'educations.delete' => 'Supprimer des formations'],
        'experiences'    => ['experiences.read' => 'Lire les expériences', 'experiences.write' => 'Créer et modifier des expériences', 'experiences.delete' => 'Supprimer des expériences'],
        'diplomas'       => ['diplomas.read' => 'Lire les diplômes', 'diplomas.write' => 'Créer et modifier des diplômes', 'diplomas.delete' => 'Supprimer des diplômes'],
        'certifications' => ['certifications.read' => 'Lire les certifications', 'certifications.write' => 'Créer et modifier des certifications', 'certifications.delete' => 'Supprimer des certifications'],
        'skills'         => ['skills.read' => 'Lire les compétences', 'skills.write' => 'Créer et modifier des compétences', 'skills.delete' => 'Supprimer des compétences'],
        'hobbies'        => ['hobbies.read' => 'Lire les loisirs', 'hobbies.write' => 'Créer et modifier des loisirs', 'hobbies.delete' => 'Supprimer des loisirs'],
        'terminal'       => ['terminal.read' => 'Consulter les commandes du mode terminal', 'terminal.write' => 'Créer et modifier les commandes du mode terminal (intégrées comprises)', 'terminal.delete' => 'Supprimer des commandes personnalisées du mode terminal'],
        'themes'         => ['themes.read' => 'Lire les thèmes', 'themes.write' => 'Créer et modifier des thèmes', 'themes.delete' => 'Supprimer des thèmes'],
    ];

    /** Autorisations utilisables via l'API ; les autres ne servent qu'aux bots (panel). */
    public const API = [
        'articles.read', 'articles.write', 'articles.publish', 'articles.delete',
        'projects.read', 'projects.write', 'projects.delete',
        'announcements.read', 'announcements.write', 'announcements.delete',
        'messages.read', 'content.export', 'content.import', 'maintenance.read', 'maintenance.manage',
        'waiting_room.read', 'waiting_room.manage',
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(array_merge(...array_values(self::GROUPS)));
    }

    /** Opérations qu'un superviseur peut valider. @return array<string, array<string, string>> */
    public static function supervisable(): array
    {
        return array_merge(self::GROUPS, self::SUPERVISION_ONLY);
    }

    /**
     * Catalogue déclaré à la plateforme de supervision centralisée (config/supervision.php).
     *
     * @return array<string, array{label: string, group: string}>
     */
    public static function catalog(): array
    {
        $catalog = [];
        foreach (self::supervisable() as $group => $permissions) {
            foreach ($permissions as $key => $label) {
                $catalog[$key] = ['label' => $label, 'group' => $group];
            }
        }

        return $catalog;
    }

    public static function label(string $permission): string
    {
        return array_merge(...array_values(self::supervisable()))[$permission] ?? $permission;
    }

    public static function isApi(string $permission): bool
    {
        return in_array($permission, self::API, true);
    }
}
