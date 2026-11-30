<?php

namespace Tests\Feature;

use App\Models\StatusCheck;
use App\Services\StatusPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_stores_component_states_without_details(): void
    {
        $states = app(StatusPage::class)->record();

        $this->assertArrayHasKey('site', $states);
        $this->assertSame(count($states), StatusCheck::count());

        $this->get(route('status'))->assertOk()->assertSee('Site web')->assertDontSee('Base de données');
        $this->getJson(route('status.json'))->assertOk()->assertJsonStructure(['status', 'components', 'checked_at']);
    }

    public function test_incidents_are_derived_from_history(): void
    {
        foreach ([[60, 'operational'], [55, 'outage'], [50, 'degraded'], [45, 'operational']] as [$minutes, $status]) {
            StatusCheck::create(['component' => 'site', 'status' => $status, 'checked_at' => now()->subMinutes($minutes)]);
        }

        $incidents = app(StatusPage::class)->incidents();

        $this->assertCount(1, $incidents);
        $this->assertSame('outage', $incidents[0]['status']);
        $this->assertNotNull($incidents[0]['ended_at']);
        $this->assertEquals(75.0, app(StatusPage::class)->history('site')['uptime']);
    }

    public function test_empty_status_page(): void
    {
        $this->get(route('status'))->assertOk()->assertSee('Aucun contrôle');
    }
}
