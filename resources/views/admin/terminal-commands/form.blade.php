<x-app-layout>
    <x-slot name="title">{{ $command->exists ? 'Commande « '.$command->name.' »' : 'Nouvelle commande' }}</x-slot>
    <x-slot name="header">{{ $command->exists ? 'Commande « '.$command->name.' »' : 'Nouvelle commande du terminal' }}</x-slot>

    <form method="POST" action="{{ $command->exists ? route('admin.terminal-commands.update', $command) : route('admin.terminal-commands.store') }}"
          class="space-y-6" x-data="{ type: @js(old('type', $command->type)) }">
        @csrf
        @if ($command->exists) @method('PUT') @endif

        <x-admin.section title="Commande">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="name" label="Nom" :value="$command->name" required maxlength="32" class="font-mono" autocomplete="off" spellcheck="false"
                              help="Minuscules, chiffres, - et _. Le nom d'une commande intégrée la remplace." />
                <x-form.input name="aliases" label="Alias" :value="$command->aliases" maxlength="255" autocomplete="off" spellcheck="false" help="Autres noms, séparés par des espaces (facultatif)." />
            </div>
            <x-form.input name="description" label="Description affichée par help" :value="$command->description" maxlength="150" help="Vide : la commande n'apparaît pas dans help." />
        </x-admin.section>

        <x-admin.section title="Action">
            <div>
                <span class="form-label">Type</span>
                <div class="flex flex-wrap gap-4">
                    @foreach (\App\Models\TerminalCommand::TYPES as $value => $label)
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                            <input type="radio" name="type" value="{{ $value }}" x-model="type" class="border-slate-300 text-primary-600"> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div x-show="type === 'text'">
                <x-form.textarea name="content" label="Texte affiché" :value="$command->content" rows="8" maxlength="5000" class="font-mono"
                                 help="Variables : {nom} (votre nom), {user}, {args} (arguments saisis), {date}, {heure}. Les adresses https://… deviennent des liens." />
            </div>
            <div x-show="type !== 'text'" x-cloak>
                <x-form.input name="target" label="Cible" :value="$command->target" maxlength="500" spellcheck="false" class="font-mono"
                              help="Lien : https://… ou /page-du-site. Alias : commande exécutée, ex. « ls projets » (les arguments saisis sont ajoutés)." />
            </div>
        </x-admin.section>

        <x-admin.section title="Visibilité">
            <x-form.checkbox name="is_active" label="Commande active" :checked="old('is_active', $command->is_active)" />
            <x-form.checkbox name="is_hidden" label="Commande cachée (absente de help et de l'autocomplétion — débloque le succès secret « Initié »)" :checked="old('is_hidden', $command->is_hidden)" />
            <x-form.input name="position" type="number" label="Ordre dans help" :value="$command->position ?? 0" min="0" max="9999" class="sm:w-40" />
        </x-admin.section>

        <x-admin.form-actions can="terminal.write" :cancel="route('admin.terminal-commands.index')" />
    </form>
</x-app-layout>
