<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Max d'un utilisateur sur un exercice avec charge
#[Fillable(['exercise_id', 'one_rep_max_kg'])]
class UserMax extends Model
{
    protected function casts(): array
    {
        return ['one_rep_max_kg' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
