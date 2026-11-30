<?php

namespace App\Http\Controllers;

use App\Models\Experience;
use App\Models\Profile;
use App\Models\RecruiterLink;
use App\Models\RecruiterLinkView;
use App\Models\Skill;
use App\Services\DiscordNotifier;
use App\Services\GeoIp;
use App\Support\UserAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Page recruteur (/r/{token}) : synthèse du profil envoyée avec une candidature.
 * Les ouvertures, le temps passé et le téléchargement du CV sont suivis
 * (sauf pour les administrateurs connectés, qui ne voient qu'un aperçu).
 */
class RecruiterController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $link = $this->find($token);
        $profile = Profile::current();
        $preview = (bool) $request->user()?->isAdmin();
        $view = null;

        if (! $preview && ! UserAgent::isBot($request->userAgent())) {
            $agent = UserAgent::parse($request->userAgent());
            $view = $link->views()->create([
                'viewed_at' => now(),
                'country'   => app(GeoIp::class)->country($request->ip(), $request->header('CF-IPCountry')),
                'device'    => $agent['device'],
                'browser'   => $agent['browser'],
            ]);
            $first = $link->first_opened_at === null;
            $link->forceFill(['first_opened_at' => $link->first_opened_at ?? now(), 'last_opened_at' => now()])->saveQuietly();

            app(DiscordNotifier::class)->notify('recruiter_link', ($first ? 'Lien recruteur ouvert : ' : 'Lien recruteur rouvert : ').$link->label, null, [
                'Ouvertures' => (string) $link->views()->count(),
                'Provenance' => GeoIp::label($view->country),
            ], route('admin.recruiter-links.show', $link));
        }

        return view('public.recruiter', [
            'link'        => $link,
            'profile'     => $profile,
            'viewId'      => $view?->id,
            'preview'     => $preview,
            'projects'    => $link->projects(),
            'skills'      => Skill::ordered()->get()->sortByDesc('level')->take(12)->values(),
            'experiences' => Experience::ordered()->limit(3)->get(),
            'hasCv'       => $link->includes_cv && $profile->cv_path && Storage::disk('local')->exists($profile->cv_path),
        ]);
    }

    /** Temps passé sur la page, envoyé périodiquement par le navigateur. */
    public function duration(Request $request, string $token): JsonResponse
    {
        $link = $this->find($token);
        $data = $request->validate(['view' => ['required', 'integer'], 'seconds' => ['required', 'integer', 'min:0', 'max:86400']]);

        RecruiterLinkView::where('recruiter_link_id', $link->id)->whereKey($data['view'])
            ->where('viewed_at', '>=', now()->subDay())
            ->where('duration', '<', $data['seconds'])
            ->update(['duration' => $data['seconds']]);

        return response()->json(['ok' => true]);
    }

    /** CV joint au lien : remis sans code d'accès. */
    public function cv(Request $request, string $token): StreamedResponse
    {
        $link = $this->find($token);
        $profile = Profile::current();
        abort_unless($link->includes_cv && $profile->cv_path && Storage::disk('local')->exists($profile->cv_path), 404);

        if (! $request->user()?->isAdmin() && ! $link->cv_downloaded_at) {
            $link->forceFill(['cv_downloaded_at' => now()])->saveQuietly();
            app(DiscordNotifier::class)->notify('recruiter_link', 'CV téléchargé depuis le lien recruteur : '.$link->label, null, [], route('admin.recruiter-links.show', $link));
        }

        return Storage::disk('local')->response($profile->cv_path, $profile->cvFilename(), [
            'Content-Type'  => 'application/pdf',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag'  => 'noindex',
        ], 'inline');
    }

    private function find(string $token): RecruiterLink
    {
        $link = RecruiterLink::where('token', $token)->first();
        abort_unless($link?->isUsable(), 404);

        return $link;
    }
}
