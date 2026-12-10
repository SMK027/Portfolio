<?php

namespace App\Http\Controllers;

use App\Services\AuditTrail;
use App\Services\Supervision;
use App\Services\ThrottleSupervision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Erreur 429 : validation superviseur (identifiant + PIN), puis rejeu de la requête bloquée. */
class ThrottleSupervisionController extends Controller
{
    public function __construct(protected ThrottleSupervision $supervision, protected AuditTrail $audit)
    {
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->supervision->pending($request)) {
            return redirect()->to(url('/'));
        }

        return view('errors.429', ['supervision' => true]);
    }

    public function store(Request $request): View|RedirectResponse
    {
        try {
            return $this->validateAndReplay($request);
        } catch (ValidationException $e) {
            // Retour à l'écran superviseur (et non à la page d'origine, qui a été bloquée).
            return redirect()->route('throttle-supervision.show')->withErrors($e->errors())->withInput(\LeoFranz\SupervisionClient\SupervisionClient::isBadgeToken((string) $request->input('username')) ? [] : $request->only('username'));
        }
    }

    protected function validateAndReplay(Request $request): View|RedirectResponse
    {
        $pending = $this->supervision->pending($request);
        if (! $pending) {
            return redirect()->to(url('/'))->with('error', 'Aucune opération en attente (délai dépassé ?). Recommencez.');
        }

        $data = Supervision::validated($request);

        $check = Supervision::verify($request, $data['username'], $data['pin'], [ThrottleSupervision::OPERATION], [
            'requête' => $pending['method'].' /'.$pending['path'],
        ]);

        $token = $this->supervision->grant($request, $pending, $check['supervisor']);

        if ($pending['method'] === 'GET') {
            return redirect()->to($pending['url'].(str_contains($pending['url'], '?') ? '&' : '?').ThrottleSupervision::BYPASS_FIELD.'='.$token);
        }

        return view('errors.429-replay', [
            'action' => $pending['url'],
            'method' => $pending['method'],
            'fields' => Supervision::flatten($pending['input']) + [ThrottleSupervision::BYPASS_FIELD => $token],
        ]);
    }
}
