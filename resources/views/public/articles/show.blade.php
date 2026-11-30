<x-public-layout :page="$page" :title="$article->title" :description="$article->excerpt" :image="isset($preview) ? null : route('og.article', $article)" type="article">
    @push('head')
        <meta property="article:published_time" content="{{ $article->published_at?->toAtomString() }}">
        <meta property="article:modified_time" content="{{ $article->updated_at?->toAtomString() }}">
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context'      => 'https://schema.org',
            '@type'         => 'BlogPosting',
            'headline'      => \Illuminate\Support\Str::limit($article->title, 110),
            'description'   => $article->excerpt,
            'image'         => $article->thumbnailUrl() ? url($article->thumbnailUrl()) : null,
            'datePublished' => $article->published_at?->toAtomString(),
            'dateModified'  => $article->updated_at?->toAtomString(),
            'author'        => array_values(array_filter([$article->author, ...$article->coauthors]))
                ? collect([$article->author, ...$article->coauthors])->filter()->map(fn ($u) => ['@type' => 'Person', 'name' => $u->name])->values()->all() : null,
            'mainEntityOfPage' => route('articles.show', $article),
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endpush
    @php $preview = $preview ?? false; @endphp
    @if ($preview)
        @push('head')<meta name="robots" content="noindex, nofollow">@endpush
        <div class="bg-amber-400 px-4 py-2 text-center text-sm font-medium text-amber-950">
            {{ __('Aperçu d\'un brouillon partagé pour relecture — non publié, ne pas diffuser.') }}
            {{ __('Lien valable jusqu\'au :date.', ['date' => $article->preview_expires_at->translatedFormat(__('j F Y à H:i'))]) }}
        </div>
    @endif
    {{-- Progression de lecture : fine barre collée sous le menu --}}
    <div x-data="readingProgress" data-target="#article-body" class="pointer-events-none sticky top-16 z-30 -mb-1 h-1"
         role="progressbar" aria-label="{{ __('Progression de la lecture') }}" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="Math.round(progress)">
        <div class="h-full origin-left bg-gradient-to-r from-primary-500 to-accent-500 transition-[width] duration-150 ease-out" :style="`width: ${progress}%`" style="width: 0"></div>
    </div>
    <article id="article-body">
        <header class="relative overflow-hidden bg-slate-900">
            @if ($article->thumbnailUrl())
                <img src="{{ $article->thumbnailUrl() }}" alt="" fetchpriority="high" decoding="async" class="absolute inset-0 h-full w-full object-cover opacity-30">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-900 via-slate-900/70 to-slate-900/40"></div>
            @else
                <div class="absolute inset-0 bg-gradient-to-br from-slate-900 via-slate-800 to-primary-900"></div>
            @endif
            <div class="relative mx-auto max-w-3xl px-4 py-14 sm:px-6 sm:py-20">
                @unless ($preview)
                <a href="{{ route('articles.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-300 hover:text-white">
                    <x-icon name="arrow-left" class="h-4 w-4" /> {{ $page->title }}
                </a>
                @endunless

                @unless ($article->isPublished() || $preview)
                    <p class="mt-4"><span class="badge-amber">{{ $article->status() }} — {{ __('aperçu administrateur') }}</span></p>
                @endunless

                <div class="mt-5 flex flex-wrap gap-2">
                    @if ($article->is_pinned)
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-400 px-2.5 py-0.5 text-xs font-semibold text-amber-950"><x-icon name="pin" class="h-3.5 w-3.5" /> {{ __('Épinglé') }}</span>
                    @endif
                    @foreach ($article->themes as $theme)
                        <a href="{{ route('articles.index', ['theme' => $theme->slug]) }}" class="rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-medium text-white hover:bg-white/20">{{ $theme->name }}</a>
                    @endforeach
                </div>

                <h1 class="mt-4 font-display text-3xl font-bold tracking-tight text-white sm:text-5xl">{{ $article->title }}</h1>
                @if ($article->excerpt)
                    <p class="mt-4 text-lg text-slate-300">{{ $article->excerpt }}</p>
                @endif

                <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-300">
                    <span>{{ __('Par') }} <strong class="text-white">{{ $article->author?->name }}</strong>
                        @if ($article->coauthors->isNotEmpty())
                            {{ __('avec') }} <strong class="text-white">{{ $article->coauthors->pluck('name')->join(', ', ' '.__('et').' ') }}</strong>
                        @endif
                    </span>
                    @if ($article->published_at)
                        <time datetime="{{ $article->published_at->toIso8601String() }}" class="inline-flex items-center gap-1"><x-icon name="calendar" class="h-4 w-4" /> {{ $article->published_at->translatedFormat(__('j F Y')) }}</time>
                    @endif
                    <span class="inline-flex items-center gap-1"><x-icon name="clock" class="h-4 w-4" /> {{ __(':n min de lecture', ['n' => $article->readingTime()]) }}</span>
                </div>
            </div>
        </header>

        @php $seriesArticles = $article->seriesArticles(); @endphp
        @if ($seriesArticles->count() > 1)
            @php
                $index = $seriesArticles->search(fn ($a) => $a->id === $article->id);
                $previousPart = $index !== false && $index > 0 ? $seriesArticles[$index - 1] : null;
                $nextPart = $index !== false ? $seriesArticles->get($index + 1) : null;
            @endphp
            <nav aria-label="{{ __('Série') }}" class="mx-auto mt-8 max-w-3xl px-4 sm:px-6">
                <details class="rounded-xl border border-primary-200 bg-primary-50/60 p-4 dark:border-primary-900 dark:bg-primary-950/30" @if ($index === false) open @endif>
                    <summary class="cursor-pointer text-sm font-semibold text-primary-800 dark:text-primary-200">
                        {{ __('Série') }} « {{ $article->series }} »
                        @if ($index !== false) — {{ __('partie :n sur :total', ['n' => $index + 1, 'total' => $seriesArticles->count()]) }} @endif
                    </summary>
                    <ol class="mt-3 list-decimal space-y-1 pl-6 text-sm">
                        @foreach ($seriesArticles as $part)
                            <li>
                                @if ($part->id === $article->id)
                                    <strong aria-current="page">{{ $part->title }}</strong>
                                @else
                                    <a href="{{ route('articles.show', $part) }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ $part->title }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </details>
            </nav>
        @endif

        @php $toc = $article->tableOfContents(); @endphp
        <div @class(['mx-auto px-4 py-12 sm:px-6', 'max-w-3xl' => ! $toc, 'max-w-6xl lg:grid lg:grid-cols-[minmax(0,48rem)_15rem] lg:justify-center lg:gap-12' => $toc])>
        @if ($toc)
            {{-- Sommaire : colonne fixe sur grand écran, bloc repliable sur mobile --}}
            @php
                // Ancêtres de chaque titre (pour surligner le parent d'une section repliée)
                $parents = [];
                $walk = function (array $items, array $ancestors) use (&$walk, &$parents) {
                    foreach ($items as $item) {
                        $parents[$item['id']] = $ancestors;
                        $walk($item['children'], [...$ancestors, $item['id']]);
                    }
                };
                $tree = $article->tableOfContentsTree();
                $walk($tree, []);
                $hasNested = collect($tree)->contains(fn ($item) => $item['children']);
            @endphp
            <aside class="mb-10 lg:order-2 lg:mb-0" x-data="tableOfContents(@js($parents))">
                <nav aria-label="{{ __('Sommaire') }}" class="lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto">
                    <details class="group rounded-xl border border-slate-200 bg-white p-4 lg:border-0 lg:bg-transparent lg:p-0" :open="wide" x-init="wide = window.matchMedia('(min-width: 1024px)').matches">
                        <summary class="flex cursor-pointer list-none items-center justify-between font-display text-sm font-semibold uppercase tracking-wide text-slate-900 lg:pointer-events-none">
                            {{ __('Sommaire') }}
                            <x-icon name="chevron-right" class="h-4 w-4 text-slate-400 transition group-open:rotate-90 lg:hidden" />
                        </summary>
                        @if ($hasNested)
                            <button type="button" @click="toggleAll()" class="mt-2 text-xs font-semibold text-primary-600 hover:text-primary-700"
                                    x-text="allCollapsed ? @js(__('Tout déplier')) : @js(__('Tout replier'))">{{ __('Tout replier') }}</button>
                        @endif
                        <div class="mt-3 text-sm">
                            @include('public.articles.partials.toc-items', ['items' => $tree, 'depth' => 0, 'parentId' => null])
                        </div>
                    </details>
                </nav>
            </aside>
        @endif

        <div class="min-w-0 space-y-10 lg:order-1">
            @if ($article->images()->isNotEmpty())
                <x-carousel :images="$article->images()" :title="$article->title" :label="__('Images de l\'article')" />
            @endif

            <div class="editor-content prose-lg">@editorjs($article->content)</div>

            @if ($article->documents()->isNotEmpty())
                <section>
                    <h2 class="mb-4 font-display text-xl font-semibold text-slate-900">{{ __('Documents') }}</h2>
                    <x-file-list :documents="$article->documents()" />
                </section>
            @endif

            @if ($reactions ?? null)
                {{-- Réactions anonymes : un vote par emoji et par visiteur --}}
                <section x-data="articleReactions(@js($reactions), @js(route('articles.reactions', $article)))" class="border-t border-slate-200 pt-6">
                    <h2 class="mb-3 text-sm font-semibold text-slate-700">{{ __('Cet article vous a plu ?') }}</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Models\ArticleReaction::EMOJIS as $key => [$emoji, $label])
                            <button type="button" @click="toggle(@js($key))" :disabled="busy"
                                    :aria-pressed="mine.includes(@js($key)).toString()" aria-label="{{ __($label) }}" title="{{ __($label) }}"
                                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm transition disabled:opacity-60"
                                    :class="mine.includes(@js($key)) ? 'border-primary-400 bg-primary-50 text-primary-700' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'">
                                <span class="text-base leading-none" aria-hidden="true">{{ $emoji }}</span>
                                <span class="tabular-nums" x-text="counts[@js($key)] ?? 0">{{ $reactions['counts'][$key] ?? 0 }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p x-show="error" x-cloak class="form-error mt-2" x-text="error"></p>
                </section>
            @endif

            @auth
                @if (auth()->user()->isAdmin())
                    <div class="border-t border-slate-200 pt-6">
                        <a href="{{ route('admin.articles.edit', $article) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" /> {{ __('Modifier cet article') }}</a>
                    </div>
                @endif
            @endauth
        </div>
        </div>
    </article>

    @if (isset($previousPart) && ($previousPart || $nextPart))
        <nav aria-label="{{ __('Navigation dans la série') }}" class="mx-auto mb-12 flex max-w-3xl flex-wrap justify-between gap-4 px-4 sm:px-6">
            @if ($previousPart)
                <a href="{{ route('articles.show', $previousPart) }}" rel="prev" class="btn-secondary">← {{ $previousPart->title }}</a>
            @else <span></span> @endif
            @if ($nextPart)
                <a href="{{ route('articles.show', $nextPart) }}" rel="next" class="btn-primary">{{ $nextPart->title }} →</a>
            @endif
        </nav>
    @endif

    @if ($related->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="mb-5 font-display text-2xl font-bold text-slate-900">{{ __('À lire aussi') }}</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)
                    <x-article-card :article="$item" />
                @endforeach
            </div>
        </section>
    @endif
</x-public-layout>
