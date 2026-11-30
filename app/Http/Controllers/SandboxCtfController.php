<?php

namespace App\Http\Controllers;

use App\Achievements\SandboxCtf;
use App\Models\CtfProgress;
use App\Services\Achievements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Défis CTF de la machine SSH : état, indices payants et validation des drapeaux. */
class SandboxCtfController extends Controller
{
    public function __construct(private Achievements $achievements)
    {
    }

    public function state(): JsonResponse
    {
        return response()->json($this->summary())->header('Cache-Control', 'no-store');
    }

    public function hint(Request $request): JsonResponse
    {
        $number = $this->number($request);
        $progress = $this->progress($number, true);

        if (! $progress->solved_at && $progress->hints < count(SandboxCtf::ALL[$number][3])) {
            $progress->increment('hints');
        }

        return response()->json($this->summary());
    }

    public function submit(Request $request): JsonResponse
    {
        $number = $this->number($request);
        $flag = (string) $request->validate(['flag' => ['required', 'string', 'max:120']])['flag'];

        if (! SandboxCtf::check($number, $flag)) {
            return response()->json(['message' => __('Drapeau incorrect. Persévérez !')], 422);
        }

        $progress = $this->progress($number, true);
        if (! $progress->solved_at) {
            $progress->update(['solved_at' => now(), 'points' => SandboxCtf::points($number, (int) $progress->hints)]);
            if ($this->achievements->eligible()) {
                $this->achievements->record('sandbox_ctf', (string) $number);
            }
        }

        return response()->json($this->summary() + [
            'message' => __('Drapeau validé : +:points points !', ['points' => $progress->points]),
        ]);
    }

    private function number(Request $request): int
    {
        return (int) $request->validate(['number' => ['required', 'integer', 'between:1,'.count(SandboxCtf::ALL)]])['number'];
    }

    private function progress(int $number, bool $create = false): ?CtfProgress
    {
        $visitor = $this->achievements->visitor($create);
        if (! $visitor) {
            return null;
        }

        return $create
            ? CtfProgress::firstOrCreate(['achievement_visitor_id' => $visitor->id, 'challenge' => $number])
            : CtfProgress::where(['achievement_visitor_id' => $visitor->id, 'challenge' => $number])->first();
    }

    /** @return array{score: int, max: int, challenges: list<array>} */
    private function summary(): array
    {
        $visitor = $this->achievements->visitor();
        $rows = $visitor ? CtfProgress::where('achievement_visitor_id', $visitor->id)->get()->keyBy('challenge') : collect();

        $challenges = collect(SandboxCtf::ALL)->map(function ($challenge, $number) use ($rows) {
            [$title, $points, , $hints] = $challenge;
            $row = $rows->get($number);
            $used = (int) ($row->hints ?? 0);

            return [
                'number'    => $number,
                'title'     => __($title),
                'points'    => $points,
                'available' => $row?->solved_at ? $row->points : SandboxCtf::points($number, $used),
                'solved'    => (bool) $row?->solved_at,
                'hints'     => array_map(fn ($hint) => __($hint), array_slice($hints, 0, $used)),
                'hintsLeft' => count($hints) - $used,
            ];
        })->values();

        return [
            'score'      => (int) $rows->sum('points'),
            'max'        => SandboxCtf::maxScore(),
            'challenges' => $challenges->all(),
        ];
    }
}
