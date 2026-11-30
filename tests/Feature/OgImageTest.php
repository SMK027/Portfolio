<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OgImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_article_has_a_generated_png(): void
    {
        $article = Article::create([
            'title' => 'Un très long titre d\'article pour vérifier le retour à la ligne automatique dans l\'image',
            'content' => ['blocks' => []], 'author_id' => User::factory()->create()->id, 'published_at' => now()->subHour(),
        ]);

        $response = $this->get(route('og.article', $article))->assertOk()->assertHeader('Content-Type', 'image/png');
        [$width, $height] = getimagesizefromstring(file_get_contents($response->baseResponse->getFile()->getPathname()));
        $this->assertSame([1200, 630], [$width, $height]);

        $this->get(route('articles.show', $article))->assertSee(route('og.article', $article), false);
    }

    public function test_drafts_have_no_preview_image(): void
    {
        $article = Article::create(['title' => 'Brouillon', 'content' => ['blocks' => []], 'author_id' => User::factory()->create()->id]);

        $this->get(route('og.article', $article))->assertNotFound();
    }

    public function test_page_preview_image(): void
    {
        $this->get(route('og.page', 'home'))->assertOk();
        $this->get(route('og.page', 'inexistante'))->assertNotFound();
    }
}
