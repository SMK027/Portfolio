<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['recruiter_link_id', 'viewed_at', 'duration', 'country', 'device', 'browser'])]
class RecruiterLinkView extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['viewed_at' => 'datetime'];
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(RecruiterLink::class, 'recruiter_link_id');
    }
}
