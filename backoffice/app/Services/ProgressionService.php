<?php

namespace App\Services;

use App\Models\SkillLevel;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use App\Models\WorkoutLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/*
 * Règles de progression, reprises de la maquette (assets/js/progression.js) :
 * - Charge : objectif atteint -> charge + incrément (kg, ou % arrondi au 0,5 kg)
 * - Poids du corps : objectif atteint -> niveau suivant du skill débloqué
 * - Objectif manqué : rien ne change
 * - % de séance : répétitions faites / prévues, chaque série plafonnée à 100 %
 */
class ProgressionService
{
    /**
     * Objectif du jour pour une ligne de séance :
     * - charge : séries, répétitions et charge viennent du programme
     * - poids du corps : ils viennent du niveau actuel du compte sur le skill (1 par défaut)
     *
     * @return array{sets: int, value: int, load_kg: float|null, level: SkillLevel|null}
     */
    public function target(User $user, WorkoutExercise $line): array
    {
        $exercise = $line->exercise;

        if ($exercise->type === 'poids_du_corps') {
            $current = $user->skillLevels()->where('skill_id', $exercise->skill_id)->value('current_level') ?? 1;
            $level = $exercise->skill->levels()->where('level', $current)->firstOrFail();

            return ['sets' => $level->target_sets, 'value' => $level->target_value, 'load_kg' => null, 'level' => $level];
        }

        return ['sets' => $line->sets, 'value' => $line->reps, 'load_kg' => (float) $line->load_kg, 'level' => null];
    }

    // Nouvelle charge après un objectif atteint : 80 + 2 kg = 82 ; 45 + 2,5 % = 46,125 -> 46
    public function nextLoad(float $loadKg, string $incrementType, float $incrementValue): float
    {
        if ($incrementType === 'kg') {
            return $loadKg + $incrementValue;
        }

        return round($loadKg * (1 + $incrementValue / 100) * 2) / 2;   // arrondi au 0,5 kg
    }

    /**
     * Objectif atteint : toutes les séries prévues faites, chacune avec au moins
     * les répétitions (ou secondes) visées et au moins la charge prévue.
     *
     * @param  Collection<int, array{reps_done: int, load_kg: float|null}>  $sets  séries de l'exercice, dans l'ordre
     */
    public function isTargetReached(array $target, Collection $sets): bool
    {
        if ($sets->count() < $target['sets']) {
            return false;
        }

        return $sets->take($target['sets'])->every(fn ($set) => $set['reps_done'] >= $target['value']
            && ($target['load_kg'] === null || $set['load_kg'] >= $target['load_kg']));
    }

    /**
     * Enregistre une séance terminée et applique la progression.
     *
     * @param  array<int, array{exercise_id: int, set_number: int, reps_done: int, load_kg: float|null}>  $sets
     * @param  string|null  $performedOn  date de la séance (Y-m-d), aujourd'hui si null
     * @param  string|null  $clientId  identifiant créé par le téléphone (anti-doublon)
     * @return array{log: WorkoutLog, results: array<int, array{exercise: string, reached: bool, text: string}>}
     */
    public function finishWorkout(User $user, Workout $workout, array $sets, int $durationSeconds, ?string $performedOn = null, ?string $clientId = null): array
    {
        $lines = $workout->lines()->with('exercise.skill')->get();
        $setsByExercise = collect($sets)->sortBy('set_number')->groupBy('exercise_id');

        // Les objectifs sont lus AVANT de modifier les charges et les niveaux
        $targets = $lines->map(fn ($line) => $this->target($user, $line));

        return DB::transaction(function () use ($user, $workout, $sets, $durationSeconds, $performedOn, $clientId, $lines, $setsByExercise, $targets) {
            $log = $user->workoutLogs()->create([
                'workout_id' => $workout->id,
                'client_id' => $clientId,
                'performed_on' => $performedOn ?? now()->toDateString(),
                'duration_seconds' => $durationSeconds,
                'completion' => $this->completion($targets, $lines, $setsByExercise),
            ]);
            $log->sets()->createMany($sets);

            $results = $lines->map(fn ($line, $i) => $this->progress(
                $user, $line, $targets[$i], $setsByExercise->get($line->exercise_id, collect())
            ))->all();

            return ['log' => $log, 'results' => $results];
        });
    }

    // Réussite de la séance en % (un exercice non fait compte pour 0)
    private function completion(Collection $targets, Collection $lines, Collection $setsByExercise): int
    {
        $done = 0;
        $planned = 0;

        foreach ($lines as $i => $line) {
            $sets = $setsByExercise->get($line->exercise_id, collect())->values();
            for ($n = 0; $n < $targets[$i]['sets']; $n++) {
                $reps = $sets->get($n)['reps_done'] ?? 0;
                $done += min($reps / $targets[$i]['value'], 1);   // série plafonnée à 100 %
                $planned++;
            }
        }

        return $planned === 0 ? 0 : (int) round($done / $planned * 100);
    }

    // Applique la progression d'un exercice et renvoie le bilan affiché à l'utilisateur
    private function progress(User $user, WorkoutExercise $line, array $target, Collection $sets): array
    {
        $name = $line->exercise->name;

        if (! $this->isTargetReached($target, $sets->values())) {
            $kept = $target['level'] ? 'niveau identique' : 'charge identique';

            return ['exercise' => $name, 'reached' => false, 'text' => "Objectif non atteint : {$kept}"];
        }

        // Poids du corps : niveau suivant, s'il existe
        if ($target['level']) {
            $next = $target['level']->skill->levels()->where('level', $target['level']->level + 1)->first();
            if (! $next) {
                return ['exercise' => $name, 'reached' => true, 'text' => 'Dernier niveau atteint, bravo !'];
            }
            $user->skillLevels()->updateOrCreate(['skill_id' => $next->skill_id], ['current_level' => $next->level]);

            return ['exercise' => $name, 'reached' => true, 'text' => "Niveau {$next->level} débloqué : {$next->name}"];
        }

        // Charge : nouvelle charge pour la prochaine séance
        $newLoad = $this->nextLoad($target['load_kg'], $line->increment_type, (float) $line->increment_value);
        $line->update(['load_kg' => $newLoad]);

        return [
            'exercise' => $name,
            'reached' => true,
            'text' => self::kg($target['load_kg']).' kg → '.self::kg($newLoad).' kg à la prochaine séance',
        ];
    }

    // 82.0 -> "82" ; 102.5 -> "102,5"
    private static function kg(float $value): string
    {
        return str_replace('.', ',', (string) $value);
    }
}
