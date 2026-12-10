<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Séance réalisée (historique)
#[Fillable(['workout_id', 'performed_on', 'duration_seconds', 'completion'])]
class WorkoutLog extends Model
{
    protected function casts(): array
    {
        return [
            'performed_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    // Séries réalisées, dans l'ordre
    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutLogSet::class)->orderBy('set_number');
    }
}
