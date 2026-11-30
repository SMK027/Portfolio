<?php

namespace App\Services;

use App\Models\StatusCheck;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Page de statut publique : état des composants déduit du diagnostic (sans aucun
 * détail technique), historique de disponibilité sur 90 jours et incidents.
 */
class StatusPage
{
    public const OPERATIONAL = 'operational';

    public const DEGRADED = 'degraded';

    public const OUTAGE = 'outage';

    public const MAINTENANCE = 'maintenance';

    public const DAYS = 90;

    /** Composant public => libellés des contrôles du diagnostic qui le composent. */
    public const COMPONENTS = [
        'site'    => ['Base de données', 'Cache'],
        'jobs'    => ['File d\'attente', 'Planificateur'],
        'email'   => ['E-mails'],
        'sandbox' => ['Machine SSH'],
    ];

    public function __construct(private Diagnostics $diagnostics, private Maintenance $maintenance)
    {
    }

    public static function label(string $component): string
    {
        return match ($component) {
            'site'    => __('Site web'),
            'jobs'    => __('Tâches de fond (notifications, rappels)'),
            'email'   => __('Formulaire de contact et e-mails'),
            'sandbox' => __('Machine SSH et terminal web'),
            default   => $component,
        };
    }

    /** État actuel de chaque composant. @return array<string, string> */
    public function current(): array
    {
        $checks = collect($this->diagnostics->run()['groups'])->flatten(1)->keyBy('label');
        $maintenance = $this->maintenance->isActive();

        return collect(self::COMPONENTS)
            // Machine SSH non configurée : composant masqué.
            ->reject(fn ($labels, $key) => $key === 'sandbox' && ($checks['Machine SSH']['value'] ?? null) === 'Non configurée')
            ->map(function (array $labels, string $key) use ($checks, $maintenance) {
                if ($maintenance && $key === 'site') {
                    return self::MAINTENANCE;
                }
                $states = collect($labels)->map(fn ($l) => $checks[$l]['status'] ?? 'ok');

                return $states->contains('error') ? self::OUTAGE : ($states->contains('warning') ? self::DEGRADED : self::OPERATIONAL);
            })
            ->all();
    }

    /** Contrôle planifié : enregistre l'état courant et purge l'historique ancien. */
    public function record(): array
    {
        $now = now();
        $current = $this->current();
        foreach ($current as $component => $status) {
            StatusCheck::create(['component' => $component, 'status' => $status, 'checked_at' => $now]);
        }
        StatusCheck::where('checked_at', '<', $now->copy()->subDays(self::DAYS + 1))->delete();

        return $current;
    }

    /** Dernier état enregistré par composant (sans relancer le diagnostic). @return array<string, string> */
    public function latest(): array
    {
        $last = StatusCheck::max('checked_at');
        if (! $last) {
            return [];
        }

        return StatusCheck::where('checked_at', $last)->pluck('status', 'component')->all();
    }

    public static function overall(array $states): string
    {
        $states = collect($states);

        return match (true) {
            $states->contains(self::OUTAGE)      => self::OUTAGE,
            $states->contains(self::DEGRADED)    => self::DEGRADED,
            $states->contains(self::MAINTENANCE) => self::MAINTENANCE,
            default                              => self::OPERATIONAL,
        };
    }

    /**
     * Pour chaque jour des 90 derniers : pire état et disponibilité ; plus le taux global.
     *
     * @return array{days: list<array{date: Carbon, status: ?string, uptime: ?float}>, uptime: ?float}
     */
    public function history(string $component): array
    {
        $since = today()->subDays(self::DAYS - 1);
        $rows = StatusCheck::where('component', $component)->where('checked_at', '>=', $since)
            ->get(['status', 'checked_at'])
            ->groupBy(fn ($c) => $c->checked_at->toDateString());

        $days = [];
        for ($date = $since->copy(); $date->lte(today()); $date->addDay()) {
            $checks = $rows->get($date->toDateString(), collect());
            $days[] = [
                'date'   => $date->copy(),
                'status' => $checks->isEmpty() ? null : self::overall($checks->pluck('status')->all()),
                'uptime' => $this->uptime($checks),
            ];
        }

        return ['days' => $days, 'uptime' => $this->uptime($rows->flatten())];
    }

    /**
     * Incidents : périodes consécutives d'état dégradé ou de panne (les plus récents d'abord).
     *
     * @return Collection<int, array{component: string, status: string, started_at: Carbon, ended_at: ?Carbon}>
     */
    public function incidents(int $days = 30): Collection
    {
        $incidents = collect();
        StatusCheck::where('checked_at', '>=', now()->subDays($days))
            ->orderBy('checked_at')->get()
            ->groupBy('component')
            ->each(function (Collection $checks, string $component) use ($incidents) {
                $open = null;
                foreach ($checks as $check) {
                    $bad = in_array($check->status, [self::DEGRADED, self::OUTAGE], true);
                    if ($bad && ! $open) {
                        $open = ['component' => $component, 'status' => $check->status, 'started_at' => $check->checked_at, 'ended_at' => null];
                    } elseif ($bad && $check->status === self::OUTAGE) {
                        $open['status'] = self::OUTAGE;
                    } elseif (! $bad && $open) {
                        $incidents->push(array_merge($open, ['ended_at' => $check->checked_at]));
                        $open = null;
                    }
                }
                if ($open) {
                    $incidents->push($open);
                }
            });

        return $incidents->sortByDesc(fn ($i) => $i['started_at'])->values();
    }

    private function uptime(Collection $checks): ?float
    {
        if ($checks->isEmpty()) {
            return null;
        }
        // La maintenance annoncée ne compte pas comme indisponibilité.
        $up = $checks->filter(fn ($c) => $c->status !== self::OUTAGE)->count();

        return round($up * 100 / $checks->count(), 2);
    }
}
