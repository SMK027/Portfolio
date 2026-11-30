<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnglishVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_exist_in_english_with_hreflang(): void
    {
        $this->get('/en')->assertOk()
            ->assertHeader('Content-Language', 'en')
            ->assertSee('<html lang="en"', false)
            ->assertSee('hreflang="fr" href="'.url('/').'"', false)
            ->assertSee('Skip to content');

        $this->get('/')->assertOk()->assertHeader('Content-Language', 'fr')->assertSee('hreflang="en" href="'.url('/en').'"', false);
    }

    public function test_links_stay_in_english_and_content_is_translated(): void
    {
        $project = Project::create(['title' => 'Mon projet', 'published_on' => now(), 'description' => ['blocks' => []], 'status' => Project::PUBLIC]);
        $project->forceFill(['translations' => ['en' => ['title' => 'My project']]])->save();
        Page::where('key', 'projets')->first()->forceFill(['translations' => ['en' => ['title' => 'Projects']]])->save();
        Page::flushCache();

        $this->get('/en/projets')->assertOk()
            ->assertSee('My project')
            ->assertDontSee('Mon projet')
            ->assertSee(url('/en/projets/'.$project->slug), false);

        // Sans traduction : repli sur le français.
        $project->forceFill(['translations' => null])->save();
        $this->get('/en/projets')->assertSee('Mon projet');

        $this->get('/projets')->assertOk()->assertSee('Mon projet')->assertSee(url('/projets/'.$project->slug), false);
    }

    public function test_admin_saves_english_translation(): void
    {
        $admin = \App\Models\User::factory()->superAdmin()->create();
        $skill = \App\Models\Skill::create(['name' => 'Réseaux', 'level' => 3]);

        $this->actingAs($admin)->put(route('admin.competences.update', $skill), [
            'name' => 'Réseaux', 'level' => 3,
            'translations' => ['en' => ['name' => 'Networking', 'description' => '']],
        ])->assertRedirect();

        $this->assertSame('Networking', $skill->fresh()->translation('name'));
        app()->setLocale('en');
        $this->assertSame('Networking', $skill->fresh()->name);
        app()->setLocale('fr');
        $this->assertSame('Réseaux', $skill->fresh()->name);
    }
}
