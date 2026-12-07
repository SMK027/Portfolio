<x-app-layout>
    <x-slot name="title">Lien recruteur : {{ $link->label }}</x-slot>
    <x-slot name="header">{{ $link->label }}</x-slot>
    <x-slot name="actions">
        <a href="{{ $link->url() }}" target="_blank" class="btn-secondary"><x-icon name="eye" class="h-4 w-4" /> Aperçu</a>
        @can('panel-action', 'internship.update')
            <a href="{{ route('admin.recruiter-links.edit', $link) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" /> Modifier</a>
        @endcan
    </x-slot>

    <x-admin.section title="Lien à partager">
        <div class="flex flex-col gap-2 sm:flex-row" x-data="{ copied: false }">
            <input type="text" readonly value="{{ $link->url() }}" class="form-input flex-1 font-mono text-sm" @focus="$el.select()">
            <button type="button" class="btn-primary" @click="navigator.clipboard.writeText(@js($link->url())); copied = true; setTimeout(() => copied = false, 2000)">
                <span x-text="copied ? 'Copié !' : 'Copier'">Copier</span>
            </button>
        </div>
        <p class="text-sm text-slate-500">
            @if (! $link->isUsable()) <strong class="text-red-600">Lien inactif ou expiré.</strong> @elseif ($link->expires_at) Valable jusqu'au {{ $link->expires_at->translatedFormat('j F Y') }}. @else Sans date d'expiration. @endif
            @if ($link->contact) Contact associé : <a class="underline" href="{{ route('admin.internship.edit', $link->contact) }}">{{ $link->contact->company }}</a>. @endif
        </p>
    </x-admin.section>

    @php $total = $link->views->sum('duration'); @endphp
    <div class="grid gap-4 sm:grid-cols-4">
        @foreach ([
            ['Ouvertures', $link->views->count()],
            ['Temps total', $total ? \Carbon\CarbonInterval::seconds($total)->cascade()->forHumans(['short' => true]) : '—'],
            ['Première ouverture', $link->first_opened_at?->translatedFormat('j M H:i') ?? 'jamais'],
            ['CV téléchargé', $link->cv_downloaded_at?->translatedFormat('j M H:i') ?? 'non'],
        ] as [$label, $value])
            <div class="card p-4 text-center">
                <p class="font-display text-2xl font-bold text-slate-900">{{ $value }}</p>
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</p>
            </div>
        @endforeach
    </div>

    <x-admin.section title="Visites">
        @forelse ($link->views as $view)
            <div class="flex flex-wrap justify-between gap-2 border-b border-slate-100 py-2 text-sm last:border-0">
                <span>{{ $view->viewed_at->translatedFormat('l j F Y à H:i') }}</span>
                <span class="text-slate-500">
                    {{ \App\Services\GeoIp::label($view->country) }}
                    · {{ collect([\App\Support\UserAgent::DEVICES[$view->device] ?? null, $view->browser])->filter()->join(' · ') }}
                    · {{ $view->duration ? \Carbon\CarbonInterval::seconds($view->duration)->cascade()->forHumans(['short' => true]) : '< 15 s' }}
                </span>
            </div>
        @empty
            <p class="text-sm text-slate-500">Pas encore ouvert.</p>
        @endforelse
    </x-admin.section>

    @can('panel-action', 'internship.delete')
        <form method="POST" action="{{ route('admin.recruiter-links.destroy', $link) }}" onsubmit="return confirm('Supprimer ce lien ? Il cessera de fonctionner.')">
            @csrf @method('DELETE')
            <button class="btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /> Supprimer le lien</button>
        </form>
    @endcan
</x-app-layout>
