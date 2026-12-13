<?php

namespace Tests\Feature\Api;

use App\Models\Exercise;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Actions sur les skills : choisir son niveau, passer le test du niveau en cours, séances qui le travaillent
class SkillTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Skill $traction;

    private Skill $dips;

    // Traction : niveau 1 = 3 × 5, niveau 2 = 3 × 8 ; programme PPL dont la séance Tirage contient Tractions
    protected function setUp(): void
    {
        parent::setUp();

        $this->traction = Skill::create(['name' => 'Traction', 'measure' => 'reps']);
        $this->traction->levels()->create(['level' => 1, 'name' => 'Traction négative', 'target_sets' => 3, 'target_value' => 5]);
        $this->traction->levels()->create(['level' => 2, 'name' => 'Traction complète', 'target_sets' => 3, 'target_value' => 8]);
        $this->dips = Skill::create(['name' => 'Dips', 'measure' => 'reps']);
        $this->dips->levels()->create(['level' => 1, 'name' => 'Dips sur banc', 'target_sets' => 3, 'target_value' => 10]);
        $pullUp = Exercise::create(['name' => 'Tractions', 'muscle_group' => 'tirage', 'type' => 'poids_du_corps', 'skill_id' => $this->traction->id]);

        $this->user = User::factory()->create();
        $program = $this->user->programs()->create(['name' => 'PPL']);
        $program->workouts()->create(['name' => 'Tirage', 'position' => 1])
            ->lines()->create(['exercise_id' => $pullUp->id, 'position' => 1, 'rest_seconds' => 90]);
        $program->workouts()->create(['name' => 'Poussée', 'position' => 2]);

        Sanctum::actingAs($this->user);
    }

    public function test_skills_say_which_workouts_train_them(): void
    {
        $this->getJson('/api/skills')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Dips')
            ->assertJsonCount(0, 'data.0.trained_in')
            ->assertJsonPath('data.1.trained_in.0.name', 'Tirage')
            ->assertJsonCount(1, 'data.1.trained_in');
    }

    public function test_i_can_choose_my_level(): void
    {
        $this->putJson("/api/skills/{$this->traction->id}/level", ['level' => 2])
            ->assertOk()
            ->assertJsonPath('data.current_level', 2)
            ->assertJsonPath('data.trained_in.0.name', 'Tirage');

        $this->assertSame(2, $this->user->skillLevels()->where('skill_id', $this->traction->id)->value('current_level'));
    }

    public function test_the_level_must_exist_on_this_skill(): void
    {
        $this->putJson("/api/skills/{$this->dips->id}/level", ['level' => 2])->assertUnprocessable();
    }

    public function test_a_passed_test_unlocks_the_next_level(): void
    {
        $this->postJson("/api/skills/{$this->traction->id}/test", ['sets' => [6, 5, 5]])
            ->assertOk()
            ->assertJsonPath('reached', true)
            ->assertJsonPath('text', 'Niveau 2 débloqué : Traction complète')
            ->assertJsonPath('data.current_level', 2);
    }

    public function test_a_failed_test_keeps_the_level(): void
    {
        $this->postJson("/api/skills/{$this->traction->id}/test", ['sets' => [5, 5, 4]])
            ->assertOk()
            ->assertJsonPath('reached', false)
            ->assertJsonPath('data.current_level', 1);

        $this->postJson("/api/skills/{$this->traction->id}/test", ['sets' => [9, 9]])   // séries manquantes
            ->assertJsonPath('reached', false);
    }

    public function test_passing_the_last_level_keeps_it(): void
    {
        $this->user->skillLevels()->create(['skill_id' => $this->traction->id, 'current_level' => 2]);

        $this->postJson("/api/skills/{$this->traction->id}/test", ['sets' => [8, 8, 8]])
            ->assertJsonPath('reached', true)
            ->assertJsonPath('text', 'Dernier niveau atteint, bravo !')
            ->assertJsonPath('data.current_level', 2);
    }
}
