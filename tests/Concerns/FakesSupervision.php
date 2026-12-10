<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\File;
use LeoFranz\SupervisionClient\Facades\Supervision;
use LeoFranz\SupervisionClient\Testing\SupervisionFake;

/**
 * Plateforme de supervision simulée par le faux client du package (Supervision::fake) :
 * chaque identifiant listé valide les permissions données, quel que soit le PIN ;
 * un identifiant absent est refusé (« invalid_credentials »).
 */
trait FakesSupervision
{
    protected ?SupervisionFake $supervision = null;

    /** @var array<string, list<string>> */
    protected array $supervisorGrants = [];

    /** Superviseur déclaré sur la plateforme, visible dans la copie locale (écrans proposés). */
    protected function fakeSupervisor(array $permissions, string $identifier = 'chef'): void
    {
        $this->supervisorGrants[$identifier] = $permissions;
        $this->supervision = Supervision::fake($this->supervisorGrants);

        // Copie locale lue par App\Services\Supervision::available() (format en clair, accepté sans clé).
        $path = sys_get_temp_dir().'/supervision-fake-'.getmypid();
        File::ensureDirectoryExists($path);
        File::put($path.'/snapshot.json', json_encode([
            'synced_at'   => now()->toIso8601String(),
            'permissions' => [],
            'supervisors' => collect($this->supervisorGrants)->map(fn ($p, $id) => [
                'identifier' => (string) $id, 'name' => (string) $id, 'permissions' => $p, 'expires_at' => null,
            ])->values()->all(),
        ]));
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($path));
    }
}
