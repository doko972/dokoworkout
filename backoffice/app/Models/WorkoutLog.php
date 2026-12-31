<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Séance réalisée (historique)
#[Fillable(['workout_id', 'client_id', 'performed_on', 'duration_seconds', 'completion'])]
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

    // Ressenti et RIR notés, un par exercice au plus
    public function feedback(): HasMany
    {
        return $this->hasMany(WorkoutLogFeedback::class);
    }

    // "1 h 05" ou "57 min" ; 0 = séance importée, sans chrono
    public function durationLabel(): string
    {
        if ($this->duration_seconds === 0) {
            return 'non notée';
        }

        $minutes = intdiv($this->duration_seconds, 60);

        return $minutes < 60 ? "{$minutes} min" : sprintf('%d h %02d', intdiv($minutes, 60), $minutes % 60);
    }
}
