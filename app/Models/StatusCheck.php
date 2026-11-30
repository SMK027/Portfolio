<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['component', 'status', 'checked_at'])]
class StatusCheck extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }
}
