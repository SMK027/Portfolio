<x-public-layout :title="$query !== '' ? __('Recherche').' : '.$query : __('Recherche')">
    @push('head')<meta name="robots" content="noindex, follow">@endpush
    <x-page-header :title="__('Recherche')" :intro="$query !== '' ? __(':count résultat(s) pour « :query »', ['count' => $results->count(), 'query' => $query]) : __('Articles, projets, compétences, parcours…')" />

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:px-6">
        <form method="GET" action="{{ route('search') }}" class="flex gap-2" role="search">
            <input type="search" name="q" value="{{ $query }}" minlength="2" maxlength="100" required autofocus placeholder="{{ __('Rechercher…') }}" class="form-input flex-1" aria-label="{{ __('Rechercher') }}">
            <button class="btn-primary"><x-icon name="search" class="h-4 w-4" /> {{ __('Rechercher') }}</button>
        </form>

        @if ($query !== '' && mb_strlen(trim($query)) < \App\Services\SiteSearch::MIN_LENGTH)
            <p class="text-sm text-slate-500">Saisissez au moins {{ \App\Services\SiteSearch::MIN_LENGTH }} caractères.</p>
        @endif
        @if ($suggestion && $results->isNotEmpty())
            <p class="text-sm text-slate-600">{{ __('Aucun résultat exact. Résultats pour') }} <a href="{{ route('search', ['q' => $suggestion]) }}" class="font-medium text-primary-700 underline">« {{ $suggestion }} »</a>.</p>
        @elseif ($query !== '' && mb_strlen(trim($query)) >= \App\Services\SiteSearch::MIN_LENGTH && $results->isEmpty())
            <x-empty-state icon="search" message="Aucun résultat. Essayez un autre mot ou une orthographe différente." />
        @endif

        <ul class="space-y-3">
            @foreach ($results as $result)
                <li>
                    <a href="{{ $result['url'] }}" class="card block p-4 transition hover:border-primary-200 hover:shadow-md">
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-600">{{ $result['type'] }}</span>
                        <span class="ml-1 font-medium text-slate-900">{{ \App\Services\SiteSearch::highlight($result['title'], $terms) }}</span>
                        @if ($result['excerpt'])<p class="mt-1 text-sm text-slate-500">{{ \App\Services\SiteSearch::highlight($result['excerpt'], $terms) }}</p>@endif
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</x-public-layout>
