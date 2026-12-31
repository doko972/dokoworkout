<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Programme d'entraînement d'un utilisateur, ou programme modèle (is_template) créé par un admin
// archived_at et template_id ne sont pas fillables : modifiés par ProgramController@archive et ProgramTemplateService
#[Fillable(['name', 'is_template', 'image_path', 'cycle_week'])]
class Program extends Model
{
    // Cycle de 6 semaines, qui recommence ensuite. light : semaine allégée, 3 séries sur 4.
    public const CYCLE = [
        1 => ['name' => 'Réactivation', 'note' => 'Moins de séries, reprise en douceur.', 'light' => true],
        2 => ['name' => 'Adaptation', 'note' => 'Retour au volume complet.', 'light' => false],
        3 => ['name' => 'Construction', 'note' => 'Charges consolidées.', 'light' => false],
        4 => ['name' => 'Force', 'note' => 'Consolider, garder 2–3 RIR.', 'light' => false],
        5 => ['name' => 'Consolidation', 'note' => 'Maintenir la qualité, ajuster selon la récupération.', 'light' => false],
        6 => ['name' => 'Récupération', 'note' => 'Moins de séries, effort confortable.', 'light' => true],
    ];

    protected function casts(): array
    {
        return ['is_template' => 'boolean', 'archived_at' => 'datetime', 'cycle_started_on' => 'date'];
    }

    // $program->cycle_week : semaine en cours (1 à 6), ou null sans cycle.
    // Écrire une semaine règle le lundi de départ ; écrire null arrête le cycle.
    protected function cycleWeek(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->cycleWeekOn(now()),
            set: fn (int|string|null $week) => [
                'cycle_started_on' => $week ? now()->startOfWeek()->subWeeks((int) $week - 1)->toDateString() : null,
            ],
        );
    }

    // Semaine du cycle à une date donnée (séance faite hors ligne, envoyée plus tard)
    public function cycleWeekOn(CarbonInterface $date): ?int
    {
        if ($this->cycle_started_on === null) {
            return null;
        }

        $weeks = (int) floor($this->cycle_started_on->diffInDays($date) / 7);

        return max($weeks, 0) % count(self::CYCLE) + 1;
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
