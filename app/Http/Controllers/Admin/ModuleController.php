<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Modules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Activation des modules du portfolio (administrateurs, ou personnel avec modules.manage). */
class ModuleController extends Controller
{
    public function edit(): View
    {
        return view('admin.modules.edit', [
            'groups'   => collect(Modules::ALL)->map(fn ($m, $key) => ['key' => $key, 'label' => $m[0], 'group' => $m[1], 'description' => $m[2], 'requires' => $m[3]])->groupBy('group'),
            'disabled' => Modules::disabledByChoice(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled'   => ['array'],
            'enabled.*' => [Rule::in(array_keys(Modules::ALL))],
        ]);

        $before = Modules::disabledByChoice();
        $disabled = array_values(array_diff(array_keys(Modules::ALL), $data['enabled'] ?? []));
        Modules::save($disabled);

        $changes = collect(Modules::ALL)->keys()->map(fn ($key) => match (true) {
            in_array($key, $disabled, true) && ! in_array($key, $before, true) => '− '.Modules::ALL[$key][0],
            ! in_array($key, $disabled, true) && in_array($key, $before, true) => '+ '.Modules::ALL[$key][0],
            default => null,
        })->filter();
        if ($changes->isNotEmpty()) {
            app(\App\Services\AuditTrail::class)->record('modules.updated', meta: ['modifications' => $changes->values()->all()]);
        }

        return back()->with('success', 'Modules enregistrés.');
    }
}
