<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Lien recruteur : page de synthèse personnalisée et suivie (voir RecruiterController). */
#[Fillable(['label', 'internship_contact_id', 'message', 'project_ids', 'includes_cv', 'is_active', 'expires_at'])]
class RecruiterLink extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'project_ids'      => 'array',
            'includes_cv'      => 'boolean',
            'is_active'        => 'boolean',
            'expires_at'       => 'datetime',
            'first_opened_at'  => 'datetime',
            'last_opened_at'   => 'datetime',
            'cv_downloaded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (RecruiterLink $link) => $link->token ??= Str::random(40));
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(InternshipContact::class, 'internship_contact_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(RecruiterLinkView::class)->orderByDesc('viewed_at');
    }

    public function isUsable(): bool
    {
        return $this->is_active && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function url(): string
    {
        return route('recruiter.show', $this->token);
    }

    /** Projets choisis (dans l'ordre choisi), sinon les trois derniers projets publics. */
    public function projects(): Collection
    {
        $ids = array_map('intval', $this->project_ids ?? []);
        $query = Project::with('thumbnail', 'themes')->whereIn('status', [Project::PUBLIC, Project::UNLISTED]);

        return $ids
            ? $query->whereKey($ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids, true))->values()
            : $query->where('status', Project::PUBLIC)->latestFirst()->limit(3)->get();
    }

    public function totalDuration(): int
    {
        return (int) $this->views()->sum('duration');
    }
}
