<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_only_shows_my_programs(): void
    {
        $me = User::factory()->create();
        $me->programs()->create(['name' => 'Mon programme']);
        User::factory()->create()->programs()->create(['name' => 'Programme voisin']);

        $this->actingAs($me)->get('/programs')
            ->assertOk()
            ->assertSee('Mon programme')
            ->assertDontSee('Programme voisin');
    }

    public function test_i_cannot_open_the_program_of_someone_else(): void
    {
        $other = User::factory()->create()->programs()->create(['name' => 'Programme voisin']);

        $this->actingAs(User::factory()->create())
            ->get("/programs/{$other->id}/edit")
            ->assertForbidden();
    }

    public function test_a_created_program_belongs_to_me(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)->post('/programs', ['name' => 'PPL']);

        $this->assertDatabaseHas('programs', ['name' => 'PPL', 'user_id' => $me->id]);
    }

    public function test_a_workout_of_another_program_is_not_found(): void
    {
        $me = User::factory()->create();
        $mine = $me->programs()->create(['name' => 'A']);
        $workout = $me->programs()->create(['name' => 'B'])->workouts()->create(['name' => 'Jambes', 'position' => 1]);

        $this->actingAs($me)
            ->get("/programs/{$mine->id}/workouts/{$workout->id}/edit")
            ->assertNotFound();
    }

    public function test_an_admin_can_create_a_template(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->post('/programs', ['name' => 'Volume', 'is_template' => '1']);

        $this->assertDatabaseHas('programs', ['name' => 'Volume', 'is_template' => true]);
    }

    public function test_a_user_cannot_create_a_template(): void
    {
        $this->actingAs(User::factory()->create())->post('/programs', ['name' => 'Volume', 'is_template' => '1']);

        $this->assertDatabaseHas('programs', ['name' => 'Volume', 'is_template' => false]);
    }

    public function test_following_my_program_makes_it_active(): void
    {
        $me = User::factory()->create();
        $me->programs()->create(['name' => 'Ancien']);
        $mine = $me->programs()->create(['name' => 'Mon vrai programme']);

        $this->actingAs($me)->post("/programs/{$mine->id}/follow")->assertRedirect('/programs');

        $this->assertSame($mine->id, $me->fresh()->current_program_id);
        $this->actingAs($me)->get('/programs')->assertSee('Programme actif');
    }

    public function test_following_a_template_follows_a_copy(): void
    {
        $admin = User::factory()->create();
        $template = $admin->programs()->create(['name' => 'Volume', 'is_template' => true]);
        $template->workouts()->create(['name' => 'Poussée', 'position' => 1]);

        $this->actingAs($admin)->post("/programs/{$template->id}/follow");

        $copy = $admin->fresh()->currentProgram;
        $this->assertNotSame($template->id, $copy->id);
        $this->assertFalse($copy->is_template);
        $this->assertSame('Poussée', $admin->fresh()->nextWorkout()->name);
    }

    public function test_i_cannot_follow_the_program_of_someone_else(): void
    {
        $other = User::factory()->create()->programs()->create(['name' => 'Programme voisin']);

        $this->actingAs(User::factory()->create())->post("/programs/{$other->id}/follow")->assertForbidden();
    }

    public function test_archiving_the_active_program_hides_it_and_keeps_its_history(): void
    {
        $me = User::factory()->create();
        $old = $me->programs()->create(['name' => 'Ancien']);
        $tirage = $old->workouts()->create(['name' => 'Tirage', 'position' => 1]);
        $me->workoutLogs()->create(['workout_id' => $tirage->id, 'performed_on' => '2026-12-04', 'duration_seconds' => 3600, 'completion' => 100]);
        $this->actingAs($me)->post("/programs/{$old->id}/follow");

        $this->actingAs($me)->post("/programs/{$old->id}/archive")->assertRedirect('/programs');

        $this->assertNotNull($old->fresh()->archived_at);
        $this->assertNull($me->fresh()->current_program_id);
        $this->assertNull($me->fresh()->nextWorkout());   // plus rien dans l'app
        $this->assertSame(1, $me->workoutLogs()->count());   // historique gardé
    }

    public function test_an_archived_program_can_be_restored(): void
    {
        $me = User::factory()->create();
        $program = $me->programs()->create(['name' => 'Ancien']);
        $program->forceFill(['archived_at' => now()])->save();

        $this->actingAs($me)->post("/programs/{$program->id}/archive");

        $this->assertNull($program->fresh()->archived_at);
    }
}
