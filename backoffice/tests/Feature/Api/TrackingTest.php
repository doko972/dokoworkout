<?php

namespace Tests\Feature\Api;

use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Courbes de progression, suivi du corps et calendrier
class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Workout $push;

    private Exercise $bench;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bench = Exercise::create(['name' => 'Développé couché', 'muscle_group' => 'poussee', 'type' => 'charge']);
        $this->user = User::factory()->create();
        $program = $this->user->programs()->create(['name' => 'Volume']);
        $this->push = $program->workouts()->create(['name' => 'Poussée', 'position' => 1]);

        Sanctum::actingAs($this->user);
    }

    // Séance réalisée : $sets = [[reps, charge], ...] au développé couché
    private function log(User $user, string $date, array $sets): void
    {
        $log = $user->workoutLogs()->create(['workout_id' => $this->push->id, 'performed_on' => $date, 'duration_seconds' => 3000, 'completion' => 100]);

        foreach ($sets as $number => [$reps, $load]) {
            $log->sets()->create(['exercise_id' => $this->bench->id, 'set_number' => $number + 1, 'reps_done' => $reps, 'load_kg' => $load]);
        }
    }

    public function test_progress_gives_the_best_set_of_each_session_in_date_order(): void
    {
        $this->log($this->user, '2026-12-10', [[8, 80], [6, 82.5]]);
        $this->log($this->user, '2026-12-03', [[8, 80], [8, 80]]);
        $this->log(User::factory()->create(), '2026-12-05', [[5, 120]]);   // autre compte : ignoré

        $this->getJson("/api/exercises/{$this->bench->id}/progress")
            ->assertOk()
            ->assertJsonPath('data.exercise.name', 'Développé couché')
            ->assertJsonPath('data.measure', 'reps')
            ->assertJsonCount(2, 'data.points')
            ->assertJsonPath('data.points.0', ['load_kg' => 80, 'reps' => 8, 'performed_on' => '2026-12-03'])
            ->assertJsonPath('data.points.1', ['load_kg' => 82.5, 'reps' => 6, 'performed_on' => '2026-12-10']);
    }

    public function test_a_body_measurement_is_saved_then_replaced_on_the_same_day(): void
    {
        $this->postJson('/api/body', ['measured_on' => '2026-12-15', 'weight_kg' => 82.4])
            ->assertCreated()
            ->assertJsonPath('data.weight_kg', 82.4)
            ->assertJsonPath('data.waist_cm', null);

        $this->postJson('/api/body', ['measured_on' => '2026-12-15', 'weight_kg' => 82, 'waist_cm' => 88])->assertOk();
        $this->postJson('/api/body', ['measured_on' => '2026-12-01', 'weight_kg' => 84])->assertCreated();

        $this->getJson('/api/body')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.measured_on', '2026-12-01')
            ->assertJsonPath('data.1.weight_kg', 82)
            ->assertJsonPath('data.1.waist_cm', 88);
    }

    public function test_a_body_measurement_needs_at_least_one_value(): void
    {
        $this->postJson('/api/body', ['measured_on' => '2026-12-15'])->assertUnprocessable()->assertJsonValidationErrors('weight_kg');
    }

    public function test_only_its_owner_can_delete_a_body_measurement(): void
    {
        $other = User::factory()->create()->bodyMeasurements()->create(['measured_on' => '2026-12-15', 'weight_kg' => 70]);
        $this->deleteJson("/api/body/{$other->id}")->assertForbidden();

        $mine = $this->user->bodyMeasurements()->create(['measured_on' => '2026-12-15', 'weight_kg' => 80]);
        $this->deleteJson("/api/body/{$mine->id}")->assertNoContent();
        $this->assertDatabaseMissing('body_measurements', ['id' => $mine->id]);
    }

    public function test_the_calendar_lists_each_trained_day_once_with_the_weekly_goal(): void
    {
        $this->log($this->user, '2026-12-10', [[8, 80]]);
        $this->log($this->user, '2026-12-10', [[8, 80]]);
        $this->log($this->user, '2026-12-08', [[8, 80]]);

        $this->getJson('/api/calendar')
            ->assertOk()
            ->assertJsonPath('data.days', ['2026-12-08', '2026-12-10'])
            ->assertJsonPath('data.weekly_goal', 3);
    }

    public function test_the_weekly_goal_can_be_changed_between_1_and_7(): void
    {
        $this->putJson('/api/calendar/goal', ['weekly_goal' => 4])->assertOk()->assertJsonPath('data.weekly_goal', 4);
        $this->putJson('/api/calendar/goal', ['weekly_goal' => 8])->assertUnprocessable();
        $this->assertSame(4, $this->user->fresh()->weekly_goal);
    }
}
