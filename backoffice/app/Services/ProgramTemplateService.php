<?php

namespace App\Services;

use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// Programmes modèles et max : choix d'un modèle, calcul des charges de départ
class ProgramTemplateService
{
    // Max estimé à partir d'une perf (formule d'Epley) : 80 kg × 6 reps -> 80 × (1 + 6/30) = 96 kg.
    // Une seule répétition = le max réel.
    public function estimateMax(float $loadKg, int $reps): float
    {
        if ($reps === 1) {
            return $loadKg;
        }

        return round($loadKg * (1 + $reps / 30), 2);
    }

    // Charge de départ : 96 kg à 75 % = 72 kg, arrondi au 0,5 kg
    public function startingLoad(float $maxKg, float $percent): float
    {
        return round($maxKg * $percent / 100 * 2) / 2;
    }

    // Copie le modèle pour l'utilisateur, en fait son programme actif et calcule ses charges.
    // S'il a déjà une copie de ce modèle (non archivée), on la reprend telle quelle, avec sa progression.
    public function choose(User $user, Program $template): Program
    {
        $existing = $user->programs()->where('template_id', $template->id)->inUse()->orderBy('id')->first();
        if ($existing) {
            $user->current_program_id = $existing->id;
            $user->save();

            return $existing;
        }

        return DB::transaction(function () use ($user, $template) {
            // Les images sont partagées avec le modèle (même fichier, voir ImageStorage)
            $copy = $user->programs()->create($template->only('name', 'image_path') + [
                'cycle_week' => $template->cycle_week === null ? null : 1,   // le cycle démarre avec la copie
            ]);
            $copy->forceFill(['template_id' => $template->id])->save();

            foreach ($template->workouts()->with('lines')->get() as $workout) {
                $newWorkout = $copy->workouts()->create($workout->only('name', 'position', 'met', 'cardio', 'image_path'));

                foreach ($workout->lines as $line) {
                    $newWorkout->lines()->create($line->only(
                        'exercise_id', 'position', 'paused', 'sets', 'reps', 'per_side', 'load_kg', 'percent_of_max',
                        'rest_seconds', 'superset_with_next', 'note', 'increment_type', 'increment_value',
                    ));
                }
            }

            $user->current_program_id = $copy->id;
            $user->save();

            $this->applyMaxes($user, $copy);

            return $copy;
        });
    }

    /**
     * Enregistre les perfs saisies (une par exercice) puis recalcule les charges du programme actif.
     *
     * @param  array<int, array{exercise_id: int, load_kg: float, reps: int}>  $performances
     */
    public function saveMaxes(User $user, array $performances): void
    {
        DB::transaction(function () use ($user, $performances) {
            foreach ($performances as $performance) {
                $user->maxes()->updateOrCreate(
                    ['exercise_id' => $performance['exercise_id']],
                    ['one_rep_max_kg' => $this->estimateMax((float) $performance['load_kg'], (int) $performance['reps'])],
                );
            }

            if ($program = $user->activeProgram()) {
                $this->applyMaxes($user, $program);
            }
        });
    }

    // Lignes avec un % du max et un max connu : charge = charge de départ.
    // Les autres gardent la charge prévue dans le modèle.
    private function applyMaxes(User $user, Program $program): void
    {
        $maxes = $user->maxes()->pluck('one_rep_max_kg', 'exercise_id');

        foreach ($program->workouts()->with('lines')->get() as $workout) {
            foreach ($workout->lines as $line) {
                if ($line->percent_of_max === null || $line->load_kg === null || ! isset($maxes[$line->exercise_id])) {
                    continue;
                }

                $line->update(['load_kg' => $this->startingLoad((float) $maxes[$line->exercise_id], (float) $line->percent_of_max)]);
            }
        }
    }
}
