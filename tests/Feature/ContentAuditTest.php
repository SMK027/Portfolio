<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Services\ContentAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_content_is_reported_with_edit_links(): void
    {
        $project = Project::create(['title' => 'Sans image', 'published_on' => now(), 'description' => ['blocks' => []], 'status' => Project::PUBLIC]);

        $result = app(ContentAudit::class)->run();

        $this->assertLessThan(100, $result['score']);
        $this->assertTrue($result['issues']['Projets']->contains(fn ($i) => $i['url'] === route('admin.projets.edit', $project)));
    }

    public function test_rich_text_profile_and_experiences_are_measured_as_text(): void
    {
        // Régression : « À propos » en blocs Editor.js (tableau) provoquait une erreur 500.
        $long = str_repeat('Passionné de réseaux et de sécurité. ', 6);
        \App\Models\Profile::current()->update(['about' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => $long]]]]]);
        \App\Models\Experience::create(['title' => 'Stage', 'company' => 'ACME', 'start_date' => now(), 'description' => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Court']]]]]);

        $issues = app(ContentAudit::class)->run()['issues'];

        $this->assertFalse(($issues['Profil'] ?? collect())->contains(fn ($i) => str_contains($i['label'], 'À propos')));
        $this->assertTrue($issues['Expériences']->contains(fn ($i) => str_contains($i['label'], 'Stage')));
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.content-audit'))->assertOk();
    }

    public function test_admin_pages(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get(route('admin.content-audit'))->assertOk()->assertSee('Score global');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Complétude du contenu');
    }
}
