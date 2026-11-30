<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Modules activables du portfolio (administration → Modules).
 *
 * Un module désactivé disparaît complètement : ses routes (publiques et
 * d'administration) répondent 404, ses pages quittent le menu, l'accueil,
 * la recherche, le sitemap et le mode terminal, et ses tâches planifiées
 * sont suspendues. Ses données sont conservées.
 *
 * Le cœur (accueil, présentation, administration, comptes, sécurité) n'est pas un module.
 * Désactiver un module désactive aussi ceux qui en dépendent (« requires »).
 */
final class Modules
{
    public const SETTING = 'modules.disabled';

    /**
     * clé => [libellé, groupe, description, dépendances, clés de pages, motifs de noms de routes]
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3: list<string>, 4: list<string>, 5: list<string>}>
     */
    public const ALL = [
        // Parcours
        'formations'     => ['Formations', 'Parcours', 'Page Formations.', [], ['formations'], ['formations', 'admin.formations.*']],
        'experiences'    => ['Expériences', 'Parcours', 'Page Expériences.', [], ['experiences'], ['experiences', 'admin.experiences.*']],
        'diplomes'       => ['Diplômes', 'Parcours', 'Page Diplômes.', [], ['diplomes'], ['diplomes', 'admin.diplomes.*']],
        'certifications' => ['Certifications', 'Parcours', 'Page Certifications.', [], ['certifications'], ['certifications', 'admin.certifications.*']],
        'competences'    => ['Compétences', 'Parcours', 'Page Compétences et catégories.', [], ['competences'], ['competences', 'admin.competences.*']],
        'loisirs'        => ['Loisirs', 'Parcours', 'Page Loisirs.', [], ['loisirs'], ['loisirs', 'admin.loisirs.*']],
        'recommandations' => ['Recommandations', 'Parcours', 'Page Recommandations et liens d\'invitation des auteurs.', [], ['recommandations'], ['recommendations.*', 'admin.recommendations.*']],
        'cv'             => ['CV', 'Parcours', 'Téléchargement du CV et codes d\'accès.', [], [], ['cv.*', 'admin.profile.cv', 'admin.profile.cv-codes.*']],

        // Réalisations
        'projets'        => ['Projets', 'Réalisations', 'Projets, thèmes et images d\'aperçu des projets.', [], ['projets'], ['projects.*', 'admin.projets.*', 'admin.themes.*', 'og.project']],
        'github'         => ['Activité GitHub', 'Réalisations', 'Statistiques GitHub sur l\'accueil et fiches des dépôts sur les projets.', [], [], []],
        'veille'         => ['Veille', 'Réalisations', 'Articles de veille, relecture et brouillons partagés.', [], ['veille'], ['articles.*', 'admin.articles.*', 'og.article']],
        'veille_rss'     => ['Flux RSS', 'Réalisations', 'Flux Atom de la veille (/veille/flux.xml).', ['veille'], [], ['articles.feed']],
        'veille_series'  => ['Séries d\'articles', 'Réalisations', 'Regroupement d\'articles en séries avec navigation.', ['veille'], [], []],
        'veille_reactions' => ['Réactions aux articles', 'Réalisations', 'Boutons de réaction (👍 ❤️ 🔥…) sous les articles.', ['veille'], [], ['articles.reactions']],

        // Contact
        'contact'        => ['Contact', 'Contact', 'Formulaire de contact et messages reçus.', [], ['contact'], ['contact.*', 'admin.messages.*']],
        'rendez_vous'    => ['Rendez-vous', 'Contact', 'Prise de rendez-vous, disponibilités et Google Agenda.', [], ['rendez-vous'], ['appointments.*', 'admin.appointments.*']],

        // Recherche d'emploi
        'stage'          => ['Recherche de stage', 'Recherche d\'emploi', 'Suivi des entreprises contactées et remarques.', [], [], ['admin.internship.*']],
        'recruteur'      => ['Liens recruteur', 'Recherche d\'emploi', 'Pages de synthèse suivies envoyées avec les candidatures.', ['stage'], [], ['recruiter.*', 'admin.recruiter-links.*']],

        // Interactivité
        'recherche'      => ['Recherche', 'Interactivité', 'Recherche globale et palette Ctrl+K.', [], [], ['search']],
        'succes'         => ['Succès', 'Interactivité', 'Succès à débloquer en explorant le site.', [], [], ['achievements.*', 'admin.succes.*']],
        'easter_eggs'    => ['Easter eggs', 'Interactivité', 'Page secrète et ses déclencheurs.', [], [], ['easter-eggs.*', 'admin.easter-eggs.*']],
        'terminal'       => ['Mode terminal', 'Interactivité', 'Portfolio en ligne de commande et commandes personnalisées.', [], [], ['terminal', 'terminal.*', 'admin.terminal-commands.*']],
        'machine_ssh'    => ['Machine SSH', 'Interactivité', 'Machine Linux en libre accès, terminal web et défis Linux.', [], ['machine-ssh'], ['sandbox.*', 'admin.sandbox.*']],
        'ctf'            => ['Défis CTF', 'Interactivité', 'Drapeaux, indices et points sur la machine SSH.', ['machine_ssh'], [], ['sandbox.ctf.*']],

        // Site
        'anglais'        => ['Version anglaise', 'Site', 'Site en anglais sous /en, sélecteur de langue et traductions dans les formulaires.', [], [], ['en.*']],
        'statut'         => ['Page de statut', 'Site', 'Page /statut, historique de disponibilité et incidents.', [], [], ['status', 'status.json']],
        'pwa'            => ['Application installable', 'Site', 'Manifeste, icônes, service worker et page hors connexion.', [], [], ['pwa.*']],
        'file_attente'   => ['File d\'attente', 'Site', 'Salle d\'attente en cas d\'affluence.', [], [], ['waiting-room.*', 'admin.waiting-room.*']],

        // Suivi
        'statistiques'   => ['Statistiques', 'Suivi', 'Mesure d\'audience, bandeau de cookies et statistiques.', [], [], ['stats.*', 'admin.statistics', 'admin.statistics.*']],
        'resume_hebdo'   => ['Résumé hebdomadaire', 'Suivi', 'Résumé de l\'activité chaque lundi (e-mail, Discord).', ['statistiques'], [], ['admin.notifications.digest']],
        'audits'         => ['Audits qualité', 'Suivi', 'Scores Lighthouse et axe envoyés par l\'intégration continue.', [], [], ['admin.quality-audits']],
        'completude'     => ['Complétude du contenu', 'Suivi', 'Score de complétude et suggestions.', [], [], ['admin.content-audit']],
    ];

    /** Modules désactivés explicitement (sans les dépendances). @return list<string> */
    public static function disabledByChoice(): array
    {
        // Setting::get() garde déjà les réglages en mémoire pour la requête.
        return array_values(array_intersect((array) Setting::get(self::SETTING, []), array_keys(self::ALL)));
    }

    /** Module actif : activé, et toutes ses dépendances actives. */
    public static function enabled(string $key): bool
    {
        if (! isset(self::ALL[$key]) || in_array($key, self::disabledByChoice(), true)) {
            return ! isset(self::ALL[$key]); // clé inconnue : considérée comme le cœur, toujours actif
        }

        foreach (self::ALL[$key][3] as $parent) {
            if (! self::enabled($parent)) {
                return false;
            }
        }

        return true;
    }

    public static function disabled(string $key): bool
    {
        return ! self::enabled($key);
    }

    /** @param list<string> $disabled */
    public static function save(array $disabled): void
    {
        Setting::set(self::SETTING, array_values(array_intersect($disabled, array_keys(self::ALL))));
    }

    /** Modules qui dépendent (directement ou non) de $key. @return list<string> */
    public static function dependents(string $key): array
    {
        $children = array_keys(array_filter(self::ALL, fn ($m) => in_array($key, $m[3], true)));

        return array_values(array_unique([...$children, ...array_merge([], ...array_map(self::dependents(...), $children))]));
    }

    /** Module auquel appartient une route (null : cœur). La version anglaise (en.*) relève aussi du module de la page. */
    public static function forRoute(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        foreach (self::ALL as $key => $module) {
            if ($key === 'anglais') {
                continue;
            }
            foreach ($module[5] as $pattern) {
                // Motif le plus précis : un sous-module (ex. sandbox.ctf.*) passe avant son parent (sandbox.*).
                if (Str::is($pattern, $name) && ! self::moreSpecific($name, $key)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** Toutes les clés de module qui bloquent une route : module propre, plus la version anglaise pour en.*. @return list<string> */
    public static function forRouteAll(?string $name): array
    {
        if ($name === null) {
            return [];
        }
        $keys = [];
        if (str_starts_with($name, 'en.')) {
            $keys[] = 'anglais';
            $name = substr($name, 3);
        }
        if ($module = self::forRoute($name)) {
            $keys[] = $module;
        }

        return $keys;
    }

    /** Une autre définition de module couvre-t-elle cette route plus précisément ? */
    private static function moreSpecific(string $name, string $current): bool
    {
        foreach (self::ALL as $key => $module) {
            if ($key === $current || $key === 'anglais') {
                continue;
            }
            foreach ($module[5] as $pattern) {
                if (Str::is($pattern, $name) && in_array($current, self::ancestors($key), true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function ancestors(string $key): array
    {
        $parents = self::ALL[$key][3];

        return array_values(array_unique([...$parents, ...array_merge([], ...array_map(self::ancestors(...), $parents))]));
    }

    /** Module d'une page (clé de page), null si la page relève du cœur. */
    public static function forPage(string $pageKey): ?string
    {
        foreach (self::ALL as $key => $module) {
            if (in_array($pageKey, $module[4], true)) {
                return $key;
            }
        }

        return null;
    }

    public static function pageEnabled(string $pageKey): bool
    {
        $module = self::forPage($pageKey);

        return $module === null || self::enabled($module);
    }
}
