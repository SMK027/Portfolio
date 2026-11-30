<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Services\Markdown\MarkdownToEditorJs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Enregistre la version anglaise saisie dans la section « Version anglaise »
 * des formulaires (composant x-admin.translations, champs translations[en][…]).
 */
trait HandlesTranslations
{
    protected function syncTranslations(Request $request, Model $model, string $prefix = 'translations'): void
    {
        if (! $request->has($prefix)) {
            return;
        }

        $fields = $model::translatableFields();
        $rules = [];
        foreach ($fields as $field => $type) {
            $rules["{$prefix}.en.{$field}"] = ['nullable', 'string', $type === 'text' ? 'max:255' : 'max:200000'];
        }
        $request->validate($rules);

        $translations = $model->translations ?? [];
        foreach ($fields as $field => $type) {
            $value = trim((string) $request->input("{$prefix}.en.{$field}", ''));
            if ($type === 'rich') {
                $translations['en'][$field.'_markdown'] = $value === '' ? null : $value;
                $value = $value === '' ? null : app(MarkdownToEditorJs::class)->convert($value);
            }
            $translations['en'][$field] = $value === '' ? null : $value;
        }
        $translations['en'] = array_filter($translations['en'] ?? [], fn ($v) => $v !== null);

        $model->forceFill(['translations' => array_filter($translations)])->save();
    }
}
