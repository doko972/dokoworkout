<?php

namespace Tests\Feature\Api;

use App\Models\Exercise;
use App\Models\Program;
use App\Models\User;
use App\Models\WorkoutExercise;
use App\Services\ProgramTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProgramTemplateTest extends TestCase
{
    use RefreshDatabase;

    private Program $volume;

    private Exercise $bench;

    // Modèle « Volume » créé par l'admin : séance Poussée avec développé couché à 75 % du max (60 kg par défaut)
    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();
        $this->bench = Exercise::create(['name' => 'Développé couché', 'muscle_group' => 'poussee', 'type' => 'charge']);
        $this->volume = $admin->programs()->create(['name' => 'Volume', 'is_template' => true]);
        $push = $this->volume->workouts()->create(['name' => 'Poussée', 'position' => 1]);
        $push->lines()->create(['exercise_id' => $this->bench->id, 'position' => 1, 'sets' => 4, 'reps' => 8, 'load_kg' => 60, 'percent_of_max' => 75, 'rest_seconds' => 120, 'increment_type' => 'kg', 'increment_value' => 2]);
        $admin->programs()->create(['name' => 'Programme perso de l\'admin']);
    }

    public function test_epley_formula_and_rounding(): void
    {
        $service = new ProgramTemplateService();

        $this->assertSame(96.0, $service->estimateMax(80, 6));
        $this->assertSame(100.0, $service->estimateMax(100, 1));   // 1 répétition = max réel
        $this->assertSame(72.0, $service->startingLoad(96, 75));
        $this->assertSame(72.5, $service->startingLoad(96.5, 75));   // 72,375 -> 72,5
    }

    public function test_only_templates_are_listed(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/program-templates')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Volume');
    }

    public function test_choosing_a_template_gives_a_personal_copy_that_becomes_active(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/program-templates/{$this->volume->id}/choose")
            ->assertCreated()
            ->assertJsonPath('data.name', 'Volume')
            ->assertJsonPath('data.workouts.0.name', 'Poussée');

        $copy = $user->programs()->first();
        $this->assertFalse($copy->is_template);
        $this->assertSame($copy->id, $user->fresh()->current_program_id);
        $this->assertSame('Poussée', $user->fresh()->nextWorkout()->name);
        $this->assertSame(1, $copy->workouts()->first()->lines()->count());
    }

    public function test_choosing_the_same_template_again_reuses_my_copy(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/program-templates/{$this->volume->id}/choose");
        $this->postJson("/api/program-templates/{$this->volume->id}/choose");

        $this->assertSame(1, $user->programs()->count());
        $this->assertSame($user->programs()->first()->id, $user->fresh()->current_program_id);
    }

    public function test_a_normal_program_cannot_be_chosen(): void
    {
        $user = User::factory()->create();
        $other = $user->programs()->create(['name' => 'Perso']);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/program-templates/{$other->id}/choose")->assertNotFound();
    }

    public function test_saving_maxes_sets_the_starting_loads_of_the_active_program(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson("/api/program-templates/{$this->volume->id}/choose")->assertCreated();

        // Avant saisie : la liste propose le développé couché sans max
        $this->getJson('/api/maxes')
            ->assertOk()
            ->assertJsonPath('data.0.exercise.name', 'Développé couché')
            ->assertJsonPath('data.0.one_rep_max_kg', null);

        // 80 kg × 6 reps -> max 96 kg -> 75 % = 72 kg
        $this->putJson('/api/maxes', ['maxes' => [['exercise_id' => $this->bench->id, 'load_kg' => 80, 'reps' => 6]]])
            ->assertOk()
            ->assertJsonPath('data.0.one_rep_max_kg', 96);

        $copyLine = WorkoutExercise::whereHas('workout', fn ($query) => $query->where('program_id', $user->fresh()->current_program_id))->first();
        $this->assertEquals(72, $copyLine->load_kg);

        // Le modèle, lui, garde sa charge par défaut
        $this->assertEquals(60, $this->volume->workouts()->first()->lines()->first()->load_kg);
    }

    public function test_choosing_a_template_uses_the_maxes_already_known(): void
    {
        $user = User::factory()->create();
        $user->maxes()->create(['exercise_id' => $this->bench->id, 'one_rep_max_kg' => 100]);
        Sanctum::actingAs($user);

        $this->postJson("/api/program-templates/{$this->volume->id}/choose")->assertCreated();

        $this->assertEquals(75, $user->programs()->first()->workouts()->first()->lines()->first()->load_kg);
    }

    public function test_more_than_10_reps_is_refused(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/maxes', ['maxes' => [['exercise_id' => $this->bench->id, 'load_kg' => 40, 'reps' => 15]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('maxes.0.reps');
    }

    public function test_templates_do_not_appear_in_my_programs(): void
    {
        Sanctum::actingAs($this->volume->user);

        $this->getJson('/api/programs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', "Programme perso de l'admin");
    }
}
