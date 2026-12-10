<?php

namespace Tests\Feature;

use App\Jobs\SendDiscordNotification;
use App\Models\User;
use App\Services\DiscordNotifier;
use App\Services\SupervisionHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use LeoFranz\SupervisionClient\SupervisionClient;
use Tests\TestCase;

class SupervisionHealthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $path = sys_get_temp_dir().'/supervision-health-'.bin2hex(random_bytes(6));
        config(['supervision.url' => 'https://supervision.test', 'supervision.key' => 'sup_test', 'supervision.storage_path' => $path]);
        $this->app->forgetInstance(SupervisionClient::class);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($path));
        Http::fake(['supervision.test/api/v1/ping' => Http::response(['status' => 'ok'])]);
    }

    protected function snapshot(int $hoursAgo = 0): void
    {
        $this->travel(-$hoursAgo)->hours();
        app(SupervisionClient::class)->store()->saveSnapshot(['supervisors' => [['identifier' => '0012', 'badge_hash' => 'x', 'permissions' => []]], 'permissions' => []]);
        $this->travelBack();
    }

    public function test_discord_alert_once_when_local_copy_is_unusable_then_on_recovery(): void
    {
        Queue::fake();
        $discord = app(DiscordNotifier::class);
        $discord->save('https://discord.com/api/webhooks/1/abc', ['supervision']);
        $health = app(SupervisionHealth::class);

        $health->alert($discord);
        $health->alert($discord); // même état : pas de nouvelle alerte
        Queue::assertPushed(SendDiscordNotification::class, 1);

        $this->snapshot();
        $health->alert($discord);
        Queue::assertPushed(SendDiscordNotification::class, 2);
        $this->assertSame('ok', $health->status()['state']);
    }

    public function test_expired_or_ageing_local_copy(): void
    {
        $this->snapshot(200); // > 168 h
        $this->assertSame('error', app(SupervisionHealth::class)->status()['state']);

        $this->snapshot(130); // > 75 % de 168 h
        $this->assertSame('warning', app(SupervisionHealth::class)->status()['state']);
    }

    public function test_diagnostics_page_shows_the_supervision_state(): void
    {
        $this->snapshot();
        $data = $this->actingAs(User::factory()->superAdmin()->create())->getJson(route('admin.diagnostics.data'))->assertOk()->json();

        $check = collect($data['groups']['Intégrations'])->firstWhere('label', 'Supervision');
        $this->assertSame('ok', $check['status']);
        $this->assertStringContainsString('1 badge(s) hors ligne', $check['detail']);
    }
}
