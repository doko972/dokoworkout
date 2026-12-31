<?php

namespace Tests\Feature\Admin;

use App\Models\Exercise;
use App\Models\Program;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExerciseCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    public function test_a_user_cannot_see_the_exercises(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/exercises')
            ->assertForbidden();
    }

    public function test_the_admin_sees_the_list(): void
    {
        Exercise::create(['name' => 'Squat', 'muscle_group' => 'jambes', 'type' => 'charge']);

        $this->actingAs($this->admin())
            ->get('/admin/exercises')
            ->assertOk()
            ->assertSee('Squat');
    }

    public function test_a_bodyweight_exercise_requires_a_skill(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/exercises', ['name' => 'Dips', 'muscle_group' => 'poussee', 'type' => 'poids_du_corps'])
            ->assertSessionHasErrors('skill_id');
    }

    public function test_a_load_exercise_is_saved_without_skill(): void
    {
        $skill = Skill::create(['name' => 'Traction', 'measure' => 'reps']);

        $this->actingAs($this->admin())
            ->post('/admin/exercises', ['name' => 'Rowing', 'muscle_group' => 'tirage', 'type' => 'charge', 'skill_id' => $skill->id])
            ->assertRedirect('/admin/exercises');

        $this->assertDatabaseHas('exercises', ['name' => 'Rowing', 'skill_id' => null]);
    }

    public function test_an_exercise_can_be_in_the_abdos_group(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/exercises', ['name' => 'Crunch lesté', 'muscle_group' => 'abdos', 'type' => 'charge'])
            ->assertRedirect('/admin/exercises');

        $this->assertDatabaseHas('exercises', ['name' => 'Crunch lesté', 'muscle_group' => 'abdos']);
    }

    public function test_an_exercise_used_in_a_program_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $exercise = Exercise::create(['name' => 'Squat', 'muscle_group' => 'jambes', 'type' => 'charge']);
        $workout = Program::forceCreate(['user_id' => $admin->id, 'name' => 'PPL'])
            ->workouts()->create(['name' => 'Jambes', 'position' => 1]);
        $workout->lines()->create(['exercise_id' => $exercise->id, 'position' => 1, 'rest_seconds' => 90]);

        $this->actingAs($admin)
            ->from('/admin/exercises')
            ->delete("/admin/exercises/{$exercise->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('exercises', ['id' => $exercise->id]);
    }

    public function test_an_exercise_without_load_needs_a_measure(): void
    {
        $plank = ['name' => 'Gainage latéral', 'muscle_group' => 'abdos', 'type' => 'libre'];

        $this->actingAs($this->admin())->post('/admin/exercises', $plank)->assertSessionHasErrors('measure');
        $this->post('/admin/exercises', $plank + ['measure' => 'seconds'])->assertRedirect('/admin/exercises');

        $this->assertDatabaseHas('exercises', ['name' => 'Gainage latéral', 'type' => 'libre', 'measure' => 'seconds', 'skill_id' => null]);
    }
}
