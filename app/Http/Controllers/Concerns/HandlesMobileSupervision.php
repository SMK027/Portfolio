<?php

namespace App\Http\Controllers\Concerns;

use App\Services\Supervision;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * « Valider sur mobile » : le superviseur saisit son identifiant, approuve sur son
 * téléphone, puis l'opération reprend comme après une saisie de PIN.
 *
 * Routes attendues : POST (demande), GET (état JSON, interrogé toutes les 2 s),
 * GET « reprise » (rejeu, aussi sans JavaScript) et DELETE (annulation).
 */
trait HandlesMobileSupervision
{
    /** Clé de la demande mobile en session (un écran = un scope). */
    abstract protected function mobileScope(): string;

    /** Écran superviseur où revenir (attente, erreurs). */
    abstract protected function mobileShowUrl(): string;

    /** Opérations à faire approuver et contexte journalisé ; null si plus rien n'est en attente. @return array{0: list<string>, 1: array}|null */
    abstract protected function mobileTarget(Request $request): ?array;

    /** Opérations approuvées : exécution ou rejeu de la requête en attente. */
    abstract protected function mobileApproved(Request $request, array $operations, array $supervisor): Response|\Illuminate\Contracts\View\View;

    public function mobile(Request $request): RedirectResponse
    {
        $target = $this->mobileTarget($request);
        if (! $target || ! Supervision::mobileEnabled()) {
            return redirect()->to($this->mobileShowUrl());
        }

        try {
            $data = $request->validate(['username' => ['required', 'string', 'max:32', 'not_regex:/^SV:/']], [], Supervision::ATTRIBUTES);
            Supervision::requestMobile($request, $this->mobileScope(), $data['username'], $target[0], $target[1]);
        } catch (ValidationException $e) {
            return redirect()->to($this->mobileShowUrl())->withErrors($e->errors(), 'mobile')->withInput($request->only('username'));
        }

        return redirect()->to($this->mobileShowUrl());
    }

    /** État de la demande (JSON) : « pending », puis URL de reprise ou message de refus. */
    public function mobileStatus(Request $request): JsonResponse
    {
        $status = Supervision::mobileStatus($request, $this->mobileScope());
        $key = 'supervision.mobile_approved.'.$this->mobileScope();

        return match ($status['state']) {
            'pending'  => response()->json(['state' => 'pending']),
            'approved' => tap(response()->json(['state' => 'approved', 'url' => $this->mobileResumeUrl()]), fn () => $request->session()->put($key, $status)),
            default    => tap(response()->json(['state' => 'denied', 'message' => $status['message'], 'url' => $this->mobileShowUrl()]),
                fn () => $request->session()->flash(Supervision::MOBILE_ERROR, $status['message'])),
        };
    }

    /** Reprise après approbation (redirection du script, ou lien « Actualiser » sans JavaScript). */
    public function mobileResume(Request $request): Response|\Illuminate\Contracts\View\View
    {
        $status = $request->session()->pull('supervision.mobile_approved.'.$this->mobileScope())
            ?? Supervision::mobileStatus($request, $this->mobileScope());

        return match ($status['state']) {
            'approved' => $this->mobileApproved($request, $status['operations'], $status['supervisor']),
            'pending'  => redirect()->to($this->mobileShowUrl()),
            default    => redirect()->to($this->mobileShowUrl())->with(Supervision::MOBILE_ERROR, $status['message']),
        };
    }

    public function mobileCancel(Request $request): RedirectResponse
    {
        Supervision::forgetMobile($request, $this->mobileScope());

        return redirect()->to($this->mobileShowUrl());
    }

    protected function mobileResumeUrl(): string
    {
        return url()->current().'/reprise';
    }
}
