<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Commande personnalisée du mode terminal : texte affiché, lien ouvert ou alias d'une autre commande. */
#[Fillable(['name', 'aliases', 'description', 'type', 'content', 'target', 'is_hidden', 'is_active', 'position'])]
class TerminalCommand extends Model
{
    use Auditable;

    public const TYPES = [
        'text'  => 'Afficher un texte',
        'link'  => 'Ouvrir un lien',
        'alias' => 'Exécuter une autre commande',
    ];

    /** Nom de commande ou d'alias : minuscules, chiffres, - et _. */
    public const NAME_PATTERN = '/^[a-z0-9][a-z0-9_-]{0,31}$/';

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('name');
    }

    /** @return list<string> */
    public function aliasList(): array
    {
        return array_values(array_filter(preg_split('/[\s,]+/', strtolower((string) $this->aliases))));
    }

    /** Données transmises au terminal. */
    public function toTerminal(): array
    {
        return [
            'name'        => $this->name,
            'aliases'     => $this->aliasList(),
            'description' => $this->is_hidden ? null : $this->description,
            'hidden'      => $this->is_hidden,
            'type'        => $this->type,
            'content'     => $this->type === 'text' ? (string) $this->content : null,
            'target'      => $this->type === 'text' ? null : $this->target,
        ];
    }
}
