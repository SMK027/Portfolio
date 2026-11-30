<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['achievement_visitor_id', 'challenge', 'hints', 'points', 'solved_at'])]
class CtfProgress extends Model
{
    protected $table = 'ctf_progress';

    protected function casts(): array
    {
        return ['solved_at' => 'datetime'];
    }
}
