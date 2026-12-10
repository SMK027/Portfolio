<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use LeoFranz\SupervisionClient\SupervisionClient;
use Throwable;

/**
 * État de la plateforme de supervision centralisée et de sa copie locale (mêmes
 * règles que `php artisan supervision:status`) : page de diagnostic et alerte Discord.
 */
class SupervisionHealth
{
    /** Dernier état notifié sur Discord (une alerte par changement d'état). */
    protected const ALERTED_KEY = 'supervision.health.alerted';

    public function __construct(protected SupervisionClient $client) {}

    public function configured(): bool
    {
        return filled(config('supervision.url')) && filled(config('supervision.key'));
    }

    /**
     * @return array{state: string, message: string, reachable: bool, synced_at: ?Carbon, expires_at: ?Carbon,
     *               supervisors: int, badges: int, pending: int}
     */
    public function status(): array
    {
        // Appel distant : résultat gardé 30 s (rafraîchissement de la page de diagnostic).
        $reachable = Cache::remember('supervision.health.ping', 30, function () {
            try {
                return $this->client->ping();
            } catch (Throwable) {
                return false;
            }
        });
        $snapshot = $this->client->store()->snapshot();
        $pending = $this->client->store()->pendingCount();
        $maxAge = (int) config('supervision.fallback.max_age');
        $syncedAt = isset($snapshot['synced_at']) ? Carbon::parse($snapshot['synced_at']) : null;
        $expiresAt = $syncedAt && $maxAge ? $syncedAt->copy()->addHours($maxAge) : null;

        [$state, $message] = match (true) {
            ! $snapshot                      => ['error', 'Aucune copie locale : si la plateforme est injoignable, toute validation sera refusée.'],
            $expiresAt && now()->gte($expiresAt) => ['error', 'Copie locale expirée : si la plateforme est injoignable, toute validation sera refusée.'],
            ! $reachable                     => ['warning', 'Plateforme injoignable : les validations passent par la copie locale.'],
            $expiresAt && now()->gte($syncedAt->copy()->addMinutes((int) ($maxAge * 45))) => ['warning', 'La copie locale expire bientôt : vérifiez que le planificateur tourne.'],
            $pending > 0                     => ['warning', "{$pending} validation(s) locale(s) en attente de remontée."],
            default                          => ['ok', 'Plateforme joignable, copie locale à jour.'],
        };

        return [
            'state'       => $state,
            'message'     => $message,
            'reachable'   => $reachable,
            'synced_at'   => $syncedAt,
            'expires_at'  => $expiresAt,
            'supervisors' => count($snapshot['supervisors'] ?? []),
            'badges'      => collect($snapshot['supervisors'] ?? [])->whereNotNull('badge_hash')->count(),
            'pending'     => $pending,
        ];
    }

    /** Alerte Discord quand la copie locale devient inutilisable, puis quand elle est rétablie. */
    public function alert(DiscordNotifier $discord): void
    {
        if (! $this->configured()) {
            return;
        }
        $status = $this->status();
        $broken = $status['state'] === 'error';
        $wasBroken = Cache::get(self::ALERTED_KEY, false);
        if ($broken === $wasBroken) {
            return;
        }
        Cache::forever(self::ALERTED_KEY, $broken);

        $discord->notify('supervision', $broken ? 'Supervision : copie locale inutilisable' : 'Supervision : copie locale rétablie', $status['message'], [
            'Plateforme'       => $status['reachable'] ? 'joignable' : 'injoignable',
            'Dernière synchro' => $status['synced_at']?->diffForHumans() ?? 'jamais',
        ], route('admin.diagnostics'));
    }
}
