<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Page;
use App\Models\Profile;
use App\Models\Project;
use App\Services\OgImage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Images d'aperçu pour les réseaux sociaux (balise og:image). */
class OgImageController extends Controller
{
    public function __construct(private OgImage $og)
    {
    }

    public function article(Article $article): BinaryFileResponse
    {
        abort_unless($article->isPublished() && Page::findByKey('veille')?->isAccessibleBy(null), 404);
        $article->loadMissing('themes');

        return $this->respond($this->og->render(
            $article->title,
            __('Veille').($article->series ? ' · '.$article->series : ''),
            $article->themes->pluck('name')->all(),
            $this->signature().' · '.$article->published_at->translatedFormat('j F Y'),
        ));
    }

    public function project(Project $project): BinaryFileResponse
    {
        abort_unless(in_array($project->status, [Project::PUBLIC, Project::UNLISTED, Project::PASSWORD], true)
            && Page::findByKey('projets')?->isAccessibleBy(null), 404);
        $project->loadMissing('skills', 'themes');

        return $this->respond($this->og->render(
            $project->title,
            __('Projet'),
            $project->skills->pluck('name')->merge($project->themes->pluck('name'))->unique()->all(),
            $this->signature(),
        ));
    }

    public function page(string $key): BinaryFileResponse
    {
        $page = Page::findByKey($key);
        abort_unless($page?->isAccessibleBy(null), 404);
        $profile = Profile::current();

        return $this->respond($this->og->render(
            $key === 'home' ? $profile->fullName() : $page->title,
            $key === 'home' ? __('Portfolio') : $profile->fullName(),
            [],
            $this->signature(),
            $key === 'home' ? $profile->headline : \Illuminate\Support\Str::limit(strip_tags((string) $page->intro), 140),
        ));
    }

    private function signature(): string
    {
        $profile = Profile::current();

        return trim($profile->fullName().($profile->headline ? ' — '.$profile->headline : ''));
    }

    private function respond(string $path): BinaryFileResponse
    {
        return response()->file($path, [
            'Content-Type'  => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
