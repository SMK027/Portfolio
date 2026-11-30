<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Services\GithubProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GithubProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_is_fetched_and_shown_on_home(): void
    {
        Profile::current()->update(['social_links' => [['name' => 'GitHub', 'url' => 'https://github.com/octo']]]);
        Http::fake([
            'api.github.com/users/octo/repos*' => Http::response([
                ['language' => 'PHP', 'stargazers_count' => 3, 'fork' => false],
                ['language' => 'PHP', 'stargazers_count' => 2, 'fork' => false],
                ['language' => 'Python', 'stargazers_count' => 9, 'fork' => true],
            ]),
            'api.github.com/users/octo/events*' => Http::response([
                ['type' => 'PushEvent', 'repo' => ['name' => 'octo/portfolio'], 'payload' => ['commits' => [[], []]], 'created_at' => now()->toIso8601String()],
            ]),
            'api.github.com/users/octo' => Http::response(['html_url' => 'https://github.com/octo', 'public_repos' => 7, 'followers' => 4]),
        ]);

        $data = app(GithubProfile::class)->refresh();

        $this->assertSame(5, $data['stars']);
        $this->assertSame([['name' => 'PHP', 'percent' => 100.0]], $data['languages']);
        $this->get('/')->assertOk()->assertSee('Activité GitHub')->assertSee('octo/portfolio');
    }

    public function test_home_works_without_github_link(): void
    {
        Http::fake();
        $this->assertNull(app(GithubProfile::class)->refresh());
        $this->get('/')->assertOk()->assertDontSee('Activité GitHub');
        Http::assertNothingSent();
    }
}
