@php
    $labels = collect(\App\Support\Modules::ALL)->map(fn ($m) => $m[0]);
    $dependents = collect(\App\Support\Modules::ALL)->keys()->mapWithKeys(fn ($k) => [$k => \App\Support\Modules::dependents($k)]);
@endphp
<x-app-layout>
    <x-slot name="title">Modules</x-slot>
    <x-slot name="header">Modules</x-slot>

    <p class="text-sm text-slate-500">
        Un module désactivé disparaît complètement : ses pages et adresses répondent 404, il quitte le menu, l'accueil, la recherche, le plan du site
        et le mode terminal, son onglet d'administration est masqué et ses tâches planifiées sont suspendues. <strong>Ses données sont conservées</strong> :
        le réactiver remet tout en place. Le cœur du site (accueil, présentation, administration, comptes, sécurité) n'est pas désactivable.
    </p>

    <form method="POST" action="{{ route('admin.modules.update') }}" class="space-y-6"
          x-data="{
              on: @js(collect(\App\Support\Modules::ALL)->keys()->mapWithKeys(fn ($k) => [$k => ! in_array($k, $disabled, true)])),
              requires: @js(collect(\App\Support\Modules::ALL)->map(fn ($m) => $m[3])),
              active(key) { return this.on[key] && this.requires[key].every((p) => this.active(p)); },
              blockedBy(key) { return this.requires[key].filter((p) => ! this.active(p)); },
          }">
        @csrf
        @method('PUT')

        @foreach ($groups as $group => $modules)
            <x-admin.section :title="$group">
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($modules as $module)
                        @php $key = $module['key']; @endphp
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                               :class="active(@js($key)) ? 'border-primary-200 bg-primary-50/40' : 'border-slate-200 opacity-75'">
                            <input type="checkbox" name="enabled[]" value="{{ $key }}" x-model="on[@js($key)]"
                                   class="mt-1 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2 font-medium text-slate-900">
                                    {{ $module['label'] }}
                                    <span x-show="on[@js($key)] && ! active(@js($key))" x-cloak class="badge-amber">inactif : dépendance désactivée</span>
                                </span>
                                <span class="block text-sm text-slate-500">{{ $module['description'] }}</span>
                                @if ($module['requires'])
                                    <span class="mt-1 block text-xs text-slate-400">Nécessite : {{ collect($module['requires'])->map(fn ($r) => $labels[$r])->join(', ') }}</span>
                                @endif
                                @if ($dependents[$key])
                                    <span x-show="! on[@js($key)]" x-cloak class="mt-1 block text-xs font-medium text-amber-700">
                                        Désactive aussi : {{ collect($dependents[$key])->map(fn ($d) => $labels[$d])->join(', ') }}
                                    </span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            </x-admin.section>
        @endforeach

        <x-admin.form-actions can="modules.manage" />
    </form>
</x-app-layout>
