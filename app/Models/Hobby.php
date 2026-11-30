<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'description', 'image_path', 'position'])]
class Hobby extends Model
{
    use Auditable, \App\Models\Concerns\HasTranslations;

    /** Champs traduits en anglais (voir HasTranslations). */
    protected const TRANSLATABLE = ['name' => 'text', 'description' => 'textarea'];


    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('name');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }
}
