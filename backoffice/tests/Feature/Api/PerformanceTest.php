<?php

namespace Tests\Feature\Api;

use App\Models\Exercise;
use App\Models\Skill;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Visuels V3 : adresses des images, record et dernière perf dans l'API
class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Workout $push;

    private Exercise $bench;

    private Exercise $dips;

    // Séance Poussée : développé couché (charge, avec image) et dips (poids du corps)
    protected function setUp(): void
    {
        parent::setUp();

        $skill = Skill::create(['name' => 'Dips', 'measure' => 'reps', 'image_path' => 'skills/dips.jpg']);
        $skill->levels()->create(['level' => 1, 'name' => 'Dips', 'target_sets' => 3, 'target_value' => 8]);
        $this->bench = Exercise::create(['name' => 'Développé couché', 'muscle_group' => 'poussee', 'type' => 'charge', 'image_path' => 'exercises/dc.jpg']);
        $this->dips = Exercise::create(['name' => 'Dips', 'muscle_group' => 'poussee', 'type' => 'poids_du_corps', 'skill_id' => $skill->id]);

        $this->user = User::factory()->create();
        $program = $this->user->programs()->create(['name' => 'Volume', 'image_path' => 'programs/volume.jpg']);
        $this->push = $program->workouts()->create(['name' => 'Poussée', 'position' => 1, 'image_path' => 'workouts/poussee.jpg']);
        $this->push->lines()->create(['exercise_id' => $this->bench->id, 'position' => 1, 'sets' => 2, 'reps' => 5, 'load_kg' => 100, 'rest_seconds' => 120, 'increment_type' => 'kg', 'increment_value' => 2.5]);
        $this->push->lines()->create(['exercise_id' => $this->dips->id, 'position' => 2, 'rest_seconds' => 90]);

        Sanctum::actingAs($this->user);
    }

    // Séance réalisée : $sets = [[exercice, reps, charge], ...]
    private function log(User $user, string $date, array $sets): void
    {
        $log = $user->workoutLogs()->create(['workout_id' => $this->push->id, 'performed_on' => $date, 'duration_seconds' => 3000, 'completion' => 100]);

        foreach ($sets as $number => [$exercise, $reps, $load]) {
            $log->sets()->create(['exercise_id' => $exercise->id, 'set_number' => $number + 1, 'reps_done' => $reps, 'load_kg' => $load]);
        }
    }

    public function test_the_api_gives_the_address_of_each_image(): void
    {
        $this->getJson("/api/workouts/{$this->push->id}")
            ->assertOk()
            ->assertJsonPath('data.image_url', asset('storage/workouts/poussee.jpg'))
            ->assertJsonPath('data.lines.0.exercise.image_url', asset('storage/exercises/dc.jpg'))
            ->assertJsonPath('data.lines.1.exercise.image_url', null);   // pas d'image : zone grise dans l'app

        $this->getJson('/api/programs')
            ->assertJsonPath('data.0.image_url', asset('storage/programs/volume.jpg'))
            ->assertJsonPath('data.0.workouts.0.image_url', asset('storage/workouts/poussee.jpg'));

        $this->getJson('/api/skills')->assertJsonPath('data.0.image_url', asset('storage/skills/dips.jpg'));
    }

    public function test_an_exercise_never_done_has_no_record_nor_last_performance(): void
    {
        $this->getJson("/api/workouts/{$this->push->id}")
            ->assertJsonPath('data.lines.0.record', null)
            ->assertJsonPath('data.lines.0.last', null);
    }

    public function test_record_is_the_heaviest_set_and_last_is_the_latest_session(): void
    {
        $this->log($this->user, '2026-12-01', [[$this->bench, 5, 100], [$this->bench, 3, 105], [$this->dips, 9, null]]);
        $this->log($this->user, '2026-12-08', [[$this->bench, 5, 102.5], [$this->bench, 6, 102.5], [$this->dips, 7, null]]);

        $this->getJson("/api/workouts/{$this->push->id}")
            ->assertJsonPath('data.lines.0.record', ['load_kg' => 105, 'reps' => 3, 'performed_on' => '2026-12-01'])
            ->assertJsonPath('data.lines.0.last.performed_on', '2026-12-08')
            ->assertJsonPath('data.lines.0.last.sets', [['reps' => 5, 'load_kg' => 102.5], ['reps' => 6, 'load_kg' => 102.5]])
            ->assertJsonPath('data.lines.0.last.feedback', null)
            ->assertJsonPath('data.lines.1.record.reps', 9)   // poids du corps : le plus de répétitions
            ->assertJsonPath('data.lines.1.record.load_kg', null);
    }

    public function test_the_performances_of_another_account_are_ignored(): void
    {
        $this->log(User::factory()->create(), '2026-12-01', [[$this->bench, 5, 140]]);

        $this->getJson("/api/workouts/{$this->push->id}")->assertJsonPath('data.lines.0.record', null);
    }

    public function test_records_lists_one_record_per_exercise_sorted_by_name(): void
    {
        $this->log($this->user, '2026-12-01', [[$this->bench, 5, 100], [$this->dips, 9, null]]);
        $this->log($this->user, '2026-12-08', [[$this->bench, 2, 110], [$this->dips, 12, null]]);

        $this->getJson('/api/records')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.exercise.name', 'Développé couché')
            ->assertJsonPath('data.0.load_kg', 110)
            ->assertJsonPath('data.0.reps', 2)
            ->assertJsonPath('data.0.measure', 'reps')
            ->assertJsonPath('data.0.exercise.image_url', asset('storage/exercises/dc.jpg'))
            ->assertJsonPath('data.1.exercise.name', 'Dips')
            ->assertJsonPath('data.1.reps', 12)
            ->assertJsonPath('data.1.performed_on', '2026-12-08');
    }
}
