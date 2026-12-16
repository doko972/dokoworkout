<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Back-office : section Profil nutrition et MET des séances
class NutritionBackofficeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_nutrition_profile_is_created_from_the_profile_page_and_shows_the_target(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Profil nutrition');

        $this->actingAs($user)
            ->put('/profile/nutrition', ['birth_date' => '1981-06-01', 'sex' => 'homme', 'height_cm' => 175, 'activity_level' => 'legere', 'goal' => 'maintien'])
            ->assertRedirect('/profile');
        $this->assertSame('maintien', $user->nutritionProfile()->value('goal'));

        // Avec une pesée, l'objectif du jour s'affiche (refresh : oublie le profil vide gardé en mémoire par le 1er affichage)
        $user->refresh();
        $user->bodyMeasurements()->create(['measured_on' => today()->toDateString(), 'weight_kg' => 74]);
        $this->actingAs($user)->get('/profile')->assertSee("Objectif aujourd'hui :", false)->assertSee('(poids 74,0 kg)');
    }

    public function test_the_met_of_a_workout_can_be_changed(): void
    {
        $user = User::factory()->create();
        $program = $user->programs()->create(['name' => 'PPL']);
        $workout = $program->workouts()->create(['name' => 'Jambes', 'position' => 1]);
        $this->assertSame(5.0, $workout->met);   // valeur par défaut

        $this->actingAs($user)
            ->put("/programs/{$program->id}/workouts/{$workout->id}", ['name' => 'Jambes', 'position' => 1, 'met' => 6])
            ->assertRedirect("/programs/{$program->id}/edit");
        $this->assertSame(6.0, $workout->fresh()->met);

        $this->actingAs($user)
            ->put("/programs/{$program->id}/workouts/{$workout->id}", ['name' => 'Jambes', 'position' => 1, 'met' => 40])
            ->assertSessionHasErrors('met');
    }
}
