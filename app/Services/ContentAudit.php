<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Experience;
use App\Models\Page;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Recommendation;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Score de complétude du contenu : chaque élément public est passé au crible
 * (image, description, métadonnées…) et chaque manque devient une suggestion
 * avec un lien vers le formulaire concerné.
 */
class ContentAudit
{
    /** @var list<array{group: string, label: string, ok: bool, url: string, weight: int}> */
    private array $checks = [];

    /**
     * @return array{score: int, passed: int, total: int, issues: Collection<string, Collection<int, array>>}
     */
    public function run(): array
    {
        $this->checks = [];
        $this->profile();
        $this->pages();
        $this->projects();
        $this->articles();
        $this->experiences();
        $this->recommendations();
        if (\App\Support\Modules::enabled('anglais')) {
            $this->translations();
        }

        $checks = collect($this->checks);
        $total = $checks->sum('weight');
        $passed = $checks->where('ok', true)->sum('weight');

        return [
            'score'  => $total ? (int) floor($passed * 100 / $total) : 100,
            'passed' => $checks->where('ok', true)->count(),
            'total'  => $checks->count(),
            'issues' => $checks->where('ok', false)->sortByDesc('weight')->groupBy('group'),
        ];
    }

    private function check(string $group, string $label, bool $ok, string $url, int $weight = 1): void
    {
        $this->checks[] = compact('group', 'label', 'ok', 'url', 'weight');
    }

    private function profile(): void
    {
        $p = Profile::current();
        $url = route('admin.profile.edit');
        $this->check('Profil', 'Ajouter une photo de profil', filled($p->photo_path), $url, 3);
        $this->check('Profil', 'Renseigner un titre (accroche sous le nom)', filled($p->headline), $url, 3);
        $this->check('Profil', 'Rédiger la présentation « À propos » (150 caractères min.)', Str::length(\App\Support\EditorContent::toText($p->about)) >= 150, $url, 2);
        if (\App\Support\Modules::enabled('cv')) {
            $this->check('Profil', 'Déposer un CV', filled($p->cv_path), $url, 3);
        }
        $this->check('Profil', 'Indiquer une localisation', filled($p->location), $url);
        $this->check('Profil', 'Ajouter au moins deux liens (GitHub, LinkedIn…)', $p->socialLinks()->count() >= 2, $url, 2);
    }

    private function pages(): void
    {
        foreach (Page::allOrdered()->whereIn('status', [Page::PUBLIC, Page::UNLISTED])->filter->moduleEnabled() as $page) {
            // L'introduction sert de description pour les moteurs de recherche.
            $this->check('Pages', "« {$page->title} » : écrire une introduction (description SEO, 50 caractères min.)",
                Str::length(strip_tags((string) $page->intro)) >= 50, route('admin.pages.index'));
        }
    }

    private function projects(): void
    {
        if (\App\Support\Modules::disabled('projets')) {
            return;
        }
        $projects = Project::listed()->with('thumbnail', 'themes', 'skills', 'links')->get();
        $this->check('Projets', 'Publier au moins trois projets', $projects->count() >= 3, route('admin.projets.index'), 3);

        foreach ($projects as $project) {
            $url = route('admin.projets.edit', $project);
            $name = "« {$project->title} »";
            $this->check('Projets', "{$name} : ajouter une image de couverture", $project->thumbnail !== null, $url, 2);
            $this->check('Projets', "{$name} : décrire le projet (200 caractères min.)", Str::length($project->excerpt(1000)) >= 200, $url, 2);
            $this->check('Projets', "{$name} : associer des compétences", $project->skills->isNotEmpty(), $url);
            $this->check('Projets', "{$name} : associer un thème", $project->themes->isNotEmpty(), $url);
            $this->check('Projets', "{$name} : ajouter un lien (dépôt, démo…)", $project->links->isNotEmpty(), $url);
        }
    }

    private function articles(): void
    {
        if (\App\Support\Modules::disabled('veille')) {
            return;
        }
        foreach (Article::published()->with('themes')->get() as $article) {
            $url = route('admin.articles.edit', $article);
            $name = "« {$article->title} »";
            $this->check('Veille', "{$name} : écrire un résumé (description SEO)", Str::length((string) $article->excerpt) >= 50, $url, 2);
            $this->check('Veille', "{$name} : ajouter une miniature", filled($article->thumbnail_path), $url);
            $this->check('Veille', "{$name} : associer un thème", $article->themes->isNotEmpty(), $url);
        }
    }

    private function experiences(): void
    {
        if (\App\Support\Modules::disabled('experiences')) {
            return;
        }
        foreach (Experience::all() as $experience) {
            // Description en blocs Editor.js : longueur du texte réel, sans le balisage JSON.
            $text = is_array($experience->description) ? \App\Support\EditorContent::toText($experience->description) : strip_tags((string) $experience->description);
            $this->check('Expériences', "« {$experience->title} » : décrire les missions", Str::length($text) >= 60,
                route('admin.experiences.edit', $experience));
        }
    }

    /** Version anglaise : profil, pages, projets et articles publics. */
    private function translations(): void
    {
        $group = 'Version anglaise';
        $profile = Profile::current();
        $this->check($group, 'Traduire la présentation (titre, à propos)', $profile->translationCompleteness() === 100, route('admin.profile.edit'), 2);

        $untranslatedPages = Page::allOrdered()->whereIn('status', [Page::PUBLIC, Page::UNLISTED])->filter->moduleEnabled()
            ->filter(fn (Page $p) => blank($p->translation('title')) && __($p->getRawOriginal('title')) === $p->getRawOriginal('title'));
        $this->check($group, 'Traduire le titre des pages : '.$untranslatedPages->pluck('title')->join(', '), $untranslatedPages->isEmpty(), route('admin.pages.index'));

        foreach (Project::listed()->get() as $project) {
            $this->check($group, "Projet « {$project->title} » : traduire le titre et la description", $project->translationCompleteness() === 100, route('admin.projets.edit', $project));
        }
        foreach (Article::published()->get() as $article) {
            $this->check($group, "Article « {$article->title} » : traduire", $article->translationCompleteness() === 100, route('admin.articles.edit', $article));
        }
    }

    private function recommendations(): void
    {
        if (\App\Support\Modules::disabled('recommandations')) {
            return;
        }
        $this->check('Recommandations', 'Obtenir au moins une recommandation publiée',
            Recommendation::published()->exists(), route('admin.recommendations.index'), 2);
    }
}
