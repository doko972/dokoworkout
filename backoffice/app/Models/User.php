<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
        ];
    }

    // Vrai si le compte peut gérer le catalogue commun et voir les comptes
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Programmes d'entraînement du compte
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    // Niveau actuel sur chaque skill
    public function skillLevels(): HasMany
    {
        return $this->hasMany(UserSkillLevel::class);
    }

    // Historique des séances réalisées
    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    // Comme dans la maquette : la séance qui suit, dans l'ordre du programme,
    // la dernière séance réalisée (Tirage -> Poussée -> Jambes -> Tirage...)
    public function nextWorkout(): ?Workout
    {
        $lastLog = $this->workoutLogs()->with('workout.program')->latest('performed_on')->latest('id')->first();
        $program = $lastLog?->workout->program ?? $this->programs()->first();

        if (! $program) {
            return null;
        }

        $workouts = $program->workouts;
        if (! $lastLog) {
            return $workouts->first();
        }

        $index = $workouts->search(fn ($workout) => $workout->id === $lastLog->workout_id);

        return $workouts->get(($index + 1) % $workouts->count());
    }
}
