<?php

namespace App\Http\Controllers;

use App\Models\CvAccessCode;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CV public, selon la politique choisie dans la présentation : libre (public),
 * sur code d'accès valide (restreint, voir CvAccessCode) ou indisponible (privé).
 */
class CvController extends Controller
{
    /** CV en accès libre, sinon formulaire de saisie du code (prérempli par le lien partagé). */
    public function __invoke(Request $request): View|StreamedResponse
    {
        $profile = Profile::current();
        abort_unless($profile->cvAvailable(), 404);

        if (! $profile->cvRequiresCode()) {
            return $this->serve($profile);
        }

        return view('public.cv', ['code' => substr((string) $request->query('code'), 0, 32)]);
    }

    public function download(Request $request): StreamedResponse|RedirectResponse
    {
        $profile = Profile::current();
        abort_unless($profile->cvAvailable(), 404);

        if (! $profile->cvRequiresCode()) {
            return $this->serve($profile);
        }

        $request->validate([
            'code'    => ['required', 'string', 'max:32'],
            'website' => ['prohibited'], // champ piège anti-robot
        ]);

        $code = CvAccessCode::findUsable($request->input('code'));
        if (! $code) {
            return back()->withErrors(['code' => __('Ce code est invalide, a expiré ou a déjà été utilisé le nombre de fois prévu.')])->withInput();
        }

        $use = $code->markUsed($request);
        app(\App\Services\DiscordNotifier::class)->notify('cv_download', 'CV téléchargé : '.$code->label, null, [
            'Code'        => $code->formatted(),
            'Utilisation' => $code->uses.($code->max_uses ? ' / '.$code->max_uses : ''),
            'Provenance'  => \App\Services\GeoIp::label($use->country).($use->city ? ' · '.$use->city : ''),
            'Appareil'    => collect([\App\Support\UserAgent::DEVICES[$use->device] ?? null, $use->browser, $use->os])->filter()->join(' · '),
        ], route('admin.profile.cv-codes.show', $code));

        return $this->serve($profile);
    }

    protected function serve(Profile $profile): StreamedResponse
    {
        app(\App\Services\Achievements::class)->record('cv_downloaded');

        return Storage::disk('local')->response($profile->cv_path, $profile->cvFilename(), [
            'Content-Type'  => 'application/pdf',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag'  => 'noindex',
        ], 'inline');
    }

    /** Aperçu dans le panel, que le téléchargement public soit autorisé ou non. */
    public function preview(): StreamedResponse
    {
        $profile = Profile::current();
        abort_unless($profile->cv_path && Storage::disk('local')->exists($profile->cv_path), 404);

        return Storage::disk('local')->response($profile->cv_path, $profile->cvFilename(), ['Content-Type' => 'application/pdf'], 'inline');
    }
}
