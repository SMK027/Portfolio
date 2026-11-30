<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QualityAudit;
use Illuminate\View\View;

/** Historique des audits Lighthouse (performance, accessibilité…) et axe. */
class QualityAuditController extends Controller
{
    public function __invoke(): View
    {
        $runs = QualityAudit::orderByDesc('created_at')->limit(1000)->get()->groupBy('run_id');

        $summary = $runs->map(fn ($audits) => [
            'run_id'     => $audits->first()->run_id,
            'commit'     => $audits->first()->commit,
            'created_at' => $audits->first()->created_at,
            'scores'     => collect(QualityAudit::SCORES)->map(fn ($label, $key) => $audits->whereNotNull($key)->isEmpty() ? null : (int) round($audits->avg($key))),
            'violations' => $audits->sum('axe_violations'),
            'audits'     => $audits,
        ])->values();

        return view('admin.quality-audits', [
            'latest'  => $summary->first(),
            'history' => $summary->take(30),
        ]);
    }
}
