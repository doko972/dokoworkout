<?php

namespace Tests\Feature\Api;

use App\Models\Exercise;
use App\Models\Skill;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReadTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Workout $tirage;

    // Programme PPL ; la séance Tirage contient Soulevé de terre (charge) et Traction (poids du corps)
    protected function setUp(): void
    {
        parent::setUp();

        $skill = Skill::create(['name' => 'Traction', 'measure' => 'reps']);
        $skill->levels()->create(['level' => 1, 'name' => 'Traction négative', 'target_sets' => 3, 'target_value' => 5]);
        $skill->levels()->create(['level' => 2, 'name' => 'Traction complète', 'target_sets' => 3, 'target_value' => 8]);
        $deadlift = Exercise::create(['name' => 'Soulevé de terre', 'muscle_group' => 'tirage', 'type' => 'charge']);
        $pullUp = Exercise::create(['name' => 'Traction', 'muscle_group' => 'tirage', 'type' => 'poids_du_corps', 'skill_id' => $skill->id]);

        $this->user = User::factory()->create();
        $program = $this->user->programs()->create(['name' => 'PPL']);
        $this->tirage = $program->workouts()->create(['name' => 'Tirage', 'position' => 1]);
        $program->workouts()->create(['name' => 'Poussée', 'position' => 2]);
        $this->tirage->lines()->create(['exercise_id' => $deadlift->id, 'position' => 1, 'sets' => 4, 'reps' => 5, 'load_kg' => 120, 'rest_seconds' => 180, 'increment_type' => 'kg', 'increment_value' => 2.5]);
        $this->tirage->lines()->create(['exercise_id' => $pullUp->id, 'position' => 2, 'rest_seconds' => 90]);

        Sanctum::actingAs($this->user);   // simule un jeton valide pour ce compte
    }

    public function test_programs_lists_my_programs_and_their_workouts(): void
    {
        $this->getJson('/api/programs')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'PPL')
            ->assertJsonPath('data.0.workouts.1.name', 'Poussée');
    }

    public function test_a_workout_gives_the_target_of_each_exercise(): void
    {
        $this->user->skillLevels()->create(['skill_id' => Skill::first()->id, 'current_level' => 2]);

        $this->getJson("/api/workouts/{$this->tirage->id}")
            ->assertOk()
            ->assertJsonPath('data.lines.0.target.load_kg', 120)   // PHP écrit 120.0 sous la forme 120 en JSON
            ->assertJsonPath('data.lines.0.target.sets', 4)
            ->assertJsonPath('data.lines.1.target.value', 8)
            ->assertJsonPath('data.lines.1.target.level.name', 'Traction complète');
    }

    public function test_i_cannot_read_the_workout_of_someone_else(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/workouts/{$this->tirage->id}")->assertForbidden();
    }

    public function test_next_workout_follows_the_last_one_done(): void
    {
        $this->user->workoutLogs()->create(['workout_id' => $this->tirage->id, 'performed_on' => '2026-12-04', 'duration_seconds' => 3600, 'completion' => 100]);

        $this->getJson('/api/workouts/next')->assertOk()->assertJsonPath('data.name', 'Poussée');
    }

    public function test_history_lists_my_sessions_with_pagination(): void
    {
        $this->user->workoutLogs()->create(['workout_id' => $this->tirage->id, 'performed_on' => '2026-12-04', 'duration_seconds' => 3600, 'completion' => 95]);

        $this->getJson('/api/history')
            ->assertOk()
            ->assertJsonPath('data.0.workout.name', 'Tirage')
            ->assertJsonPath('data.0.completion', 95)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_skills_give_my_current_level(): void
    {
        $this->getJson('/api/skills')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Traction')
            ->assertJsonPath('data.0.current_level', 1)
            ->assertJsonCount(2, 'data.0.levels');
    }
}
