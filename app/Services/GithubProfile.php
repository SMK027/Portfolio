<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Activité GitHub publique du propriétaire du site (compte déduit du lien GitHub
 * du profil) : dépôts, étoiles, langages et dernières contributions.
 * Rafraîchie par le planificateur ; la page d'accueil ne lit que le cache.
 */
class GithubProfile
{
    public const CACHE_KEY = 'github:profile';

    /** Compte GitHub du profil, ou null s'il n'y a pas de lien GitHub. */
    public static function username(): ?string
    {
        foreach (Profile::current()->socialLinks() as $link) {
            $parts = parse_url($link['url']);
            if (in_array(strtolower($parts['host'] ?? ''), ['github.com', 'www.github.com'], true)
                && preg_match('#^/([A-Za-z0-9-]{1,39})/?$#', $parts['path'] ?? '', $m)) {
                return $m[1];
            }
        }

        return null;
    }

    /** Données en cache (null tant qu'aucune récupération n'a réussi). */
    public function cached(): ?array
    {
        if (\App\Support\Modules::disabled('github')) {
            return null;
        }
        $data = Cache::get(self::CACHE_KEY);

        return is_array($data) && ($data['username'] ?? null) === self::username() ? $data : null;
    }

    public function refresh(): ?array
    {
        if (\App\Support\Modules::disabled('github')) {
            return null;
        }
        $username = self::username();
        if (! $username) {
            Cache::forget(self::CACHE_KEY);

            return null;
        }

        try {
            $user = $this->get("users/{$username}");
            $repos = collect($this->get("users/{$username}/repos", ['per_page' => 100, 'type' => 'owner', 'sort' => 'pushed']))
                ->reject(fn ($r) => ($r['fork'] ?? false) || ($r['archived'] ?? false));
            $events = collect($this->get("users/{$username}/events/public", ['per_page' => 50]));

            $languages = $repos->pluck('language')->filter()->countBy()->sortDesc();
            $total = max(1, $languages->sum());

            $data = [
                'username'     => $username,
                'url'          => $user['html_url'] ?? "https://github.com/{$username}",
                'avatar'       => $user['avatar_url'] ?? null,
                'public_repos' => (int) ($user['public_repos'] ?? $repos->count()),
                'followers'    => (int) ($user['followers'] ?? 0),
                'stars'        => (int) $repos->sum('stargazers_count'),
                'languages'    => $languages->take(6)->map(fn ($n, $name) => ['name' => $name, 'percent' => round($n * 100 / $total)])->values()->all(),
                'activity'     => $events
                    ->filter(fn ($e) => in_array($e['type'] ?? '', ['PushEvent', 'CreateEvent', 'PullRequestEvent', 'ReleaseEvent'], true))
                    ->take(5)
                    ->map(fn ($e) => [
                        'type'    => $e['type'],
                        'repo'    => $e['repo']['name'] ?? '',
                        'url'     => 'https://github.com/'.($e['repo']['name'] ?? ''),
                        'commits' => count($e['payload']['commits'] ?? []),
                        'at'      => $e['created_at'] ?? null,
                    ])->values()->all(),
                'refreshed_at' => now()->toIso8601String(),
            ];
            Cache::forever(self::CACHE_KEY, $data);

            return $data;
        } catch (\Throwable $e) {
            Log::info("GitHub : profil {$username} indisponible — ".$e->getMessage());

            return $this->cached();
        }
    }

    private function get(string $path, array $query = []): array
    {
        $response = Http::timeout(5)->connectTimeout(3)
            ->withHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28'])
            ->withUserAgent(config('app.name').' (portfolio)')
            ->when(config('services.github.token'), fn ($http, $token) => $http->withToken($token))
            ->get('https://api.github.com/'.$path, $query);

        if (! $response->successful()) {
            throw new \RuntimeException("{$path} : HTTP ".$response->status());
        }

        return (array) $response->json();
    }
}
