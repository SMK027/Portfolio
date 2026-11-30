<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Commandes intégrées du mode terminal (resources/js/terminal.js) et leurs réglages
 * modifiables en administration : activation, description affichée par « help »,
 * masquage, et texte des commandes « clin d'œil ».
 */
final class TerminalBuiltins
{
    public const SETTING = 'terminal.builtins';

    public const WELCOME_SETTING = 'terminal.welcome';

    /** nom => [description par défaut (null : absente de help), message par défaut modifiable (null : non modifiable)] */
    public const ALL = [
        'help'            => ['liste des commandes', null],
        'ls'              => ['contenu du dossier (ls projets)', null],
        'cd'              => ['changer de dossier (cd veille, cd ..)', null],
        'pwd'             => [null, null],
        'cat'             => ['afficher un fichier ou un élément (cat a-propos.txt)', null],
        'open'            => ['ouvrir un élément ou une page du site (open projets)', null],
        'whoami'          => ['qui suis-je ?', null],
        'contact'         => ['me contacter', null],
        'cv'              => ['ouvrir mon CV', null],
        'reseaux'         => ['mes réseaux', null],
        'competences'     => ['compétences', null],
        'projets'         => ['projets', null],
        'veille'          => ['articles de veille', null],
        'experiences'     => ['expériences', null],
        'formations'      => ['formations', null],
        'recommandations' => ['recommandations', null],
        'neofetch'        => ['résumé du système', null],
        'ssh'             => ['se connecter à la vraie machine Linux', null],
        'history'         => [null, null],
        'echo'            => [null, null],
        'date'            => [null, null],
        'clear'           => ['effacer l\'écran', null],
        'sudo'            => [null, '{user} n\'apparaît pas dans le fichier sudoers. Cet incident sera signalé. 😉'],
        'rm'              => [null, 'rm: suppression refusée — le portfolio tient à son contenu.'],
        'exit'            => ['revenir au site', null],
    ];

    /** Toujours actives : sans elles, le terminal devient inutilisable. */
    public const LOCKED = ['help', 'exit'];

    public const DEFAULT_WELCOME = "Bienvenue dans le terminal de {nom}.\nTapez help pour la liste des commandes, exit pour revenir au site.";

    /**
     * Réglages effectifs de chaque commande intégrée.
     *
     * @return array<string, array{enabled: bool, hidden: bool, description: ?string, message: ?string, default_description: ?string, default_message: ?string, locked: bool}>
     */
    public static function settings(): array
    {
        $stored = (array) Setting::get(self::SETTING, []);

        return collect(self::ALL)->map(function (array $defaults, string $name) use ($stored) {
            [$description, $message] = $defaults;
            $custom = (array) ($stored[$name] ?? []);
            $locked = in_array($name, self::LOCKED, true);

            return [
                'enabled'             => $locked || ($custom['enabled'] ?? true),
                'hidden'              => ! $locked && ($custom['hidden'] ?? false),
                'description'         => filled($custom['description'] ?? null) ? $custom['description'] : $description,
                'message'             => $message === null ? null : (filled($custom['message'] ?? null) ? $custom['message'] : $message),
                'default_description' => $description,
                'default_message'     => $message,
                'locked'              => $locked,
            ];
        })->all();
    }

    /** @param array<string, array> $input */
    public static function save(array $input, ?string $welcome): void
    {
        $stored = [];
        foreach (self::ALL as $name => [$description, $message]) {
            $row = (array) ($input[$name] ?? []);
            $stored[$name] = array_filter([
                'enabled'     => in_array($name, self::LOCKED, true) || ! empty($row['enabled']),
                'hidden'      => ! empty($row['hidden']),
                // Valeur identique à celle par défaut : non stockée (suit les évolutions du code).
                'description' => filled($row['description'] ?? null) && trim($row['description']) !== $description ? trim($row['description']) : null,
                'message'     => $message !== null && filled($row['message'] ?? null) && trim($row['message']) !== $message ? trim($row['message']) : null,
            ], fn ($v) => $v !== null);
        }

        Setting::set(self::SETTING, $stored);
        Setting::set(self::WELCOME_SETTING, filled($welcome) && trim($welcome) !== self::DEFAULT_WELCOME ? trim($welcome) : null);
    }

    public static function welcome(): string
    {
        return (string) (Setting::get(self::WELCOME_SETTING) ?: self::DEFAULT_WELCOME);
    }
}
