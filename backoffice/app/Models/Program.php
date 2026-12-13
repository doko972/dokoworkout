<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Programme d'entraînement d'un utilisateur, ou programme modèle (is_template) créé par un admin
// archived_at et template_id ne sont pas fillables : modifiés par ProgramController@archive et ProgramTemplateService
#[Fillable(['name', 'is_template', 'image_path'])]
class Program extends Model
{
    protected function casts(): array
    {
        return ['is_template' => 'boolean', 'archived_at' => 'datetime'];
    }

    // Program::templates() : uniquement les programmes modèles
    public function scopeTemplates(Builder $query): void
    {
        $query->where('is_template', true)->whereNull('archived_at');
    }

    // Program::inUse() : programmes non archivés
    public function scopeInUse(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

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
