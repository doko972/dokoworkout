<?php

namespace App\Services;

use App\Models\User;
use App\Models\WorkoutLogSet;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

// Record et dernière performance d'un compte, calculés depuis son historique.
// Règle de la maquette : la meilleure série est celle avec la plus grosse charge
// (à égalité, le plus de répétitions) ; au poids du corps, celle avec le plus de répétitions.
class PerformanceService
{
    // Meilleure série sur un exercice, ou null s'il n'a jamais été fait
    public function record(User $user, int $exerciseId): ?array
    {
        $best = $this->best($this->setsOf($user)->where('exercise_id', $exerciseId)->get());

        return $best ? $this->format($best) : null;
    }

    // Séries faites (avec ressenti et RIR s'ils ont été notés) sur cet exercice lors de la dernière séance qui le contenait
    public function last(User $user, int $exerciseId): ?array
    {
        $log = $user->workoutLogs()
            ->whereHas('sets', fn ($query) => $query->where('exercise_id', $exerciseId))
            ->orderByDesc('performed_on')
            ->orderByDesc('id')
            ->first();

        if ($log === null) {
            return null;
        }

        return [
            'performed_on' => $log->performed_on->toDateString(),
            'sets' => $log->sets()->where('exercise_id', $exerciseId)->get()->map(fn ($set) => [
                'reps' => $set->reps_done,
                'load_kg' => $set->load_kg === null ? null : (float) $set->load_kg,
            ]),
            'feedback' => $log->feedback()->where('exercise_id', $exerciseId)->first()?->only('exercise_id', 'feeling', 'rir'),
        ];
    }

    // Records de tous les exercices déjà faits, triés par nom d'exercice (écran Profil)
    public function records(User $user): Collection
    {
        return $this->setsOf($user)->with('exercise.skill')->get()
            ->groupBy('exercise_id')
            ->map(fn ($sets) => ['exercise' => $sets->first()->exercise] + $this->format($this->best($sets)))
            // Str::ascii : « Développé » trié comme « Developpe » (sinon le « é » passe après le « i »)
            ->sortBy(fn ($record) => Str::lower(Str::ascii($record['exercise']->name)))
            ->values();
    }

    // Courbe de progression d'un exercice : la meilleure série de chaque séance, de la plus ancienne
    // à la plus récente (une séance = un point). Même règle de « meilleure série » que le record.
    public function progress(User $user, int $exerciseId): Collection
    {
        return $this->setsOf($user)->where('exercise_id', $exerciseId)->get()
            ->groupBy('workout_log_id')
            ->map(fn ($sets) => $this->format($this->best($sets)) + ['log_id' => $sets->first()->workout_log_id])
            ->sortBy(fn ($point) => [$point['performed_on'], $point['log_id']])
            ->map(fn ($point) => collect($point)->except('log_id')->all())
            ->values();
    }

    // Séries du compte (avec la date de leur séance)
    private function setsOf(User $user)
    {
        return WorkoutLogSet::with('workoutLog')
            ->whereHas('workoutLog', fn ($query) => $query->where('user_id', $user->id));
    }

    private function best(Collection $sets): ?WorkoutLogSet
    {
        return $sets->sortByDesc(fn ($set) => [$set->load_kg === null ? -1 : (float) $set->load_kg, $set->reps_done])->first();
    }

    private function format(WorkoutLogSet $set): array
    {
        return [
            'load_kg' => $set->load_kg === null ? null : (float) $set->load_kg,
            'reps' => $set->reps_done,
            'performed_on' => $set->workoutLog->performed_on->toDateString(),
        ];
    }
}
