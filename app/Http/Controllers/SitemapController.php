<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Page;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Theme;
use Illuminate\Http\Response;

/**
 * sitemap.xml : pages publiques, projets, thèmes et articles publiés.
 * Vide lorsque le site est désindexé.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = collect();

        if (Setting::siteIsIndexable()) {
            $pages = Page::allOrdered()->where('is_public', true)->values();
            $urls = $pages->map(fn (Page $page) => ['loc' => $page->url(), 'lastmod' => $page->updated_at]);

            if ($pages->contains('key', 'projets')) {
                $urls = $urls
                    ->merge(Project::listed()->orderByDesc('published_on')->get()->map(fn (Project $p) => ['loc' => route('projects.show', $p), 'lastmod' => $p->updated_at]))
                    ->merge(Theme::whereHas('projects')->get()->map(fn (Theme $t) => ['loc' => route('projects.theme', $t), 'lastmod' => $t->updated_at]));
            }

            if ($pages->contains('key', 'veille')) {
                $urls = $urls->merge(Article::published()->orderByDesc('published_at')->get()
                    ->map(fn (Article $a) => ['loc' => route('articles.show', $a), 'lastmod' => $a->updated_at]));
            }
        }

        // Chaque page existe aussi en anglais (/en/…) : les deux versions sont déclarées l'une pour l'autre.
        $root = rtrim(url('/'), '/');
        $english = fn (string $loc) => str_starts_with($loc, $root) ? $root.'/en'.(substr($loc, strlen($root)) === '/' ? '' : substr($loc, strlen($root))) : $loc;

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach ($urls as $url) {
            $fr = $url['loc'];
            $en = $english($fr);
            $alternates = \App\Support\Modules::disabled('anglais') ? '' : '<xhtml:link rel="alternate" hreflang="fr" href="'.e($fr).'"/><xhtml:link rel="alternate" hreflang="en" href="'.e($en).'"/>';
            $lastmod = $url['lastmod'] ? '<lastmod>'.$url['lastmod']->toAtomString().'</lastmod>' : '';
            foreach (\App\Support\Modules::enabled('anglais') ? [$fr, $en] : [$fr] as $loc) {
                $xml .= '  <url><loc>'.e($loc).'</loc>'.$lastmod.$alternates."</url>\n";
            }
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
