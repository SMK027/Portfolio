<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QualityAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Réception des audits Lighthouse et axe lancés par l'intégration continue (.github/workflows/audit.yml). */
class QualityAuditController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_if(\App\Support\Modules::disabled('audits'), 404);
        $data = $request->validate([
            'run_id'                    => ['required', 'string', 'max:64'],
            'commit'                    => ['nullable', 'string', 'max:40'],
            'results'                   => ['required', 'array', 'min:1', 'max:50'],
            'results.*.url'             => ['required', 'url', 'max:500'],
            'results.*.performance'     => ['nullable', 'integer', 'between:0,100'],
            'results.*.accessibility'   => ['nullable', 'integer', 'between:0,100'],
            'results.*.best_practices'  => ['nullable', 'integer', 'between:0,100'],
            'results.*.seo'             => ['nullable', 'integer', 'between:0,100'],
            'results.*.axe_violations'  => ['nullable', 'integer', 'min:0', 'max:10000'],
            'results.*.axe_details'     => ['nullable', 'array', 'max:100'],
            'results.*.axe_details.*.id'     => ['required', 'string', 'max:100'],
            'results.*.axe_details.*.impact' => ['nullable', 'string', 'max:20'],
            'results.*.axe_details.*.nodes'  => ['nullable', 'integer', 'min:0'],
            'results.*.axe_details.*.help'   => ['nullable', 'string', 'max:300'],
            'results.*.report_url'      => ['nullable', 'url', 'max:500'],
        ]);

        // Un nouvel envoi pour le même passage remplace le précédent.
        QualityAudit::where('run_id', $data['run_id'])->delete();
        $now = now();
        foreach ($data['results'] as $result) {
            QualityAudit::create($result + ['run_id' => $data['run_id'], 'commit' => $data['commit'] ?? null, 'created_at' => $now]);
        }
        // Historique limité à un an.
        QualityAudit::where('created_at', '<', $now->copy()->subYear())->delete();

        return response()->json(['data' => ['stored' => count($data['results'])]], 201);
    }
}
