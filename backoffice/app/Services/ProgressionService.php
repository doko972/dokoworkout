<?php

namespace App\Services;

use App\Models\Program;
use App\Models\Skill;
use App\Models\SkillLevel;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use App\Models\WorkoutLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/*
 * Règles de progression, reprises de la maquette (assets/js/progression.js) :
 * - Charge : objectif atteint -> charge + incrément (kg, ou % arrondi au 0,5 kg)
 * - Poids du corps : objectif atteint -> niveau suivant du skill débloqué
 * - Sans charge : objectif fixe, rien ne change
 * - Objectif manqué : rien ne change
 * - % de séance : répétitions faites / prévues, chaque série plafonnée à 100 %
 */
class ProgressionService
{
    /**
     * Objectif du jour pour une ligne de séance :
     * - charge : séries, répétitions et charge viennent du programme
     * - sans charge : séries et répétitions (ou secondes) viennent du programme
     * - semaine allégée du cycle : 3 séries sur 4 pour ces deux types (un niveau de skill garde son objectif)
     * - poids du corps : ils viennent du niveau actuel du compte sur le skill (1 par défaut)
     *
     * @return array{sets: int, value: int, load_kg: float|null, level: SkillLevel|null}
     */
    public function target(User $user, WorkoutExercise $line, ?int $cycleWeek = null): array
    {
        $exercise = $line->exercise;

        if ($exercise->type === 'poids_du_corps') {
            $level = $this->currentLevel($user, $exercise->skill);

            return ['sets' => $level->target_sets, 'value' => $level->target_value, 'load_kg' => null, 'level' => $level];
        }

        $light = $cycleWeek !== null && Program::CYCLE[$cycleWeek]['light'];
        $sets = $light ? max(1, (int) round($line->sets * 0.75)) : $line->sets;

        return ['sets' => $sets, 'value' => $line->reps, 'load_kg' => $line->load_kg === null ? null : (float) $line->load_kg, 'level' => null];
    }

    // Niveau actuel du compte sur un skill (niveau 1 tant que rien n'est enregistré)
    public function currentLevel(User $user, Skill $skill): SkillLevel
    {
        $current = $user->skillLevels()->where('skill_id', $skill->id)->value('current_level') ?? 1;

        return $skill->levels()->where('level', $current)->firstOrFail();
    }

    /**
     * Test d'un skill hors séance : les répétitions (ou secondes) de chaque série,
     * jugées avec la même règle qu'en séance ; réussi -> niveau suivant débloqué.
     *
     * @param  array<int, int>  $values  une valeur par série, dans l'ordre
     * @return array{reached: bool, text: string}
     */
    public function testSkill(User $user, Skill $skill, array $values): array
    {
        $level = $this->currentLevel($user, $skill);
        $target = ['sets' => $level->target_sets, 'value' => $level->target_value, 'load_kg' => null];
        $sets = collect($values)->map(fn ($value) => ['reps_done' => $value, 'load_kg' => null]);

        if (! $this->isTargetReached($target, $sets)) {
            return ['reached' => false, 'text' => 'Objectif non atteint : niveau identique'];
        }

        return ['reached' => true, 'text' => $this->unlockNextLevel($user, $level)];
    }

    // Objectif d'un niveau atteint : enregistre le niveau suivant, s'il existe, et renvoie le message à afficher
    private function unlockNextLevel(User $user, SkillLevel $level): string
    {
        $next = $level->skill->levels()->where('level', $level->level + 1)->first();
        if (! $next) {
            return 'Dernier niveau atteint, bravo !';
        }
        $user->skillLevels()->updateOrCreate(['skill_id' => $next->skill_id], ['current_level' => $next->level]);

        return "Niveau {$next->level} débloqué : {$next->name}";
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
     * @param  array<int, array{exercise_id: int, feeling?: string|null, rir?: int|null}>  $feedback  suivi seulement, sans effet sur la progression
     * @return array{log: WorkoutLog, results: array<int, array{exercise: string, reached: bool, text: string}>}
     */
    public function finishWorkout(User $user, Workout $workout, array $sets, int $durationSeconds, ?string $performedOn = null, ?string $clientId = null, array $feedback = []): array
    {
        $lines = $workout->lines()->where('paused', false)->with('exercise.skill')->get();
        $setsByExercise = collect($sets)->sortBy('set_number')->groupBy('exercise_id');

        // Les objectifs sont lus AVANT de modifier les charges et les niveaux
        $cycleWeek = $workout->program->cycleWeekOn($performedOn ? Carbon::parse($performedOn) : now());
        $targets = $lines->map(fn ($line) => $this->target($user, $line, $cycleWeek));

        return DB::transaction(function () use ($user, $workout, $sets, $durationSeconds, $performedOn, $clientId, $feedback, $lines, $setsByExercise, $targets) {
            $log = $user->workoutLogs()->create([
                'workout_id' => $workout->id,
                'client_id' => $clientId,
                'performed_on' => $performedOn ?? now()->toDateString(),
                'duration_seconds' => $durationSeconds,
                'completion' => $this->completion($targets, $lines, $setsByExercise),
            ]);
            $log->sets()->createMany($sets);
            $log->feedback()->createMany($feedback);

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
            $kept = match ($line->exercise->type) {
                'charge' => ' : charge identique',
                'poids_du_corps' => ' : niveau identique',
                'libre' => '',
            };

            return ['exercise' => $name, 'reached' => false, 'text' => "Objectif non atteint{$kept}"];
        }

        // Poids du corps : niveau suivant, s'il existe
        if ($target['level']) {
            return ['exercise' => $name, 'reached' => true, 'text' => $this->unlockNextLevel($user, $target['level'])];
        }

        // Sans charge : rien à augmenter
        if ($target['load_kg'] === null) {
            return ['exercise' => $name, 'reached' => true, 'text' => 'Objectif atteint'];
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
