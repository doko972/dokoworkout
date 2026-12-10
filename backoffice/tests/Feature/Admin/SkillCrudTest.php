<?php

namespace Tests\Feature\Admin;

use App\Models\Exercise;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    public function test_a_user_cannot_see_the_skills(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/skills')
            ->assertForbidden();
    }

    public function test_creating_a_skill_leads_to_its_page(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/skills', ['name' => 'Muscle-up', 'measure' => 'reps'])
            ->assertRedirect('/admin/skills/'.Skill::first()->id.'/edit');
    }

    public function test_a_level_number_is_unique_within_its_skill(): void
    {
        $skill = Skill::create(['name' => 'Traction', 'measure' => 'reps']);
        $skill->levels()->create(['level' => 1, 'name' => 'Australienne', 'target_sets' => 3, 'target_value' => 10]);

        $this->actingAs($this->admin())
            ->post("/admin/skills/{$skill->id}/levels", ['level' => 1, 'name' => 'Négative', 'target_sets' => 3, 'target_value' => 5])
            ->assertSessionHasErrors('level');
    }

    public function test_a_level_of_another_skill_is_not_found(): void
    {
        $traction = Skill::create(['name' => 'Traction', 'measure' => 'reps']);
        $dips = Skill::create(['name' => 'Dips', 'measure' => 'reps']);
        $level = $dips->levels()->create(['level' => 1, 'name' => 'Banc', 'target_sets' => 3, 'target_value' => 12]);

        $this->actingAs($this->admin())
            ->get("/admin/skills/{$traction->id}/levels/{$level->id}/edit")
            ->assertNotFound();
    }

    public function test_deleting_a_skill_keeps_its_exercises(): void
    {
        $skill = Skill::create(['name' => 'Dips', 'measure' => 'reps']);
        $exercise = Exercise::create(['name' => 'Dips', 'muscle_group' => 'poussee', 'type' => 'poids_du_corps', 'skill_id' => $skill->id]);

        $this->actingAs($this->admin())->delete("/admin/skills/{$skill->id}");

        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
        $this->assertDatabaseHas('exercises', ['id' => $exercise->id, 'skill_id' => null]);
    }
}
