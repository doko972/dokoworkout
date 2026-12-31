<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Skill;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutExerciseTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private Workout $workout;

    protected function setUp(): void
    {
        parent::setUp();

        $this->me = User::factory()->create();
        $this->workout = $this->me->programs()->create(['name' => 'PPL'])
            ->workouts()->create(['name' => 'Poussée', 'position' => 1]);
    }

    private function url(): string
    {
        return "/programs/{$this->workout->program_id}/workouts/{$this->workout->id}/lines";
    }

    public function test_a_load_exercise_requires_its_target(): void
    {
        $bench = Exercise::create(['name' => 'Développé couché', 'muscle_group' => 'poussee', 'type' => 'charge']);

        $this->actingAs($this->me)
            ->post($this->url(), ['exercise_id' => $bench->id, 'position' => 1, 'rest_seconds' => 150])
            ->assertSessionHasErrors(['sets', 'reps', 'load_kg', 'increment_type', 'increment_value']);
    }

    public function test_a_load_line_is_saved_with_its_increment(): void
    {
        $bench = Exercise::create(['name' => 'Développé couché', 'muscle_group' => 'poussee', 'type' => 'charge']);

        $this->actingAs($this->me)->post($this->url(), [
            'exercise_id' => $bench->id, 'position' => 1, 'rest_seconds' => 150,
            'sets' => 4, 'reps' => 8, 'load_kg' => 80, 'increment_type' => 'kg', 'increment_value' => 2,
        ])->assertRedirect();

        $line = $this->workout->lines()->first();
        $this->assertSame('4 × 8 à 80 kg', $line->targetLabel());
        $this->assertSame('+2 kg', $line->incrementLabel());
        $this->assertSame('2 min 30', $line->restLabel());
    }

    public function test_a_bodyweight_line_ignores_load_fields(): void
    {
        $skill = Skill::create(['name' => 'Dips', 'measure' => 'reps']);
        $dips = Exercise::create(['name' => 'Dips', 'muscle_group' => 'poussee', 'type' => 'poids_du_corps', 'skill_id' => $skill->id]);

        $this->actingAs($this->me)->post($this->url(), [
            'exercise_id' => $dips->id, 'position' => 2, 'rest_seconds' => 120, 'load_kg' => 50,
        ])->assertRedirect();

        $this->assertDatabaseHas('workout_exercises', ['exercise_id' => $dips->id, 'load_kg' => null, 'sets' => null]);
    }

    public function test_i_cannot_add_an_exercise_to_someone_else_workout(): void
    {
        $bench = Exercise::create(['name' => 'Développé couché', 'muscle_group' => 'poussee', 'type' => 'charge']);

        $this->actingAs(User::factory()->create())
            ->post($this->url(), [
                'exercise_id' => $bench->id, 'position' => 1, 'rest_seconds' => 90,
                'sets' => 4, 'reps' => 8, 'load_kg' => 80, 'increment_type' => 'kg', 'increment_value' => 2,
            ])
            ->assertForbidden();
    }

    public function test_a_load_line_can_have_a_percent_of_max(): void
    {
        $bench = Exercise::create(['name' => 'Développé couché', 'muscle_group' => 'poussee', 'type' => 'charge']);

        $this->actingAs($this->me)->post($this->url(), [
            'exercise_id' => $bench->id, 'position' => 1, 'rest_seconds' => 120,
            'sets' => 4, 'reps' => 8, 'load_kg' => 60, 'percent_of_max' => 75, 'increment_type' => 'kg', 'increment_value' => 2,
        ])->assertRedirect();

        $this->assertSame('4 × 8 à 60 kg (75 % du max)', $this->workout->lines()->first()->targetLabel());
    }

    public function test_a_line_without_load_keeps_only_sets_reps_and_side(): void
    {
        $plank = Exercise::create(['name' => 'Gainage latéral', 'muscle_group' => 'abdos', 'type' => 'libre', 'measure' => 'seconds']);

        $this->actingAs($this->me)->post($this->url(), [
            'exercise_id' => $plank->id, 'position' => 1, 'rest_seconds' => 45,
            'sets' => 2, 'reps' => 20, 'per_side' => '1', 'load_kg' => 50,
        ])->assertSessionHasNoErrors();

        $line = $this->workout->lines()->first();
        $this->assertSame('2 × 20 s / côté', $line->targetLabel());
        $this->assertNull($line->load_kg);

        $this->get("/programs/{$this->workout->program_id}/workouts/{$this->workout->id}/edit")
            ->assertOk()->assertSee('2 × 20 s / côté');
    }

    public function test_a_line_can_start_a_superset_and_have_a_note(): void
    {
        $curl = Exercise::create(['name' => 'Leg curl', 'muscle_group' => 'jambes', 'type' => 'charge']);
        $data = [
            'exercise_id' => $curl->id, 'position' => 1, 'rest_seconds' => 90,
            'sets' => 3, 'reps' => 12, 'load_kg' => 20, 'increment_type' => 'kg', 'increment_value' => 2.5,
        ];

        $this->actingAs($this->me)->post($this->url(), $data + ['superset_with_next' => '1', 'note' => 'Descente 3 s']);

        $line = $this->workout->lines()->first();
        $this->assertTrue($line->superset_with_next);
        $this->assertSame('Descente 3 s', $line->note);

        // Case décochée et consigne vidée
        $this->put($this->url()."/{$line->id}", $data + ['note' => '']);
        $this->assertFalse($line->fresh()->superset_with_next);
        $this->assertNull($line->fresh()->note);
    }

    public function test_the_api_sends_the_new_fields(): void
    {
        $plank = Exercise::create(['name' => 'Gainage latéral', 'muscle_group' => 'abdos', 'type' => 'libre', 'measure' => 'seconds']);
        $this->workout->lines()->create([
            'exercise_id' => $plank->id, 'position' => 1, 'rest_seconds' => 45, 'sets' => 2, 'reps' => 20,
            'per_side' => true, 'superset_with_next' => true, 'note' => 'Dos droit',
        ]);
        // Sans exercice après elle, la ligne ne s'enchaînerait avec rien
        $squat = Exercise::create(['name' => 'Squat sauté', 'muscle_group' => 'jambes', 'type' => 'libre']);
        $this->workout->lines()->create(['exercise_id' => $squat->id, 'position' => 2, 'rest_seconds' => 45, 'sets' => 2, 'reps' => 10]);

        $this->actingAs($this->me)->getJson("/api/workouts/{$this->workout->id}")
            ->assertOk()
            ->assertJsonPath('data.lines.0.target', [
                'sets' => 2, 'value' => 20, 'measure' => 'seconds', 'per_side' => true, 'load_kg' => null, 'level' => null,
            ])
            ->assertJsonPath('data.lines.0.superset_with_next', true)
            ->assertJsonPath('data.lines.0.note', 'Dos droit');
    }
}
