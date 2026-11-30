<x-app-layout>
    <x-slot name="title">Complétude du contenu</x-slot>
    <x-slot name="header">Complétude du contenu</x-slot>

    <x-admin.section title="Score global" description="Images, descriptions et métadonnées des éléments publics. Les éléments importants (photo, CV, couvertures) pèsent davantage.">
        <div class="flex items-center gap-6">
            <p @class(['font-display text-5xl font-bold', 'text-emerald-600' => $score >= 85, 'text-amber-600' => $score >= 60 && $score < 85, 'text-red-600' => $score < 60])>{{ $score }}<span class="text-2xl">/100</span></p>
            <div class="flex-1">
                <div class="h-3 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $score }}" aria-valuemin="0" aria-valuemax="100">
                    <div @class(['h-full rounded-full', 'bg-emerald-500' => $score >= 85, 'bg-amber-500' => $score >= 60 && $score < 85, 'bg-red-500' => $score < 60]) style="width: {{ $score }}%"></div>
                </div>
                <p class="mt-2 text-sm text-slate-500">{{ $passed }} contrôle(s) réussi(s) sur {{ $total }}.</p>
            </div>
        </div>
    </x-admin.section>

    @forelse ($issues as $group => $items)
        <x-admin.section :title="$group.' ('.$items->count().')'">
            <ul class="divide-y divide-slate-100">
                @foreach ($items as $issue)
                    <li>
                        <a href="{{ $issue['url'] }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2 text-sm hover:bg-slate-50">
                            <span class="flex items-center gap-2">
                                <span @class(['h-2 w-2 flex-none rounded-full', 'bg-red-500' => $issue['weight'] >= 3, 'bg-amber-500' => $issue['weight'] === 2, 'bg-slate-400' => $issue['weight'] < 2])></span>
                                {{ $issue['label'] }}
                            </span>
                            <x-icon name="arrow-right" class="h-4 w-4 flex-none text-slate-400" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-admin.section>
    @empty
        <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">Tout est complet, bravo !</p>
    @endforelse
</x-app-layout>
