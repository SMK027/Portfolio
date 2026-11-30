@php
    $color = fn (?int $score) => match (true) {
        $score === null => 'text-slate-400',
        $score >= 90    => 'text-emerald-600',
        $score >= 50    => 'text-amber-600',
        default         => 'text-red-600',
    };
@endphp
<x-app-layout>
    <x-slot name="title">Audits qualité</x-slot>
    <x-slot name="header">Audits qualité</x-slot>

    <p class="text-sm text-slate-500">
        Lighthouse (performance, accessibilité, bonnes pratiques, SEO) et axe (violations d'accessibilité), lancés par l'intégration continue
        (<code>.github/workflows/audit.yml</code>) à chaque push sur <code>main</code> et chaque semaine.
    </p>

    @if (! $latest)
        <x-admin.section title="Aucun audit reçu">
            <ol class="list-decimal space-y-1 pl-5 text-sm text-slate-600">
                <li>Créez un compte de service avec l'autorisation « Envoyer les résultats des audits Lighthouse et axe ».</li>
                <li>Dans les secrets du dépôt, ajoutez <code>AUDIT_BASE_URL</code> (adresse du site) et <code>AUDIT_API_TOKEN</code> (jeton du compte de service).</li>
                <li>Lancez le workflow « Audit qualité » ou poussez sur <code>main</code>.</li>
            </ol>
        </x-admin.section>
    @else
        <x-admin.section title="Dernier audit" :description="$latest['created_at']->translatedFormat('j F Y à H:i').($latest['commit'] ? ' · commit '.substr($latest['commit'], 0, 7) : '')">
            <div class="grid gap-4 sm:grid-cols-5">
                @foreach (\App\Models\QualityAudit::SCORES as $key => $label)
                    <div class="rounded-xl border border-slate-200 p-4 text-center">
                        <p class="font-display text-3xl font-bold {{ $color($latest['scores'][$key]) }}">{{ $latest['scores'][$key] ?? '—' }}</p>
                        <p class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</p>
                    </div>
                @endforeach
                <div class="rounded-xl border border-slate-200 p-4 text-center">
                    <p @class(['font-display text-3xl font-bold', 'text-emerald-600' => ! $latest['violations'], 'text-red-600' => $latest['violations']])>{{ $latest['violations'] }}</p>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Violations axe</p>
                </div>
            </div>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs uppercase text-slate-500">
                        <tr><th class="py-2 pr-4">Page</th>@foreach (\App\Models\QualityAudit::SCORES as $label)<th class="px-2 py-2 text-center">{{ $label }}</th>@endforeach<th class="px-2 py-2 text-center">axe</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($latest['audits'] as $audit)
                            <tr>
                                <td class="max-w-xs truncate py-2 pr-4">
                                    {{ parse_url($audit->url, PHP_URL_PATH) ?: '/' }}
                                    @if ($audit->report_url)<a href="{{ $audit->report_url }}" target="_blank" rel="noopener" class="ml-1 text-primary-600 hover:underline">rapport</a>@endif
                                </td>
                                @foreach (array_keys(\App\Models\QualityAudit::SCORES) as $key)
                                    <td class="px-2 py-2 text-center font-semibold {{ $color($audit->{$key}) }}">{{ $audit->{$key} ?? '—' }}</td>
                                @endforeach
                                <td class="px-2 py-2 text-center">
                                    @if ($audit->axe_details)
                                        <details><summary class="cursor-pointer {{ $audit->axe_violations ? 'text-red-600' : '' }}">{{ $audit->axe_violations }}</summary>
                                            <ul class="mt-1 space-y-0.5 text-left text-xs text-slate-600">
                                                @foreach ($audit->axe_details as $v)<li><code>{{ $v['id'] }}</code> ({{ $v['impact'] ?? '?' }}, {{ $v['nodes'] ?? 0 }}) — {{ $v['help'] ?? '' }}</li>@endforeach
                                            </ul>
                                        </details>
                                    @else
                                        {{ $audit->axe_violations ?? '—' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.section>

        <x-admin.section title="Historique">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs uppercase text-slate-500">
                        <tr><th class="py-2 pr-4">Date</th><th class="py-2 pr-4">Commit</th>@foreach (\App\Models\QualityAudit::SCORES as $label)<th class="px-2 py-2 text-center">{{ $label }}</th>@endforeach<th class="px-2 py-2 text-center">axe</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($history as $run)
                            <tr>
                                <td class="py-2 pr-4 whitespace-nowrap">{{ $run['created_at']->translatedFormat('j M Y H:i') }}</td>
                                <td class="py-2 pr-4 font-mono text-xs">{{ $run['commit'] ? substr($run['commit'], 0, 7) : '—' }}</td>
                                @foreach ($run['scores'] as $score)<td class="px-2 py-2 text-center font-semibold {{ $color($score) }}">{{ $score ?? '—' }}</td>@endforeach
                                <td class="px-2 py-2 text-center">{{ $run['violations'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-admin.section>
    @endif
</x-app-layout>
