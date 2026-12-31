<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Skill;
use App\Models\User;
use App\Models\Workout;
use App\Services\ProgressionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Règles de progression : mêmes cas que dans la maquette (progression.js)
class ProgressionServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProgressionService $service;

    private User $user;

    private Workout $workout;

    private Exercise $bench;

    private Exercise $dips;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ProgressionService;
        $this->user = User::factory()->create();

        // Dips : niveau 1 = 3 × 10, niveau 2 = 3 × 6 ; le compte est au niveau 1
        $skill = Skill::create(['name' => 'Dips', 'measure' => 'reps']);
        $skill->levels()->createMany([
            ['level' => 1, 'name' => 'Dips sur banc', 'target_sets' => 3, 'target_value' => 10],
            ['level' => 2, 'name' => 'Dips négatifs', 'target_sets' => 3, 'target_value' => 6],
        ]);
        $this->user->skillLevels()->create(['skill_id' => $skill->id, 'current_level' => 1]);

        $this->bench = Exercise::create(['name' => 'Développé couché', 'muscle_group' => 'poussee', 'type' => 'charge']);
        $this->dips = Exercise::create(['name' => 'Dips', 'muscle_group' => 'poussee', 'type' => 'poids_du_corps', 'skill_id' => $skill->id]);

        // Séance : développé couché 2 × 8 à 80 kg (+2 kg), puis dips
        $this->workout = $this->user->programs()->create(['name' => 'PPL'])->workouts()->create(['name' => 'Poussée', 'position' => 1]);
        $this->workout->lines()->createMany([
            ['exercise_id' => $this->bench->id, 'position' => 1, 'sets' => 2, 'reps' => 8, 'load_kg' => 80,
                'rest_seconds' => 150, 'increment_type' => 'kg', 'increment_value' => 2],
            ['exercise_id' => $this->dips->id, 'position' => 2, 'rest_seconds' => 120],
        ]);
    }

    // Séries au format de l'historique
    private function sets(int $exerciseId, array $reps, ?float $load = null): array
    {
        return collect($reps)->map(fn ($r, $i) => [
            'exercise_id' => $exerciseId, 'set_number' => $i + 1, 'reps_done' => $r, 'load_kg' => $load,
        ])->all();
    }

    public function test_next_load_in_kg_and_in_percent_rounded_to_half_kg(): void
    {
        $this->assertSame(82.0, $this->service->nextLoad(80, 'kg', 2));
        $this->assertSame(46.0, $this->service->nextLoad(45, 'percent', 2.5));    // 46,125
        $this->assertSame(102.5, $this->service->nextLoad(100, 'percent', 2.5));  // 102,5
        $this->assertSame(63.0, $this->service->nextLoad(60, 'percent', 5));
    }

    public function test_reached_targets_raise_the_load_and_unlock_the_next_level(): void
    {
        $result = $this->service->finishWorkout($this->user, $this->workout, [
            ...$this->sets($this->bench->id, [8, 8], 80),
            ...$this->sets($this->dips->id, [10, 10, 12]),
        ], 3600);

        $this->assertSame(100, $result['log']->completion);
        $this->assertSame('80 kg → 82 kg à la prochaine séance', $result['results'][0]['text']);
        $this->assertSame('Niveau 2 débloqué : Dips négatifs', $result['results'][1]['text']);

        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $this->bench->id, 'load_kg' => 82]);
        $this->assertDatabaseHas('user_skill_levels', ['user_id' => $this->user->id, 'current_level' => 2]);
        $this->assertDatabaseCount('workout_log_sets', 5);
    }

    public function test_a_missed_target_changes_nothing(): void
    {
        $result = $this->service->finishWorkout($this->user, $this->workout, [
            ...$this->sets($this->bench->id, [8, 6], 80),      // 2e série ratée
            ...$this->sets($this->dips->id, [10, 10, 12]),
        ], 3000);

        $this->assertFalse($result['results'][0]['reached']);
        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $this->bench->id, 'load_kg' => 80]);
    }

    public function test_a_lighter_load_does_not_reach_the_target(): void
    {
        $result = $this->service->finishWorkout($this->user, $this->workout, $this->sets($this->bench->id, [8, 8], 75), 1800);

        $this->assertFalse($result['results'][0]['reached']);
    }

    public function test_completion_caps_each_set_and_counts_missing_exercises_as_zero(): void
    {
        // Développé : 8/8 + 12/8 (plafonné) = 2 séries à 100 % ; dips : 0 sur 3 séries
        $result = $this->service->finishWorkout($this->user, $this->workout, $this->sets($this->bench->id, [8, 12], 80), 1800);

        $this->assertSame(40, $result['log']->completion);   // 2 / 5 séries prévues
    }

    public function test_the_last_level_stays_the_last(): void
    {
        $this->user->skillLevels()->update(['current_level' => 2]);

        $result = $this->service->finishWorkout($this->user, $this->workout, $this->sets($this->dips->id, [6, 6, 6]), 900);

        $this->assertSame('Dernier niveau atteint, bravo !', $result['results'][1]['text']);
    }

    public function test_an_exercise_without_load_never_changes(): void
    {
        $plank = Exercise::create(['name' => 'Gainage latéral', 'muscle_group' => 'abdos', 'type' => 'libre', 'measure' => 'seconds']);
        $line = $this->workout->lines()->create(['exercise_id' => $plank->id, 'position' => 3, 'sets' => 2, 'reps' => 20, 'rest_seconds' => 45]);

        $reached = $this->service->finishWorkout($this->user, $this->workout, $this->sets($plank->id, [20, 25]), 600);
        $this->assertSame('Objectif atteint', $reached['results'][2]['text']);

        $missed = $this->service->finishWorkout($this->user, $this->workout, $this->sets($plank->id, [20, 10]), 600);
        $this->assertSame('Objectif non atteint', $missed['results'][2]['text']);
        $this->assertSame(20, $line->fresh()->reps);
        $this->assertNull($line->fresh()->load_kg);
    }
}
