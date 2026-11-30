<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Flux Atom des articles de veille publiés (protégé par le middleware page:veille,
 * comme le reste de la veille). Filtrable par thème : /veille/flux.xml?theme=slug.
 */
class ArticleFeedController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $profile = Profile::current();
        $theme = $request->filled('theme')
            ? \App\Models\Theme::where('slug', $request->string('theme'))->first()
            : null;

        $articles = Article::with('author', 'themes')
            ->published()
            ->when($theme, fn ($q) => $q->whereHas('themes', fn ($t) => $t->whereKey($theme->id)))
            ->orderByDesc('published_at')
            ->limit(30)
            ->get();

        return response()
            ->view('feeds.articles', [
                'profile'  => $profile,
                'theme'    => $theme,
                'articles' => $articles,
                'updated'  => $articles->max('updated_at') ?? now(),
            ])
            ->header('Content-Type', 'application/atom+xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=900');
    }
}
