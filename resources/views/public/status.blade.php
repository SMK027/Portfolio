@php
    use App\Services\StatusPage;
    $styles = [
        StatusPage::OPERATIONAL => ['bg-emerald-500', __('Opérationnel'), 'text-emerald-700 dark:text-emerald-400'],
        StatusPage::DEGRADED    => ['bg-amber-500', __('Performances dégradées'), 'text-amber-700 dark:text-amber-400'],
        StatusPage::OUTAGE      => ['bg-red-500', __('Indisponible'), 'text-red-700 dark:text-red-400'],
        StatusPage::MAINTENANCE => ['bg-sky-500', __('Maintenance'), 'text-sky-700 dark:text-sky-400'],
    ];
    $headline = match ($overall) {
        StatusPage::OUTAGE      => __('Une partie du site est indisponible'),
        StatusPage::DEGRADED    => __('Certains services sont ralentis'),
        StatusPage::MAINTENANCE => __('Maintenance en cours'),
        default                 => __('Tous les services fonctionnent'),
    };
@endphp
<x-public-layout :title="__('Statut du site')" :description="__('Disponibilité du site et de ses services en temps réel.')">
    <x-page-header :title="__('Statut du site')" :intro="__('Disponibilité des services, contrôlée automatiquement toutes les 5 minutes.')" />

    <div class="mx-auto max-w-4xl space-y-10 px-4 py-12 sm:px-6">
        @if (! $current)
            <p class="card p-6 text-slate-600">{{ __('Aucun contrôle n\'a encore été effectué.') }}</p>
        @else
            <div class="card flex items-center gap-4 p-6" role="status">
                <span class="relative flex h-4 w-4">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-60 motion-reduce:hidden {{ $styles[$overall][0] }}"></span>
                    <span class="relative inline-flex h-4 w-4 rounded-full {{ $styles[$overall][0] }}"></span>
                </span>
                <div>
                    <p class="font-display text-xl font-bold text-slate-900">{{ $headline }}</p>
                    @if ($checkedAt)
                        <p class="text-sm text-slate-500">{{ __('Dernier contrôle') }} : <time datetime="{{ \Illuminate\Support\Carbon::parse($checkedAt)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($checkedAt)->diffForHumans() }}</time></p>
                    @endif
                </div>
            </div>

            @if ($scheduled)
                <div class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-100">
                    <strong>{{ __('Maintenance programmée') }}</strong> :
                    {{ $scheduled['starts_at']?->translatedFormat('l j F à H\hi') }}
                    @if ($scheduled['ends_at']) → {{ $scheduled['ends_at']->translatedFormat('l j F à H\hi') }} @endif
                    @if ($scheduled['reason'])<br>{{ $scheduled['reason'] }}@endif
                </div>
            @endif

            <section aria-labelledby="components-title" class="space-y-6">
                <h2 id="components-title" class="font-display text-xl font-bold text-slate-900">{{ __('Composants') }}</h2>
                @foreach ($current as $component => $state)
                    @php $history = $histories[$component]; @endphp
                    <div class="card p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-semibold text-slate-900">{{ StatusPage::label($component) }}</h3>
                            <span class="inline-flex items-center gap-1.5 text-sm font-medium {{ $styles[$state][2] }}"><span class="h-2.5 w-2.5 rounded-full {{ $styles[$state][0] }}"></span>{{ $styles[$state][1] }}</span>
                        </div>
                        <div class="mt-4 flex h-8 gap-px" role="img" aria-label="{{ __('Disponibilité sur :days jours : :uptime %', ['days' => StatusPage::DAYS, 'uptime' => $history['uptime'] ?? '—']) }}">
                            @foreach ($history['days'] as $day)
                                <span title="{{ $day['date']->translatedFormat('j F Y') }} — {{ $day['status'] ? $styles[$day['status']][1].' ('.$day['uptime'].' %)' : __('Aucune donnée') }}"
                                      class="flex-1 rounded-sm {{ $day['status'] ? $styles[$day['status']][0] : 'bg-slate-200 dark:bg-slate-700' }}"></span>
                            @endforeach
                        </div>
                        <div class="mt-2 flex justify-between text-xs text-slate-500">
                            <span>{{ __('Il y a :days jours', ['days' => StatusPage::DAYS]) }}</span>
                            <span>{{ $history['uptime'] !== null ? number_format($history['uptime'], 2, ',', ' ').' % '.__('de disponibilité') : '' }}</span>
                            <span>{{ __('Aujourd\'hui') }}</span>
                        </div>
                    </div>
                @endforeach
            </section>

            <section aria-labelledby="incidents-title">
                <h2 id="incidents-title" class="mb-4 font-display text-xl font-bold text-slate-900">{{ __('Incidents des 30 derniers jours') }}</h2>
                @forelse ($incidents as $incident)
                    <div class="card mb-3 flex flex-wrap items-center justify-between gap-2 p-4 text-sm">
                        <span><span class="font-medium {{ $styles[$incident['status']][2] }}">{{ $styles[$incident['status']][1] }}</span> — {{ StatusPage::label($incident['component']) }}</span>
                        <span class="text-slate-500">
                            {{ $incident['started_at']->translatedFormat('j M H:i') }} →
                            {{ $incident['ended_at'] ? $incident['ended_at']->translatedFormat('j M H:i').' ('.$incident['started_at']->diffForHumans($incident['ended_at'], true).')' : __('en cours') }}
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __('Aucun incident signalé.') }}</p>
                @endforelse
            </section>
        @endif
        <p class="text-xs text-slate-400">{{ __('Données disponibles en JSON :') }} <a class="underline" href="{{ route('status.json') }}">{{ route('status.json') }}</a></p>
    </div>
</x-public-layout>
