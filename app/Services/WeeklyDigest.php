<?php

namespace App\Services;

use App\Mail\WeeklyDigestMail;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Résumé hebdomadaire de l'activité du site (lundi matin) : visites, contacts,
 * rendez-vous, CV, succès, sécurité et disponibilité. Envoyé par e-mail aux
 * administrateurs actifs (réglage digest.email) et sur Discord (événement weekly_digest).
 */
class WeeklyDigest
{
    public const EMAIL_SETTING = 'digest.email';

    public function __construct(
        private SiteStatistics $statistics,
        private SafeMailer $mailer,
        private DiscordNotifier $discord,
        private StatusPage $status,
    ) {
    }

    /** @return array<string, mixed> */
    public function collect(): array
    {
        $since = now()->subDays(7);
        $stats = $this->statistics->summary(7);
        $count = fn (string $table, string $column = 'created_at', ?callable $scope = null) => Schema::hasTable($table)
            ? (int) DB::table($table)->where($column, '>=', $since)->when($scope, $scope)->count()
            : 0;

        $uptimes = collect(array_keys($this->status->latest()))
            ->mapWithKeys(fn ($c) => [StatusPage::label($c) => $this->status->history($c)['days']])
            ->map(function ($days) {
                $week = collect($days)->slice(-7)->pluck('uptime')->filter(fn ($u) => $u !== null);

                return $week->isEmpty() ? null : round($week->avg(), 2);
            })->filter(fn ($u) => $u !== null);

        return [
            'from'      => $since,
            'to'        => now(),
            'views'     => $stats['views'],
            'visitors'  => $stats['visitors'],
            'viewsTrend' => $stats['previousViews'] ? (int) round(($stats['views'] - $stats['previousViews']) * 100 / $stats['previousViews']) : null,
            'topPages'  => collect($stats['topPages'])->take(5)->map(fn ($p) => ['title' => $p->title ?? $p->path, 'views' => (int) $p->views])->all(),
            'referrers' => collect($stats['referrers'] ?? [])->take(5)->map(fn ($r) => ['host' => $r->referrer_host, 'views' => (int) $r->views])->values()->all(),
            'contacts'  => $count('contact_messages'),
            'appointments' => $count('appointments'),
            'cvDownloads'  => $count('cv_access_code_uses'),
            'achievements' => $count('achievement_unlocks', 'unlocked_at'),
            'recommendations' => $count('recommendations'),
            'ipBans'    => $count('ip_bans'),
            'incidents' => $this->status->incidents(7)->count(),
            'uptimes'   => $uptimes->all(),
        ];
    }

    public function emailEnabled(): bool
    {
        return (bool) Setting::get(self::EMAIL_SETTING, true);
    }

    /** Envoie le résumé sur les canaux actifs ; renvoie le nombre d'envois. */
    public function send(): int
    {
        $digest = $this->collect();
        $sent = 0;

        if ($this->emailEnabled()) {
            User::whereIn('global_role', ['admin', 'superadmin'])->where('is_active', true)->whereNotNull('email')
                ->each(function (User $admin) use ($digest, &$sent) {
                    $sent += (int) $this->mailer->queue($admin->email, new WeeklyDigestMail($digest), 'résumé hebdomadaire');
                });
        }

        if ($this->discord->wants('weekly_digest')) {
            $this->discord->notify('weekly_digest', 'Résumé de la semaine', sprintf(
                'Du %s au %s',
                $digest['from']->translatedFormat('j F'),
                $digest['to']->translatedFormat('j F Y'),
            ), [
                'Pages vues'      => $digest['views'].($digest['viewsTrend'] !== null ? sprintf(' (%+d %%)', $digest['viewsTrend']) : ''),
                'Visiteurs'       => (string) $digest['visitors'],
                'Messages'        => (string) $digest['contacts'],
                'Rendez-vous'     => (string) $digest['appointments'],
                'CV téléchargés'  => (string) $digest['cvDownloads'],
                'Succès débloqués' => (string) $digest['achievements'],
                'IP bannies'      => (string) $digest['ipBans'],
                'Incidents'       => (string) $digest['incidents'],
                'Pages populaires' => collect($digest['topPages'])->map(fn ($p) => "{$p['title']} ({$p['views']})")->implode("\n"),
            ], route('admin.statistics'));
            $sent++;
        }

        return $sent;
    }
}
