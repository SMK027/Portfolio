<?php

namespace App\Http\Controllers;

use App\Services\AuditTrail;
use App\Services\Supervision;
use App\Support\ServicePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Écran « Validation superviseur » : identifiant + PIN, puis rejeu de l'opération. */
class SupervisionController extends Controller
{
    public function __construct(protected Supervision $supervision, protected AuditTrail $audit)
    {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $pending = $this->supervision->pending($request);
        if (! $pending) {
            return redirect()->route('dashboard')->with('error', 'Aucune opération en attente de validation.');
        }

        return view('supervision.challenge', [
            'pending'    => $pending,
            'operations' => collect($pending['operations'])->map(fn ($op) => ServicePermissions::label($op)),
        ]);
    }

    public function store(Request $request): View|RedirectResponse
    {
        $pending = $this->supervision->pending($request);
        if (! $pending) {
            return redirect()->route('dashboard')->with('error', 'Aucune opération en attente (délai dépassé ?). Recommencez.');
        }

        $data = $request->validate(Supervision::RULES, [], Supervision::ATTRIBUTES);

        $check = Supervision::verify($request, $data['username'], $data['pin'], $pending['operations'], [
            'requête' => $pending['method'].' /'.$pending['path'],
        ]);

        $token = $this->supervision->grant($request, $pending, $check['operations'], $check['supervisor']);

        // Consultation : rouverte ; formulaire : renvoyé automatiquement avec les champs saisis.
        if ($pending['method'] === 'GET') {
            return redirect()->to($pending['url'].(str_contains($pending['url'], '?') ? '&' : '?').Supervision::BYPASS_FIELD.'='.$token);
        }

        return view('supervision.replay', [
            'action' => $pending['url'],
            'method' => $pending['method'],
            'fields' => Supervision::flatten($pending['input']) + [Supervision::BYPASS_FIELD => $token],
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $pending = $this->supervision->pending($request);
        $this->supervision->discardPending($request);
        if ($pending) {
            $this->audit->record('supervision.cancelled', meta: ['requête' => $pending['method'].' /'.$pending['path']], force: true);
        }

        return redirect()->to($pending['referer'] ?? route('dashboard'))->with('error', 'Opération annulée.');
    }
}
