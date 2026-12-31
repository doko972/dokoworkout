<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Ligne d'une séance : exercice + objectif en cours (séries, reps, charge, repos, incrément)
#[Fillable(['exercise_id', 'position', 'paused', 'sets', 'reps', 'per_side', 'load_kg', 'percent_of_max', 'rest_seconds', 'superset_with_next', 'note', 'increment_type', 'increment_value'])]
class WorkoutExercise extends Model
{
    public const INCREMENT_TYPES = [
        'kg' => 'kg',
        'percent' => '%',
    ];

    protected function casts(): array
    {
        return [
            'paused' => 'boolean',
            'per_side' => 'boolean',
            'superset_with_next' => 'boolean',
            'load_kg' => 'decimal:2',
            'percent_of_max' => 'decimal:2',
            'increment_value' => 'decimal:2',
        ];
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    // --- Textes affichés dans le back-office --------------------------------

    // "4 × 5 à 120 kg" (+ "(75 % du max)"), "2 × 20 s / côté" sans charge,
    // ou rappel que l'objectif vient du skill (poids du corps)
    public function targetLabel(): string
    {
        if ($this->sets === null) {
            return 'Niveau du skill';
        }

        $label = "{$this->sets} × {$this->reps}"
            .($this->exercise->measuredIn() === 'seconds' ? ' s' : '')
            .($this->per_side ? ' / côté' : '');

        if ($this->load_kg === null) {
            return $label;
        }

        $label .= ' à '.self::number($this->load_kg).' kg';

        return $this->percent_of_max === null ? $label : $label.' ('.self::number($this->percent_of_max).' % du max)';
    }

    // "+2 kg" ou "+2,5 %" à la séance suivante quand l'objectif est atteint
    public function incrementLabel(): string
    {
        if ($this->increment_type === null) {
            return '—';
        }

        return '+'.self::number($this->increment_value).' '.self::INCREMENT_TYPES[$this->increment_type];
    }

    // "1 min 30" ou "45 s"
    public function restLabel(): string
    {
        $minutes = intdiv($this->rest_seconds, 60);
        $seconds = $this->rest_seconds % 60;

        if ($minutes === 0) {
            return "{$seconds} s";
        }

        return $seconds === 0 ? "{$minutes} min" : sprintf('%d min %02d', $minutes, $seconds);
    }

    // "120.00" -> "120", "2.50" -> "2,5"
    private static function number(string $value): string
    {
        return str_replace('.', ',', (string) (float) $value);
    }
}
