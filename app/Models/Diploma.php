<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasDatePrecision;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'institution', 'level', 'mention', 'obtained_at', 'description', 'position'])]
class Diploma extends Model
{
    use Auditable, HasDatePrecision, \App\Models\Concerns\HasTranslations;

    /** Champs traduits en anglais (voir HasTranslations). */
    protected const TRANSLATABLE = ['title' => 'text', 'mention' => 'text', 'description' => 'textarea'];


    protected function casts(): array
    {
        return [
            'obtained_at' => 'date',
        ];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderByDesc('obtained_at');
    }
}
