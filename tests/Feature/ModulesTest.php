<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use App\Support\Modules;
use App\Support\PanelSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    use RefreshDatabase;

    private function disable(string ...$keys): void
    {
        Modules::save($keys);
        Page::flushCache();
    }

    public function test_every_module_route_pattern_matches_an_existing_route(): void
    {
        $names = collect(app('router')->getRoutes()->getRoutesByName())->keys();
        foreach (Modules::ALL as $key => $module) {
            foreach ($module[5] as $pattern) {
                $this->assertTrue($names->contains(fn ($n) => \Illuminate\Support\Str::is($pattern, $n)), "{$key} : {$pattern}");
            }
            foreach ($module[3] as $parent) {
                $this->assertArrayHasKey($parent, Modules::ALL);
            }
        }
        // Le sous-module le plus précis l'emporte sur son parent.
        $this->assertSame('ctf', Modules::forRoute('sandbox.ctf.state'));
        $this->assertSame('machine_ssh', Modules::forRoute('sandbox.show'));
        $this->assertSame('veille_rss', Modules::forRoute('articles.feed'));
        $this->assertNull(Modules::forRoute('home'));
    }

    public function test_disabled_module_disappears_publicly_and_in_admin(): void
    {
        Page::where('key', 'projets')->update(['status' => Page::PUBLIC]);
        $this->disable('projets');

        $this->get('/projets')->assertNotFound();
        $this->get('/en/projets')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee(url('/projets'), false);
        $this->get(route('sitemap'))->assertDontSee('/projets');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get(route('admin.projets.index'))->assertNotFound();
        $this->assertFalse(collect(PanelSections::for($admin))->flatten(1)->contains(fn ($i) => $i[0] === 'admin.projets.index'));

        $this->disable();
        $this->get('/projets')->assertOk();
    }

    public function test_dependencies_cascade(): void
    {
        $this->disable('veille');

        $this->assertTrue(Modules::disabled('veille_rss'));
        $this->get('/veille/flux.xml')->assertNotFound();
        $this->assertContains('veille_rss', Modules::dependents('veille'));

        $this->disable('anglais');
        $this->get('/en')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('hreflang="en"', false);
    }

    public function test_feature_modules(): void
    {
        $this->disable('succes', 'recherche', 'terminal', 'statut', 'pwa', 'statistiques');

        $this->get(route('achievements.index'))->assertNotFound();
        $this->get(route('search', ['q' => 'test']))->assertNotFound();
        $this->get(route('terminal'))->assertNotFound();
        $this->get(route('status'))->assertNotFound();
        $this->get(route('pwa.manifest'))->assertNotFound();
        $this->get('/')->assertOk()
            ->assertDontSee('data-terminal-url', false)
            ->assertDontSee('manifest.webmanifest', false)
            ->assertDontSee('open-search', false)
            ->assertDontSee('cookie-banner-title', false);
        $this->assertDatabaseCount('page_views', 0);
    }

    public function test_module_page_requires_permission(): void
    {
        $staff = User::factory()->create(['global_role' => 'staff', 'is_active' => true]);
        $this->actingAs($staff)->get(route('admin.modules.edit'))->assertForbidden();

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get(route('admin.modules.edit'))->assertOk()->assertSee('Défis CTF');
        $enabled = array_values(array_diff(array_keys(Modules::ALL), ['github']));
        $this->actingAs($admin)->put(route('admin.modules.update'), ['enabled' => $enabled])->assertRedirect();
        $this->assertSame(['github'], Modules::disabledByChoice());
    }
}
