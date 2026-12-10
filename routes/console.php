<?php

// Les tâches d'un module désactivé (App\Support\Modules) sont suspendues : ->when(…).

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Statistiques de visite : données de plus de 13 mois supprimées chaque nuit.
Schedule::call(fn () => app(\App\Services\SiteStatistics::class)->prune())->dailyAt('03:30')->name('statistiques:purge');

// Téléchargements du CV par code : IP effacées après 3 mois.
Schedule::call(fn () => \App\Models\CvAccessCodeUse::prune())->dailyAt('03:35')->name('cv:purge-ip');

// Machine SSH : échecs de connexion transmis au bannissement automatique, puis état
// réappliqué (adresses bannies, expirations des comptes), chaque minute.
Schedule::call(function () {
    $sandbox = app(\App\Services\Sandbox::class);
    if ($sandbox->isConfigured()) {
        $sandbox->processAuthFailures();
        $sandbox->sync();
        $sandbox->monitor();
    }
})->everyMinute()->when(fn () => \App\Support\Modules::enabled('machine_ssh'))->name('machine-ssh:synchroniser')->withoutOverlapping();
// … sauvegarde automatique, puis réinitialisation planifiée et rotation du mot de passe invité.
Schedule::call(fn () => app(\App\Services\Sandbox::class)->automaticBackup())->dailyAt('04:15')->when(fn () => \App\Support\Modules::enabled('machine_ssh'))->name('machine-ssh:sauvegarde');
Schedule::call(fn () => app(\App\Services\Sandbox::class)->scheduledReset())->dailyAt('04:30')->when(fn () => \App\Support\Modules::enabled('machine_ssh'))->name('machine-ssh:reinitialisation');
Schedule::call(fn () => app(\App\Services\Sandbox::class)->rotateGuestPassword())->dailyAt('04:45')->when(fn () => \App\Support\Modules::enabled('machine_ssh'))->name('machine-ssh:mot-de-passe-invite');
Schedule::call(fn () => \App\Models\SandboxConnection::prune())->dailyAt('03:45')->when(fn () => \App\Support\Modules::enabled('machine_ssh'))->name('machine-ssh:purge');

// Rappels des rendez-vous confirmés (la veille et 1 h avant).
Schedule::call(fn () => app(\App\Services\AppointmentReminders::class)->send())->everyFiveMinutes()->when(fn () => \App\Support\Modules::enabled('rendez_vous'))->name('rendez-vous:rappels');

// Google Agenda : périodes occupées importées (elles bloquent les créneaux de rendez-vous).
Schedule::call(fn () => app(\App\Services\GoogleCalendar::class)->syncBusy())->everyTenMinutes()->when(fn () => \App\Support\Modules::enabled('rendez_vous'))->name('rendez-vous:google-agenda');

// Supervision centralisée : alerte Discord si la copie locale (mode secours) devient inutilisable.
Schedule::call(fn () => app(\App\Services\SupervisionHealth::class)->alert(app(\App\Services\DiscordNotifier::class)))->everyFifteenMinutes()->name('supervision:etat');

// Maintenance : début et fin programmés appliqués (et notifiés) même sans visite.
Schedule::call(fn () => app(\App\Services\Maintenance::class)->isActive())->everyMinute()->name('maintenance:programmation');

// File d'attente : places des visiteurs inactifs libérées et visiteurs suivants admis.
Schedule::call(function () {
    $room = app(\App\Services\WaitingRoom::class);
    $room->isEnabled() ? $room->advance() : $room->prune();
})->everyMinute()->when(fn () => \App\Support\Modules::enabled('file_attente'))->name('file-attente:avancer');

// Comptes du personnel arrivés à leur date de désactivation programmée.
// Battement du planificateur, contrôlé par la page de diagnostic.
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever(\App\Services\Diagnostics::SCHEDULER_HEARTBEAT, now()->timestamp))->everyMinute()->name('diagnostic:battement');

Schedule::call(fn () => \App\Models\User::deactivateExpired())->everyMinute()->name('comptes:desactivation');
// … et avertis quelques jours avant (STAFF_DEACTIVATION_WARNING_DAYS).
Schedule::call(fn () => \App\Models\User::warnUpcomingDeactivations())->hourly()->name('comptes:avertissement');

