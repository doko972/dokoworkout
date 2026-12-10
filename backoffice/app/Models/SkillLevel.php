<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Niveau d'un skill et son objectif (séries x répétitions ou secondes)
#[Fillable(['level', 'name', 'target_sets', 'target_value'])]
class SkillLevel extends Model
{
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }
}
