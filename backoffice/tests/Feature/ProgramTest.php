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
}
