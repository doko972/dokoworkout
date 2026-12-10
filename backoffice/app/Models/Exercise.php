<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Exercice du catalogue commun
#[Fillable(['name', 'muscle_group', 'type', 'skill_id'])]
class Exercise extends Model
{
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
