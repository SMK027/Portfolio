<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleFeedAndSeriesTest extends TestCase
{
    use RefreshDatabase;

    private function article(array $attributes = []): Article
    {
        return Article::create($attributes + [
            'title'        => 'Article '.uniqid(),
            'excerpt'      => 'Résumé',
            'content'      => ['blocks' => []],
            'author_id'    => User::factory()->create()->id,
            'published_at' => now()->subDay(),
        ]);
    }

    public function test_feed_lists_only_published_articles(): void
    {
        $this->article(['title' => 'Visible']);
        $this->article(['title' => 'Brouillon', 'published_at' => null]);

        $this->get(route('articles.feed'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/atom+xml; charset=UTF-8')
            ->assertSee('Visible')
            ->assertDontSee('Brouillon');
    }

    public function test_series_navigation_is_displayed_in_order(): void
    {
        $two = $this->article(['title' => 'Partie deux', 'series' => 'Docker', 'series_position' => 2]);
        $one = $this->article(['title' => 'Partie un', 'series' => 'Docker', 'series_position' => 1]);

        $this->get(route('articles.show', $one))
            ->assertOk()
            ->assertSeeInOrder(['Docker', 'Partie un', 'Partie deux'])
            ->assertSee(route('articles.show', $two), false);
    }
}
