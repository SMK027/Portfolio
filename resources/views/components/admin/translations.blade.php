@props(['model', 'prefix' => 'translations', 'title' => 'Version anglaise'])
{{-- Traduction anglaise des champs du modèle (HasTranslations). Champ vide : le texte français est affiché. --}}
@module('anglais')
@php
    $fields = $model::translatableFields();
    $labels = [
        'title' => 'Titre', 'name' => 'Nom', 'description' => 'Description', 'intro' => 'Introduction', 'excerpt' => 'Résumé',
        'content' => 'Contenu', 'headline' => 'Titre / accroche', 'about' => 'À propos', 'location' => 'Localisation',
        'series' => 'Série', 'contract_type' => 'Type de contrat', 'mention' => 'Mention',
    ];
    $completeness = $model->exists ? $model->translationCompleteness() : 0;
@endphp
<details {{ $attributes->merge(['class' => 'card p-4 sm:p-6']) }} @if ($errors->has($prefix.'.*')) open @endif>
    <summary class="flex cursor-pointer items-center justify-between gap-3">
        <span class="font-display text-lg font-semibold text-slate-900">🇬🇧 {{ $title }}</span>
        <span @class(['badge', 'badge-green' => $completeness === 100, 'badge-amber' => $completeness > 0 && $completeness < 100, 'badge-slate' => $completeness === 0])>{{ $completeness }} % traduit</span>
    </summary>
    <p class="mt-3 text-sm text-slate-500">Affichée sur la version anglaise du site (/en/…). Un champ laissé vide affiche le texte français.</p>
    <div class="mt-4 space-y-4">
        @foreach ($fields as $field => $type)
            @php
                $name = "{$prefix}[en][{$field}]";
                $value = $type === 'rich' ? ($model->translation($field.'_markdown') ?? '') : $model->translation($field);
                $label = ($labels[$field] ?? ucfirst($field)).' (anglais)';
            @endphp
            @if ($type === 'text')
                <x-form.input :name="$name" :label="$label" :value="$value" maxlength="255" lang="en" />
            @else
                <x-form.textarea :name="$name" :label="$label" :value="$value" :rows="$type === 'rich' ? 10 : 3" lang="en"
                                 :help="$type === 'rich' ? 'Markdown : # titre, **gras**, - liste, [lien](https://…), ```code```.' : null" />
            @endif
        @endforeach
    </div>
</details>
@endmodule
