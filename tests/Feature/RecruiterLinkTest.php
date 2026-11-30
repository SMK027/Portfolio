<?php

namespace Tests\Feature;

use App\Models\RecruiterLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecruiterLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_link_and_visits_are_tracked(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post(route('admin.recruiter-links.store'), [
            'label' => 'ACME', 'message' => 'Bonjour ACME', 'includes_cv' => '1', 'is_active' => '1',
        ])->assertRedirect();
        $link = RecruiterLink::firstOrFail();

        // Aperçu administrateur : non compté.
        $this->get($link->url())->assertOk()->assertSee('Aperçu administrateur');
        $this->assertSame(0, $link->views()->count());

        auth()->logout();
        $this->get($link->url(), ['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/130.0'])->assertOk()->assertSee('Bonjour ACME')
            ->assertSee('noindex', false);
        $view = $link->views()->firstOrFail();
        $this->post(route('recruiter.duration', $link->token), ['view' => $view->id, 'seconds' => 42])->assertOk();

        $this->assertSame(42, $view->fresh()->duration);
        $this->assertNotNull($link->fresh()->first_opened_at);
        $this->actingAs($admin)->get(route('admin.recruiter-links.show', $link))->assertOk()->assertSee('ACME');
        $this->actingAs($admin)->get(route('admin.recruiter-links.index'))->assertOk();
    }

    public function test_inactive_or_expired_links_are_not_found(): void
    {
        $inactive = RecruiterLink::create(['label' => 'X', 'is_active' => false]);
        $expired = RecruiterLink::create(['label' => 'Y', 'is_active' => true, 'expires_at' => now()->subDay()]);

        $this->get($inactive->url())->assertNotFound();
        $this->get($expired->url())->assertNotFound();
        $this->get(route('recruiter.cv', $expired->token))->assertNotFound();
    }
}