// Bannissements d'adresses IP terminés depuis plus de 3 mois : supprimés chaque nuit.
Schedule::call(fn () => app(\App\Services\LoginBan::class)->prune())->dailyAt('03:40')->name('ip-bannies:purge');

// Formulaire de contact : codes de vérification de plus de 2 jours supprimés.
Schedule::call(fn () => \App\Models\ContactVerification::prune())->dailyAt('03:55')->name('contact:purge-verifications');

// Journal d'activité : archivé après 1 mois, supprimé définitivement après 3 mois.
Schedule::call(fn () => \App\Models\AuditLog::applyRetention())->dailyAt('03:50')->name('journal:conservation');

// Dépôts GitHub des projets : rafraîchis avant l'expiration du cache (12 h).
Schedule::call(fn () => app(\App\Services\GithubRepositories::class)->refreshAll())->everySixHours()->name('github:rafraichir');

// Bases de géolocalisation (DB-IP City/Country Lite) : mise à jour mensuelle, et au premier besoin.
Artisan::command('portfolio:geoip-update', function () {
    $ok = app(\App\Services\GeoIp::class)->update();
    $ok ? $this->info('Bases de géolocalisation mises à jour : '.dirname(\App\Services\GeoIp::path())) : $this->error('Téléchargement impossible (voir les logs).');
})->purpose('Télécharge les bases IP → pays / ville (DB-IP Lite, CC BY 4.0)');
Schedule::command('portfolio:geoip-update')->monthlyOn(3, '04:00')->name('geoip:update');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Configuration : comparaison avec .env.example (variables critiques, manquantes, inconnues…).
Artisan::command('portfolio:env-check {--production : Appliquer les règles de production quel que soit APP_ENV} {--strict : Échouer aussi sur les avertissements} {--all : Afficher aussi les informations}', function () {
    $result = app(\App\Services\EnvironmentCheck::class)->run($this->option('production') ? true : null);
    $labels = ['error' => '<fg=red>Erreur</>', 'warning' => '<fg=yellow>Avertissement</>', 'info' => '<fg=blue>Info</>'];

    $this->line('Configuration comparée à .env.example'.($result['production'] ? ' (règles de production)' : '').'.');
    $shown = array_filter($result['issues'], fn ($i) => $this->option('all') || $i['level'] !== 'info');
    if ($shown) {
        $this->table(['Niveau', 'Variable', 'Problème'], array_map(fn ($i) => [$labels[$i['level']], $i['key'], $i['message']], $shown));
    }

    $c = $result['counts'];
    $summary = "{$c['error']} erreur(s), {$c['warning']} avertissement(s), {$c['info']} information(s)".($c['info'] && ! $this->option('all') ? ' (--all pour les afficher)' : '').'.';
    $failed = $c['error'] > 0 || ($this->option('strict') && $c['warning'] > 0);
    $failed ? $this->error($summary) : $this->info($c['error'] + $c['warning'] + $c['info'] ? $summary : 'Configuration complète.');

    return $failed ? 1 : 0;
})->purpose('Compare la configuration (.env et environnement) avec .env.example');

// Activité GitHub affichée sur l'accueil (lue uniquement depuis le cache).
Schedule::call(fn () => app(\App\Services\GithubProfile::class)->refresh())->hourly()->when(fn () => \App\Support\Modules::enabled('github'))->name('github:profil');

// Page de statut publique : état des composants enregistré toutes les 5 minutes.
Schedule::call(fn () => app(\App\Services\StatusPage::class)->record())->everyFiveMinutes()->when(fn () => \App\Support\Modules::enabled('statut'))->name('statut:controle')->withoutOverlapping();

// Résumé hebdomadaire (e-mail aux administrateurs et Discord), le lundi matin.
Schedule::call(fn () => app(\App\Services\WeeklyDigest::class)->send())->weeklyOn(1, '08:00')->when(fn () => \App\Support\Modules::enabled('resume_hebdo'))->name('resume:hebdomadaire');
