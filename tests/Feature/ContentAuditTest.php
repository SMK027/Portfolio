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

    public function test_admin_pages(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get(route('admin.content-audit'))->assertOk()->assertSee('Score global');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Complétude du contenu');
    }
}
