<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesMobileSupervision;
use App\Services\AuditTrail;
use App\Services\Supervision;
use App\Support\ServicePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Écran « Validation superviseur » : identifiant + PIN, puis rejeu de l'opération. */
class SupervisionController extends Controller
{
    use HandlesMobileSupervision;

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

        $data = Supervision::validated($request);

        $check = Supervision::verify($request, $data['username'], $data['pin'], $pending['operations'], [
            'requête' => $pending['method'].' /'.$pending['path'],
        ]);

        return $this->replay($request, $pending, $check['operations'], $check['supervisor']);
    }

    /** Bypass à usage unique, puis rejeu de la requête en attente. */
    protected function replay(Request $request, array $pending, array $operations, array $supervisor): View|RedirectResponse
    {
        $token = $this->supervision->grant($request, $pending, $operations, $supervisor);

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
        Supervision::forgetMobile($request, $this->mobileScope());
        if ($pending) {
            $this->audit->record('supervision.cancelled', meta: ['requête' => $pending['method'].' /'.$pending['path']], force: true);
        }

        return redirect()->to($pending['referer'] ?? route('dashboard'))->with('error', 'Opération annulée.');
    }

    protected function mobileScope(): string
    {
        return 'operation';
    }

    protected function mobileShowUrl(): string
    {
        return route('supervision.show');
    }

    protected function mobileTarget(Request $request): ?array
    {
        $pending = $this->supervision->pending($request);

        return $pending ? [$pending['operations'], ['requête' => $pending['method'].' /'.$pending['path']]] : null;
    }

    protected function mobileApproved(Request $request, array $operations, array $supervisor): \Symfony\Component\HttpFoundation\Response|\Illuminate\Contracts\View\View
    {
        $pending = $this->supervision->pending($request);
        if (! $pending) {
            return redirect()->route('dashboard')->with('error', 'Aucune opération en attente (délai dépassé ?). Recommencez.');
        }

        return $this->replay($request, $pending, array_values(array_intersect($operations, $pending['operations'])), $supervisor);
    }
}
