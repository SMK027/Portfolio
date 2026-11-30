<?php

namespace Tests\Feature;

use App\Models\QualityAudit;
use App\Models\ServiceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QualityAuditTest extends TestCase
{
    use RefreshDatabase;

    private function token(array $permissions): string
    {
        $account = User::factory()->create(['global_role' => 'service', 'is_active' => true, 'permissions' => $permissions]);

        return ServiceToken::issue($account, 'CI')[1];
    }

    private function payload(): array
    {
        return ['run_id' => '42-1', 'commit' => str_repeat('a', 40), 'results' => [
            ['url' => 'https://exemple.fr', 'performance' => 91, 'accessibility' => 100, 'best_practices' => 96, 'seo' => 100, 'axe_violations' => 1,
                'axe_details' => [['id' => 'color-contrast', 'impact' => 'serious', 'nodes' => 2, 'help' => 'Contraste insuffisant']]],
            ['url' => 'https://exemple.fr/projets', 'performance' => 70, 'accessibility' => 98],
        ]];
    }

    public function test_ci_can_store_results_and_admin_sees_them(): void
    {
        $this->postJson('/api/v1/quality-audits', $this->payload(), ['Authorization' => 'Bearer '.$this->token(['audits.write'])])->assertCreated();
        // Rejouer le même passage remplace les résultats.
        $this->postJson('/api/v1/quality-audits', $this->payload(), ['Authorization' => 'Bearer '.$this->token(['audits.write'])])->assertCreated();
        $this->assertSame(2, QualityAudit::count());

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.quality-audits'))
            ->assertOk()->assertSee('color-contrast')->assertSee('81'); // performance moyenne
    }

    public function test_permission_is_required(): void
    {
        $this->postJson('/api/v1/quality-audits', $this->payload(), ['Authorization' => 'Bearer '.$this->token(['articles.read'])])->assertForbidden();
    }
}
