<?php

namespace Tests\Feature\Api;

use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinishWorkoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Workout $tirage;

    private Exercise $deadlift;

    // Séance Tirage : Soulevé de terre 4 × 5 à 120 kg, +2,5 kg si l'objectif est atteint
    protected function setUp(): void
    {
        parent::setUp();

        $this->deadlift = Exercise::create(['name' => 'Soulevé de terre', 'muscle_group' => 'tirage', 'type' => 'charge']);
        $this->user = User::factory()->create();
        $this->tirage = $this->user->programs()->create(['name' => 'PPL'])
            ->workouts()->create(['name' => 'Tirage', 'position' => 1]);
        $this->tirage->lines()->create(['exercise_id' => $this->deadlift->id, 'position' => 1, 'sets' => 4, 'reps' => 5, 'load_kg' => 120, 'rest_seconds' => 180, 'increment_type' => 'kg', 'increment_value' => 2.5]);
    }

    // 4 séries de 5 répétitions à 120 kg
    private function fourSetsOfFive(): array
    {
        return collect(range(1, 4))->map(fn ($n) => [
            'exercise_id' => $this->deadlift->id, 'set_number' => $n, 'reps_done' => 5, 'load_kg' => 120,
        ])->all();
    }

    public function test_a_finished_workout_is_saved_and_the_load_goes_up(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson("/api/workouts/{$this->tirage->id}/logs", ['duration_seconds' => 3600, 'sets' => $this->fourSetsOfFive()])
            ->assertCreated()
            ->assertJsonPath('log.completion', 100)
            ->assertJsonCount(4, 'log.sets')
            ->assertJsonPath('results.0.reached', true)
            ->assertJsonPath('results.0.text', '120 kg → 122,5 kg à la prochaine séance');

        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $this->deadlift->id, 'load_kg' => 122.5]);
    }

    public function test_i_cannot_finish_the_workout_of_someone_else(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/workouts/{$this->tirage->id}/logs", ['duration_seconds' => 3600, 'sets' => $this->fourSetsOfFive()])
            ->assertForbidden();

        $this->assertDatabaseCount('workout_logs', 0);
    }

    public function test_an_exercise_outside_the_workout_is_refused(): void
    {
        Sanctum::actingAs($this->user);
        $other = Exercise::create(['name' => 'Squat', 'muscle_group' => 'jambes', 'type' => 'charge']);

        $this->postJson("/api/workouts/{$this->tirage->id}/logs", [
            'duration_seconds' => 3600,
            'sets' => [['exercise_id' => $other->id, 'set_number' => 1, 'reps_done' => 5, 'load_kg' => 100]],
        ])->assertUnprocessable()->assertJsonValidationErrors('sets.0.exercise_id');
    }

    // Séance faite hors ligne : envoyée plus tard avec sa vraie date
    public function test_a_workout_done_offline_keeps_its_date(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson("/api/workouts/{$this->tirage->id}/logs", [
            'duration_seconds' => 3600, 'sets' => $this->fourSetsOfFive(), 'performed_on' => '2026-12-01',
        ])->assertCreated()->assertJsonPath('log.performed_on', '2026-12-01');
    }

    // L'app renvoie la même séance après une coupure : enregistrée une seule fois, progression appliquée une seule fois
    public function test_the_same_client_id_is_saved_only_once(): void
    {
        Sanctum::actingAs($this->user);
        $body = ['duration_seconds' => 3600, 'sets' => $this->fourSetsOfFive(), 'client_id' => '9b2f6c1e-3a4d-4e8b-9f10-2c3d4e5f6a7b'];

        $this->postJson("/api/workouts/{$this->tirage->id}/logs", $body)->assertCreated();
        $this->postJson("/api/workouts/{$this->tirage->id}/logs", $body)->assertOk()->assertJsonPath('results', []);

        $this->assertDatabaseCount('workout_logs', 1);
        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $this->deadlift->id, 'load_kg' => 122.5]);
    }

    public function test_the_feedback_is_saved_and_changes_nothing_to_the_progression(): void
    {
        Sanctum::actingAs($this->user);
        $feedback = ['exercise_id' => $this->deadlift->id, 'feeling' => 'zone_de_travail', 'rir' => 0];

        $this->postJson("/api/workouts/{$this->tirage->id}/logs", [
            'duration_seconds' => 3600, 'sets' => $this->fourSetsOfFive(), 'feedback' => [$feedback],
        ])->assertCreated()
            ->assertJsonPath('log.feedback', [$feedback])
            ->assertJsonPath('results.0.text', '120 kg → 122,5 kg à la prochaine séance');

        // Rappelé avec la dernière perf, dans l'app et dans l'historique du back-office
        $this->getJson("/api/workouts/{$this->tirage->id}")->assertJsonPath('data.lines.0.last.feedback', $feedback);
        $this->actingAs($this->user, 'web')->get('/history/'.$this->user->workoutLogs()->value('id'))
            ->assertOk()->assertSee('Zone de travail · RIR 0');
    }

    public function test_an_unknown_feeling_or_a_rir_out_of_range_is_refused(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson("/api/workouts/{$this->tirage->id}/logs", [
            'duration_seconds' => 3600, 'sets' => $this->fourSetsOfFive(),
            'feedback' => [['exercise_id' => $this->deadlift->id, 'feeling' => 'super', 'rir' => 6]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['feedback.0.feeling', 'feedback.0.rir']);
    }
}
