<x-app-layout>
    <x-slot name="title">Liens recruteur</x-slot>
    <x-slot name="header">Liens recruteur</x-slot>
    <x-slot name="actions">
        @can('panel-action', 'internship.create')
            <a href="{{ route('admin.recruiter-links.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Nouveau lien</a>
        @endcan
    </x-slot>

    <p class="text-sm text-slate-500">
        Un lien secret par candidature : il ouvre une page de synthèse (compétences, projets phares, CV, prise de rendez-vous) et vous indique
        si l'entreprise l'a consulté, combien de temps et si elle a téléchargé le CV.
    </p>

    @if ($links->isEmpty())
        <x-empty-state icon="link" message="Aucun lien recruteur pour l'instant." />
    @else
        <div class="card overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th>Destinataire</th><th>Ouvertures</th><th class="hidden md:table-cell">Temps total</th><th class="hidden md:table-cell">CV</th><th class="hidden md:table-cell">Dernière visite</th><th></th></tr></thead>
                <tbody>
                    @foreach ($links as $link)
                        <tr @class(['opacity-60' => ! $link->isUsable()])>
                            <td>
                                <a href="{{ route('admin.recruiter-links.show', $link) }}" class="font-medium text-slate-900 hover:text-primary-600">{{ $link->label }}</a>
                                @unless ($link->isUsable())<span class="badge-slate ml-1">inactif</span>@endunless
                            </td>
                            <td>{{ $link->views_count }}</td>
                            <td class="hidden md:table-cell">{{ $link->views_sum_duration ? \Carbon\CarbonInterval::seconds((int) $link->views_sum_duration)->cascade()->forHumans(['short' => true]) : '—' }}</td>
                            <td class="hidden md:table-cell">{{ $link->cv_downloaded_at ? '✔' : '—' }}</td>
                            <td class="hidden md:table-cell">{{ $link->last_opened_at?->diffForHumans() ?? 'jamais' }}</td>
                            <td class="text-right"><a href="{{ route('admin.recruiter-links.show', $link) }}" class="btn-secondary btn-sm">Suivi</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>
