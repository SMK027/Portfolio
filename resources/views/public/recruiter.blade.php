<x-public-layout :title="__('Candidature').' — '.$link->label" :description="$profile->headline">
    @push('head')<meta name="robots" content="noindex, nofollow">@endpush

    @if ($preview)
        <div class="bg-amber-100 px-4 py-2 text-center text-sm text-amber-900">
            {{ __('Aperçu administrateur : votre visite n\'est pas comptée.') }}
            <a href="{{ route('admin.recruiter-links.show', $link) }}" class="font-semibold underline">{{ __('Retour au suivi') }}</a>
        </div>
    @endif

    <section class="bg-gradient-to-br from-slate-900 via-slate-800 to-primary-900 text-white">
        <div class="mx-auto flex max-w-5xl flex-col items-center gap-8 px-4 py-14 sm:flex-row sm:px-6">
            @if ($profile->photoUrl())
                <img src="{{ $profile->photoUrl() }}" alt="" class="h-32 w-32 flex-none rounded-full object-cover ring-4 ring-white/20">
            @endif
            <div class="text-center sm:text-left">
                <p class="text-sm font-semibold uppercase tracking-wider text-primary-200">{{ __('À l\'attention de') }} {{ $link->label }}</p>
                <h1 class="mt-2 font-display text-4xl font-bold">{{ $profile->fullName() }}</h1>
                @if ($profile->headline)<p class="mt-2 text-lg text-slate-300">{{ $profile->headline }}</p>@endif
                @if ($profile->location)<p class="mt-1 inline-flex items-center gap-1 text-sm text-slate-400"><x-icon name="map-pin" class="h-4 w-4" /> {{ $profile->location }}</p>@endif
                <div class="mt-6 flex flex-wrap justify-center gap-3 sm:justify-start">
                    @if ($hasCv)
                        <a href="{{ route('recruiter.cv', $link->token) }}" target="_blank" class="btn-primary"><x-icon name="download" class="h-4 w-4" /> {{ __('Télécharger mon CV') }}</a>
                    @endif
                    @if (\App\Models\Page::isKeyAccessibleBy('rendez-vous', null))
                        <a href="{{ route('appointments.show') }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-4 py-2 text-sm font-semibold text-white hover:bg-white/20"><x-icon name="calendar" class="h-4 w-4" /> {{ __('Prendre rendez-vous') }}</a>
                    @endif
                    @if ($profile->email)
                        <a href="mailto:{{ $profile->email }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-4 py-2 text-sm font-semibold text-white hover:bg-white/20"><x-icon name="mail" class="h-4 w-4" /> {{ __('M\'écrire') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-5xl space-y-14 px-4 py-12 sm:px-6">
        @if ($link->message)
            <section class="card border-l-4 border-l-primary-500 p-6">
                <div class="prose prose-slate max-w-none dark:prose-invert">{!! nl2br(e($link->message)) !!}</div>
                <p class="mt-4 text-sm font-semibold text-slate-700">— {{ $profile->first_name ?? $profile->fullName() }}</p>
            </section>
        @endif

        @if ($skills->isNotEmpty())
            <section aria-labelledby="r-skills">
                <h2 id="r-skills" class="mb-4 font-display text-2xl font-bold text-slate-900">{{ __('Compétences clés') }}</h2>
                <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($skills as $skill)
                        <li class="card flex items-center justify-between gap-3 px-4 py-3">
                            <span class="font-medium text-slate-800">{{ $skill->name }}</span>
                            <x-skill-level :level="$skill->level" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($projects->isNotEmpty())
            <section aria-labelledby="r-projects">
                <h2 id="r-projects" class="mb-4 font-display text-2xl font-bold text-slate-900">{{ __('Projets phares') }}</h2>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($projects as $project)
                        <x-project-card :project="$project" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($experiences->isNotEmpty())
            <section aria-labelledby="r-experiences">
                <h2 id="r-experiences" class="mb-4 font-display text-2xl font-bold text-slate-900">{{ __('Expériences récentes') }}</h2>
                <ol class="space-y-3">
                    @foreach ($experiences as $experience)
                        <li class="card p-4">
                            <p class="font-semibold text-slate-900">{{ $experience->title }} <span class="font-normal text-slate-500">— {{ $experience->company }}</span></p>
                            <p class="text-sm text-slate-500">{{ $experience->start_date?->translatedFormat('F Y') }} → {{ $experience->end_date?->translatedFormat('F Y') ?? __('aujourd\'hui') }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <p class="text-center"><a href="{{ route('home') }}" class="font-semibold text-primary-600 hover:underline">{{ __('Découvrir le portfolio complet') }} →</a></p>
    </div>

    @if ($viewId)
        @push('scripts')
            <script>
                (() => {
                    const url = @js(route('recruiter.duration', $link->token));
                    let total = 0, since = document.visibilityState === 'visible' ? performance.now() : null;
                    const seconds = () => Math.round((total + (since !== null ? performance.now() - since : 0)) / 1000);
                    const send = () => { const d = new FormData(); d.append('view', @js($viewId)); d.append('seconds', seconds()); navigator.sendBeacon?.(url, d); };
                    setInterval(() => { if (since !== null) send(); }, 15000);
                    document.addEventListener('visibilitychange', () => {
                        if (document.visibilityState === 'hidden') { if (since !== null) { total += performance.now() - since; since = null; } send(); }
                        else since = performance.now();
                    });
                })();
            </script>
        @endpush
    @endif
</x-public-layout>
