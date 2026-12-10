<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Programme d'entraînement d'un utilisateur
#[Fillable(['name'])]
class Program extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Séances dans l'ordre du cycle (Tirage, Poussée, Jambes)
    public function workouts(): HasMany
    {
        return $this->hasMany(Workout::class)->orderBy('position');
    }
}
