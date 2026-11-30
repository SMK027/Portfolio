<?php

namespace App\Http\Controllers;

use App\Services\Maintenance;
use App\Services\StatusPage;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** Page de statut publique (/statut) et sa version JSON (/statut.json). */
class StatusController extends Controller
{
    public function __construct(private StatusPage $status, private Maintenance $maintenance)
    {
    }

    public function show(): View
    {
        $current = $this->status->latest();

        return view('public.status', [
            'current'    => $current,
            'overall'    => StatusPage::overall($current),
            'histories'  => collect(array_keys($current))->mapWithKeys(fn ($c) => [$c => $this->status->history($c)]),
            'incidents'  => $this->status->incidents(),
            'scheduled'  => $this->maintenance->isScheduled() ? ['starts_at' => $this->maintenance->startsAt(), 'ends_at' => $this->maintenance->endsAt(), 'reason' => $this->maintenance->reason()] : null,
            'checkedAt'  => \App\Models\StatusCheck::max('checked_at'),
        ]);
    }

    public function json(): JsonResponse
    {
        $current = $this->status->latest();

        return response()->json([
            'status'     => StatusPage::overall($current),
            'components' => $current,
            'checked_at' => optional(\App\Models\StatusCheck::max('checked_at'), fn ($d) => \Illuminate\Support\Carbon::parse($d)->toIso8601String()),
        ])->header('Cache-Control', 'public, max-age=60');
    }
}
