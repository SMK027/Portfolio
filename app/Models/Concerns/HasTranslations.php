<?php

namespace App\Models\Concerns;

/**
 * Champs traduisibles : la version anglaise est stockée dans la colonne JSON
 * « translations » ({"en": {"title": "…", "description": {…blocs Editor.js…}}}).
 * Quand la langue active est l'anglais, la lecture d'un champ traduisible
 * renvoie sa traduction si elle est renseignée, sinon le texte français.
 *
 * Le modèle déclare ses champs : protected const TRANSLATABLE = ['title' => 'text', 'description' => 'rich'];
 * (types : text, textarea, rich — Editor.js, saisi en Markdown).
 */
trait HasTranslations
{
    public const LOCALES = ['en'];

    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
    }

    /** @return array<string, string> champ => type */
    public static function translatableFields(): array
    {
        return static::TRANSLATABLE;
    }

    public function getAttributeValue($key)
    {
        if ($key !== 'translations' && isset(static::TRANSLATABLE[$key]) && ($locale = app()->getLocale()) !== 'fr') {
            $value = $this->translation($key, $locale);
            if (filled($value) && ! (is_array($value) && empty($value['blocks'] ?? $value))) {
                return $value;
            }

            // Sans traduction saisie : textes par défaut traduits par lang/en.json (titres des pages…).
            $original = parent::getAttributeValue($key);

            return is_string($original) && static::TRANSLATABLE[$key] !== 'rich' ? __($original) : $original;
        }

        return parent::getAttributeValue($key);
    }

    public function translation(string $field, string $locale = 'en'): mixed
    {
        return (parent::getAttributeValue('translations') ?? [])[$locale][$field] ?? null;
    }

    /** Proportion des champs français renseignés qui ont une traduction (0 à 100). */
    public function translationCompleteness(string $locale = 'en'): int
    {
        $filled = collect(static::TRANSLATABLE)->keys()->filter(fn ($f) => filled(parent::getAttributeValue($f)));
        if ($filled->isEmpty()) {
            return 100;
        }

        return (int) floor($filled->filter(fn ($f) => filled($this->translation($f, $locale)))->count() * 100 / $filled->count());
    }
}
