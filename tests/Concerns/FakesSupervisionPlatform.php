<?php

namespace Tests\Concerns;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use LeoFranz\SupervisionClient\SupervisionClient;

/**
 * Plateforme de supervision centralisée simulée : API POST /api/v1/verify
 * (mêmes règles et verrouillage après 5 PIN erronés) et copie locale synchronisée.
 */
trait FakesSupervisionPlatform
{
    /** @var array<string, array{pin: string, permissions: list<string>, active: bool, name: string}> */
    protected array $platformSupervisors = [];

    /** @var list<array> Corps des appels à /verify */
    protected array $platformCalls = [];

    protected bool $platformDown = false;

    protected function fakeSupervisionPlatform(): void
    {
        $path = sys_get_temp_dir().'/supervision-test-'.bin2hex(random_bytes(6));
        config([
            'supervision.url'          => 'https://supervision.test',
            'supervision.key'          => 'sup_test',
            'supervision.storage_path' => $path,
            'supervision.fallback.enabled' => true,
        ]);
        $this->app->forgetInstance(SupervisionClient::class);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($path));
        $this->syncPlatform();

        $failures = [];
        Http::fake(['supervision.test/api/v1/verify' => function (Request $request) use (&$failures) {
            if ($this->platformDown) {
                throw new ConnectionException('Plateforme injoignable');
            }
            $this->platformCalls[] = $data = $request->data();
            $id = $data['identifier'];
            $supervisor = $this->platformSupervisors[$id] ?? null;

            $result = match (true) {
                ($failures[$id] ?? 0) >= 5                                => 'locked',
                ! $supervisor || $supervisor['pin'] !== $data['pin']       => 'invalid_credentials',
                ! $supervisor['active']                                    => 'inactive',
                ! in_array($data['permission'], $supervisor['permissions'], true) => 'forbidden',
                default                                                    => 'granted',
            };
            if ($result === 'invalid_credentials') {
                $failures[$id] = ($failures[$id] ?? 0) + 1;
            }

            return Http::response([
                'granted'    => $result === 'granted',
                'result'     => $result,
                'supervisor' => $result === 'granted' ? ['identifier' => $id, 'name' => $supervisor['name']] : null,
            ], $result === 'locked' ? 423 : 200);
        }]);
    }

    /** Superviseur déclaré sur la plateforme (et dans la copie locale s'il est actif). */
    protected function platformSupervisor(array $permissions, string $identifier = 'chef', string $pin = '4821', bool $active = true): void
    {
        $this->platformSupervisors[$identifier] = ['pin' => $pin, 'permissions' => $permissions, 'active' => $active, 'name' => 'Superviseur '.$identifier];
        $this->syncPlatform();
    }

    /** Copie locale, comme après `php artisan supervision:sync`. */
    protected function syncPlatform(): void
    {
        app(SupervisionClient::class)->store()->saveSnapshot([
            'revision'    => bin2hex(random_bytes(8)),
            'permissions' => collect(config('supervision.permissions'))->map(fn ($def, $key) => ['key' => $key])->values()->all(),
            'supervisors' => collect($this->platformSupervisors)->filter(fn ($s) => $s['active'])->map(fn ($s, $id) => [
                'identifier'  => (string) $id,
                'name'        => $s['name'],
                'pin_hash'    => password_hash($s['pin'], PASSWORD_BCRYPT, ['cost' => 4]),
                'permissions' => $s['permissions'],
                'expires_at'  => null,
            ])->values()->all(),
        ]);
    }
}
