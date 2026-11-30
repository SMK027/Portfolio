<x-mail::message>
# Résumé de la semaine

Du {{ $digest['from']->translatedFormat('l j F') }} au {{ $digest['to']->translatedFormat('l j F Y') }}.

<x-mail::table>
| Indicateur | Valeur |
|:-----------|-------:|
| Pages vues | {{ $digest['views'] }}@if ($digest['viewsTrend'] !== null) ({{ sprintf('%+d', $digest['viewsTrend']) }} %)@endif |
| Visiteurs | {{ $digest['visitors'] }} |
| Messages de contact | {{ $digest['contacts'] }} |
| Demandes de rendez-vous | {{ $digest['appointments'] }} |
| CV téléchargés (codes) | {{ $digest['cvDownloads'] }} |
| Recommandations reçues | {{ $digest['recommendations'] }} |
| Succès débloqués | {{ $digest['achievements'] }} |
| Adresses IP bannies | {{ $digest['ipBans'] }} |
| Incidents de disponibilité | {{ $digest['incidents'] }} |
</x-mail::table>

@if ($digest['topPages'])
## Pages les plus vues

@foreach ($digest['topPages'] as $page)
- {{ $page['title'] }} — **{{ $page['views'] }}**
@endforeach
@endif

@if ($digest['referrers'])
## Principales sources

@foreach ($digest['referrers'] as $referrer)
- {{ $referrer['host'] }} — **{{ $referrer['views'] }}**
@endforeach
@endif

@if ($digest['uptimes'])
## Disponibilité

@foreach ($digest['uptimes'] as $label => $uptime)
- {{ $label }} : **{{ number_format($uptime, 2, ',', ' ') }} %**
@endforeach
@endif

<x-mail::button :url="route('admin.statistics')">
Voir les statistiques
</x-mail::button>
</x-mail::message>
