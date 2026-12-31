<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // Thèmes de l'app Android : valeur en base => libellé affiché
    public const THEMES = ['saiyan' => 'Doko Saiyan', 'elenath' => 'Elenath'];

    // Valeurs par défaut aussi avant la première lecture en base (comme les colonnes)
    protected $attributes = ['weekly_goal' => 3, 'theme' => 'saiyan'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'disabled_at' => 'datetime',
            'weekly_goal' => 'integer',
        ];
    }

    // Vrai si le compte peut gérer le catalogue commun et voir les comptes
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Vrai si l'admin a désactivé le compte (connexion refusée, données gardées)
    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    // Programmes d'entraînement du compte
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    // Programme suivi en ce moment (current_program_id n'est pas fillable : modifié par ProgramTemplateService)
    public function currentProgram(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'current_program_id');
    }

    // Programme utilisé par l'app : celui choisi, sinon le premier programme personnel (pas un modèle, pas archivé)
    public function activeProgram(): ?Program
    {
        return $this->currentProgram ?? $this->programs()->where('is_template', false)->inUse()->orderBy('id')->first();
    }

    // Max de chaque exercice avec charge
    public function maxes(): HasMany
    {
        return $this->hasMany(UserMax::class);
    }

    // Niveau actuel sur chaque skill
    public function skillLevels(): HasMany
    {
        return $this->hasMany(UserSkillLevel::class);
    }

    // Historique du coach tapis
    public function cardioLogs(): HasMany
    {
        return $this->hasMany(CardioLog::class);
    }

    // Historique des séances réalisées
    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    // Poids et mensurations (suivi du corps)
    public function bodyMeasurements(): HasMany
    {
        return $this->hasMany(BodyMeasurement::class);
    }

    // Profil nutrition (âge, sexe, taille, activité, objectif) : absent tant qu'il n'est pas rempli
    public function nutritionProfile(): HasOne
    {
        return $this->hasOne(NutritionProfile::class);
    }

    // Journal des repas
    public function mealEntries(): HasMany
    {
        return $this->hasMany(MealEntry::class);
    }

    // Aliments perso créés par le compte
    public function foods(): HasMany
    {
        return $this->hasMany(Food::class);
    }

    // Recettes : aliments perso composés d'autres aliments
    public function recipes(): HasMany
    {
        return $this->foods()->has('ingredients');
    }

    // Semaines types (menus sans date)
    public function mealPlans(): HasMany
    {
        return $this->hasMany(MealPlan::class);
    }

    // Aliments favoris (table pivot food_favorites)
    public function favoriteFoods(): BelongsToMany
    {
        return $this->belongsToMany(Food::class, 'food_favorites')->withTimestamps();
    }

    // Comme dans la maquette : la séance qui suit, dans l'ordre du programme actif,
    // la dernière séance réalisée de ce programme (Tirage -> Poussée -> Jambes -> Tirage...)
    public function nextWorkout(): ?Workout
    {
        $workouts = $this->activeProgram()?->workouts;

        if (! $workouts || $workouts->isEmpty()) {
            return null;
        }

        $lastLog = $this->workoutLogs()->whereIn('workout_id', $workouts->pluck('id'))
            ->latest('performed_on')->latest('id')->first();
        if (! $lastLog) {
            return $workouts->first();
        }

        $index = $workouts->search(fn ($workout) => $workout->id === $lastLog->workout_id);

        return $workouts->get(($index + 1) % $workouts->count());
    }
}
