<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['run_id', 'commit', 'url', 'performance', 'accessibility', 'best_practices', 'seo', 'axe_violations', 'axe_details', 'report_url', 'created_at'])]
class QualityAudit extends Model
{
    public const UPDATED_AT = null;

    public const SCORES = ['performance' => 'Performance', 'accessibility' => 'Accessibilité', 'best_practices' => 'Bonnes pratiques', 'seo' => 'SEO'];

    protected function casts(): array
    {
        return ['axe_details' => 'array'];
    }
}
