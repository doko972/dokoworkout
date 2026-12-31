<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Program;
use App\Models\User;
use App\Models\Workout;
use App\Services\ProgramTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Cycle de 6 semaines et exercice en pause
class ProgramCycleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Program $program;

    private Workout $workout;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-31 10:00');   // un jeudi
        $this->user = User::factory()->create();
        $this->program = $this->user->programs()->create(['name' => 'Cycle', 'cycle_week' => 4]);
        $this->workout = $this->program->workouts()->create(['name' => 'Jambes', 'position' => 1]);
        Sanctum::actingAs($this->user);
    }

    private function line(string $name, array $data = []): int
    {
        $exercise = Exercise::create(['name' => $name, 'muscle_group' => 'jambes', 'type' => 'charge']);
        $this->workout->lines()->create($data + [
            'exercise_id' => $exercise->id, 'position' => $this->workout->lines()->count() + 1, 'rest_seconds' => 90,
            'sets' => 4, 'reps' => 8, 'load_kg' => 10, 'increment_type' => 'kg', 'increment_value' => 1,
        ]);

        return $exercise->id;
    }

    private function sets(int $exerciseId, int $count): array
    {
        return collect(range(1, $count))->map(fn ($n) => [
            'exercise_id' => $exerciseId, 'set_number' => $n, 'reps_done' => 8, 'load_kg' => 10,
        ])->all();
    }

    public function test_the_week_moves_every_monday_and_starts_again_after_the_sixth(): void
    {
        $this->assertSame('2026-12-07', $this->program->cycle_started_on->toDateString());

        foreach (['2027-01-03' => 4, '2027-01-04' => 5, '2027-01-11' => 6, '2027-01-18' => 1] as $date => $week) {
            $this->travelTo("$date 08:00");
            $this->assertSame($week, $this->program->cycle_week, $date);
        }
    }

    public function test_the_first_and_last_weeks_have_fewer_sets(): void
    {
        $this->line('Squat');
        $this->line('Step-up', ['sets' => 2]);

        foreach ([1 => [3, 2], 4 => [4, 2], 6 => [3, 2]] as $week => $sets) {
            $this->putJson("/api/programs/{$this->program->id}/cycle", ['cycle_week' => $week])
                ->assertOk()->assertJsonPath('data.cycle.week', $week);
            $lines = $this->getJson("/api/workouts/{$this->workout->id}")->json('data.lines');
            $this->assertSame($sets, array_column(array_column($lines, 'target'), 'sets'), "Semaine $week");
        }
    }

    // Faite en semaine 6 (3 séries), envoyée en semaine 1 du cycle suivant ou plus tard : jugée avec sa vraie semaine
    public function test_a_workout_sent_later_is_judged_with_the_week_it_was_done(): void
    {
        $id = $this->line('Squat');
        $this->travelTo('2027-01-26 08:00');   // semaine 2 du cycle suivant : 4 séries prévues

        $this->postJson("/api/workouts/{$this->workout->id}/logs", [
            'duration_seconds' => 600, 'sets' => $this->sets($id, 3), 'performed_on' => '2027-01-12',
        ])->assertCreated()->assertJsonPath('log.completion', 100)->assertJsonPath('results.0.reached', true);
    }

    public function test_a_paused_exercise_is_neither_offered_nor_counted(): void
    {
        $squat = $this->line('Squat');
        $this->line('Abduction', ['paused' => true]);

        $this->getJson("/api/workouts/{$this->workout->id}")
            ->assertJsonCount(1, 'data.lines')
            ->assertJsonPath('data.paused', ['Abduction']);

        $this->postJson("/api/workouts/{$this->workout->id}/logs", ['duration_seconds' => 600, 'sets' => $this->sets($squat, 4)])
            ->assertJsonPath('log.completion', 100)
            ->assertJsonCount(1, 'results');
    }

    // Step-up ⇄ Abduction (en pause), puis Pallof : Step-up se fait seul, sans s'enchaîner avec Pallof
    public function test_a_superset_ignores_its_paused_partner(): void
    {
        $this->line('Step-up', ['superset_with_next' => true]);
        $this->line('Abduction', ['paused' => true]);
        $this->line('Pallof', ['superset_with_next' => true]);
        $this->line('Dead bug', ['superset_with_next' => true, 'paused' => true]);
        $this->line('Gainage');

        $lines = $this->getJson("/api/workouts/{$this->workout->id}")->json('data.lines');
        $this->assertSame([false, true, false], array_column($lines, 'superset_with_next'));
    }

    public function test_the_cycle_is_set_in_the_backoffice_and_can_be_stopped(): void
    {
        $url = "/programs/{$this->program->id}";
        $this->actingAs($this->user, 'web')->get("$url/edit")->assertOk()->assertSee('Semaine 4 : Force');

        $this->put($url, ['name' => 'Cycle', 'cycle_week' => 2])->assertSessionHasNoErrors();
        $this->assertSame(2, $this->program->fresh()->cycle_week);

        $this->put($url, ['name' => 'Cycle', 'cycle_week' => '']);
        $this->assertNull($this->program->fresh()->cycle_week);
        $this->getJson('/api/programs')->assertJsonPath('data.0.cycle', null);
    }

    public function test_the_cycle_of_someone_else_cannot_be_changed(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/programs/{$this->program->id}/cycle", ['cycle_week' => 1])->assertForbidden();
    }

    public function test_the_copy_of_a_template_starts_at_week_one(): void
    {
        $this->line('Squat', ['paused' => true]);
        $copy = app(ProgramTemplateService::class)->choose(User::factory()->create(), $this->program);

        $this->assertSame(1, $copy->cycle_week);
        $this->assertTrue($copy->workouts()->first()->lines()->first()->paused);
    }
}
