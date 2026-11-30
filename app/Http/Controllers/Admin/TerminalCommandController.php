<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TerminalCommand;
use App\Support\TerminalBuiltins;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Mode terminal : commandes intégrées (réglages) et commandes personnalisées. */
class TerminalCommandController extends Controller
{
    public function index(): View
    {
        return view('admin.terminal-commands.index', [
            'commands' => TerminalCommand::ordered()->get(),
            'builtins' => TerminalBuiltins::settings(),
            'welcome'  => TerminalBuiltins::welcome(),
        ]);
    }

    public function create(): View
    {
        return view('admin.terminal-commands.form', ['command' => new TerminalCommand(['type' => 'text', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        TerminalCommand::create($this->validated($request));

        return redirect()->route('admin.terminal-commands.index')->with('success', 'Commande ajoutée.');
    }

    public function edit(TerminalCommand $command): View
    {
        return view('admin.terminal-commands.form', ['command' => $command]);
    }

    public function update(Request $request, TerminalCommand $command): RedirectResponse
    {
        $command->update($this->validated($request, $command));

        return redirect()->route('admin.terminal-commands.index')->with('success', 'Commande mise à jour.');
    }

    public function destroy(TerminalCommand $command): RedirectResponse
    {
        $command->delete();

        return redirect()->route('admin.terminal-commands.index')->with('success', 'Commande supprimée.');
    }

    public function updateBuiltins(Request $request): RedirectResponse
    {
        $request->validate([
            'builtins'                 => ['array'],
            'builtins.*.description'   => ['nullable', 'string', 'max:150'],
            'builtins.*.message'       => ['nullable', 'string', 'max:500'],
            'welcome'                  => ['nullable', 'string', 'max:1000'],
        ]);

        TerminalBuiltins::save((array) $request->input('builtins', []), $request->input('welcome'));

        return back()->with('success', 'Commandes intégrées enregistrées.');
    }

    private function validated(Request $request, ?TerminalCommand $command = null): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:32', 'regex:'.TerminalCommand::NAME_PATTERN, Rule::unique('terminal_commands', 'name')->ignore($command)],
            'aliases'     => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:150'],
            'type'        => ['required', Rule::in(array_keys(TerminalCommand::TYPES))],
            'content'     => ['nullable', 'required_if:type,text', 'string', 'max:5000'],
            'target'      => ['nullable', 'required_unless:type,text', 'string', 'max:500'],
            'position'    => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'name.regex'              => 'Le nom doit commencer par une lettre ou un chiffre et ne contenir que des minuscules, chiffres, « - » et « _ ».',
            'content.required_if'     => 'Saisissez le texte à afficher.',
            'target.required_unless'  => 'Saisissez l\'adresse ou la commande cible.',
        ]);

        $data['name'] = strtolower($data['name']);
        $aliases = array_values(array_unique(array_filter(preg_split('/[\s,]+/', strtolower((string) ($data['aliases'] ?? ''))))));
        $errors = [];

        foreach ($aliases as $alias) {
            if (! preg_match(TerminalCommand::NAME_PATTERN, $alias) || $alias === $data['name']) {
                $errors['aliases'] = "Alias invalide : « {$alias} ».";
            }
        }
        // Un nom ou un alias ne peut pas déjà désigner une autre commande personnalisée.
        $taken = TerminalCommand::when($command, fn ($q) => $q->whereKeyNot($command->id))->get()
            ->flatMap(fn (TerminalCommand $c) => [$c->name, ...$c->aliasList()]);
        if ($clash = collect([$data['name'], ...$aliases])->intersect($taken)->first()) {
            $errors['aliases'] = "« {$clash} » est déjà utilisé par une autre commande.";
        }

        if ($data['type'] === 'link' && ! preg_match('#^(https?://|/)#', $data['target'])) {
            $errors['target'] = 'L\'adresse doit commencer par https://, http:// ou / (page du site).';
        }
        if ($data['type'] === 'alias' && in_array(strtok(trim($data['target']), ' '), [$data['name'], ...$aliases], true)) {
            $errors['target'] = 'Une commande ne peut pas s\'appeler elle-même.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [
            ...$data,
            'aliases'   => $aliases ? implode(' ', $aliases) : null,
            'content'   => $data['type'] === 'text' ? $data['content'] : null,
            'target'    => $data['type'] === 'text' ? null : trim($data['target']),
            'position'  => $data['position'] ?? 0,
            'is_hidden' => $request->boolean('is_hidden'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
