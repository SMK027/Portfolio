<x-app-layout>
    <x-slot name="title">Mode terminal</x-slot>
    <x-slot name="header">Mode terminal</x-slot>
    @can('panel-action', 'terminal.write')
        <x-slot name="actions">
            <a href="{{ route('terminal') }}" target="_blank" class="btn-secondary"><x-icon name="terminal" class="h-4 w-4" /> Ouvrir le terminal</a>
            <a href="{{ route('admin.terminal-commands.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Nouvelle commande</a>
        </x-slot>
    @endcan

    <p class="text-sm text-slate-500">
        Le portfolio en ligne de commande (<a href="{{ route('terminal') }}" class="underline" target="_blank">/terminal</a>, touche ² ou ` depuis le site).
        Une commande personnalisée portant le nom d'une commande intégrée la remplace.
    </p>

    <x-admin.section title="Commandes personnalisées" description="Texte affiché, lien ouvert ou alias. Une commande cachée n'apparaît ni dans help ni dans l'autocomplétion, et débloque le succès secret « Initié ».">
        @if ($commands->isEmpty())
            <p class="text-sm text-slate-500">Aucune commande personnalisée pour l'instant.</p>
        @else
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead><tr><th>Commande</th><th>Action</th><th class="hidden md:table-cell">Description (help)</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($commands as $command)
                            <tr @class(['opacity-60' => ! $command->is_active])>
                                <td>
                                    <code class="font-mono font-semibold text-slate-900">{{ $command->name }}</code>
                                    @if ($command->aliases)<span class="block text-xs text-slate-500">alias : {{ $command->aliases }}</span>@endif
                                    @if ($command->is_hidden)<span class="badge-amber mt-1">cachée</span>@endif
                                    @unless ($command->is_active)<span class="badge-slate mt-1">inactive</span>@endunless
                                    @if (isset($builtins[$command->name]))<span class="badge-slate mt-1">remplace l'intégrée</span>@endif
                                </td>
                                <td class="text-sm">
                                    {{ \App\Models\TerminalCommand::TYPES[$command->type] }}
                                    <span class="block max-w-xs truncate font-mono text-xs text-slate-500">{{ $command->type === 'text' ? \Illuminate\Support\Str::limit($command->content, 60) : $command->target }}</span>
                                </td>
                                <td class="hidden text-sm text-slate-600 md:table-cell">{{ $command->is_hidden ? '—' : ($command->description ?: '—') }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <x-admin.edit-link can="terminal.write" :href="route('admin.terminal-commands.edit', $command)" />
                                    <x-admin.delete-button can="terminal.delete" :action="route('admin.terminal-commands.destroy', $command)" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.section>

    <form method="POST" action="{{ route('admin.terminal-commands.builtins') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-admin.section title="Message d'accueil" description="Affiché à l'ouverture du terminal. Variables : {nom}, {user}.">
            <x-form.textarea name="welcome" :value="$welcome" rows="3" maxlength="1000" />
        </x-admin.section>

        <x-admin.section title="Commandes intégrées" description="Désactivée : la commande n'existe plus. Masquée : elle fonctionne mais n'apparaît ni dans help ni dans l'autocomplétion. Description vide : texte par défaut. Certaines commandes n'apparaissent que si la page concernée est publique (cv, ssh, sections…).">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead><tr><th>Commande</th><th class="text-center">Active</th><th class="text-center">Masquée</th><th>Description (help) / message</th></tr></thead>
                    <tbody>
                        @foreach ($builtins as $name => $builtin)
                            <tr>
                                <td><code class="font-mono font-semibold text-slate-900">{{ $name }}</code></td>
                                <td class="text-center">
                                    <input type="checkbox" name="builtins[{{ $name }}][enabled]" value="1" @checked($builtin['enabled']) @disabled($builtin['locked'])
                                           aria-label="Activer {{ $name }}" class="rounded border-slate-300 text-primary-600">
                                    @if ($builtin['locked'])<span class="block text-[11px] text-slate-400">toujours</span>@endif
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" name="builtins[{{ $name }}][hidden]" value="1" @checked($builtin['hidden']) @disabled($builtin['locked'])
                                           aria-label="Masquer {{ $name }}" class="rounded border-slate-300 text-primary-600">
                                </td>
                                <td class="min-w-[18rem] space-y-2">
                                    <input type="text" name="builtins[{{ $name }}][description]" maxlength="150" class="form-input text-sm"
                                           value="{{ $builtin['description'] }}" placeholder="{{ $builtin['default_description'] ?? '(absente de help)' }}" aria-label="Description de {{ $name }}">
                                    @if ($builtin['default_message'] !== null)
                                        <textarea name="builtins[{{ $name }}][message]" rows="2" maxlength="500" class="form-input font-mono text-xs"
                                                  aria-label="Message de {{ $name }}" placeholder="{{ $builtin['default_message'] }}">{{ $builtin['message'] }}</textarea>
                                        <p class="text-[11px] text-slate-400">Message affiché. Variables : {user}, {args}.</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.section>

        <x-admin.form-actions can="terminal.write" label="Enregistrer les commandes intégrées" />
    </form>
</x-app-layout>
