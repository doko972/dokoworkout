<?php

namespace Tests\Feature\Api;

use App\Models\Food;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// API Nutrition : profil, aliments, favoris, journal des repas et écran du jour
class NutritionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Food $rice;

    private Food $chicken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rice = Food::create(['ciqual_code' => '9104', 'name' => 'Riz blanc, cuit', 'kcal' => 130, 'protein_g' => 2.5, 'carbs_g' => 28, 'fat_g' => 0.3]);
        $this->chicken = Food::create(['ciqual_code' => '36018', 'name' => 'Poulet, filet sans peau grillé/poêlé', 'kcal' => 120, 'protein_g' => 25, 'carbs_g' => 0, 'fat_g' => 2, 'fiber_g' => 0]);
        $this->user = User::factory()->create();

        Sanctum::actingAs($this->user);
    }

    private function profile(): array
    {
        return ['birth_date' => '1981-06-01', 'sex' => 'homme', 'height_cm' => 175, 'activity_level' => 'legere', 'goal' => 'recomposition'];
    }

    public function test_profile_is_missing_then_created_then_updated(): void
    {
        $this->getJson('/api/nutrition/profile')->assertNotFound();

        $this->putJson('/api/nutrition/profile', $this->profile())
            ->assertCreated()
            ->assertJsonPath('data.birth_date', '1981-06-01')
            ->assertJsonPath('data.goal', 'recomposition');

        $this->putJson('/api/nutrition/profile', ['goal' => 'prise'] + $this->profile())
            ->assertOk()
            ->assertJsonPath('data.goal', 'prise');

        $this->assertSame(1, $this->user->nutritionProfile()->count());
    }

    public function test_profile_is_for_adults_only(): void
    {
        $this->putJson('/api/nutrition/profile', ['birth_date' => now()->subYears(15)->toDateString()] + $this->profile())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('birth_date');
    }

    public function test_search_needs_every_word_and_puts_favorites_first(): void
    {
        $rawRice = Food::create(['ciqual_code' => '9100', 'name' => 'Riz blanc, cru', 'kcal' => 350, 'protein_g' => 7, 'carbs_g' => 78, 'fat_g' => 0.6]);
        User::factory()->create()->foods()->create(['name' => 'Riz au lait maison', 'kcal' => 120, 'protein_g' => 3, 'carbs_g' => 20, 'fat_g' => 3]);   // autre compte : caché
        $this->user->favoriteFoods()->attach($this->rice->id);

        $this->getJson('/api/foods?q=riz')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Riz blanc, cuit')     // favori en tête
            ->assertJsonPath('data.0.is_favorite', true)
            ->assertJsonPath('data.1.id', $rawRice->id);

        $this->getJson('/api/foods?q=riz cru')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $rawRice->id);
        $this->getJson('/api/foods?q=r')->assertUnprocessable();
    }

    public function test_custom_food_and_favorites(): void
    {
        $id = $this->postJson('/api/foods', ['name' => 'Whey vanille', 'kcal' => 380, 'protein_g' => 78, 'carbs_g' => 6, 'fat_g' => 5])
            ->assertCreated()
            ->assertJsonPath('data.is_custom', true)
            ->json('data.id');

        $this->postJson("/api/foods/{$id}/favorite")->assertNoContent();
        $this->postJson("/api/foods/{$id}/favorite")->assertNoContent();   // deux fois : pas de doublon
        $this->getJson('/api/foods/favorites')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Whey vanille');

        $this->deleteJson("/api/foods/{$id}/favorite")->assertNoContent();
        $this->getJson('/api/foods/favorites')->assertJsonCount(0, 'data');

        $other = User::factory()->create()->foods()->create(['name' => 'Secret', 'kcal' => 1, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0]);
        $this->postJson("/api/foods/{$other->id}/favorite")->assertNotFound();
    }

    public function test_meal_entry_is_added_once_corrected_and_deleted(): void
    {
        $entry = ['eaten_on' => '2026-12-16', 'meal' => 'dejeuner', 'food_id' => $this->rice->id, 'quantity_g' => 200, 'client_id' => '6f1c2f9e-8a43-4c55-9d0b-0d1e2f3a4b5c'];

        $id = $this->postJson('/api/meals', $entry)
            ->assertCreated()
            ->assertJsonPath('data.food.name', 'Riz blanc, cuit')
            ->assertJsonPath('data.kcal', 260)
            ->json('data.id');
        $this->postJson('/api/meals', $entry)->assertOk()->assertJsonPath('data.id', $id);   // envoi rejoué : pas de doublon
        $this->assertSame(1, $this->user->mealEntries()->count());

        $this->putJson("/api/meals/{$id}", ['meal' => 'diner', 'quantity_g' => 150])
            ->assertOk()
            ->assertJsonPath('data.meal', 'diner')
            ->assertJsonPath('data.kcal', 195);

        $this->getJson('/api/foods/recent')->assertJsonPath('data.0.id', $this->rice->id);

        $this->deleteJson("/api/meals/{$id}")->assertNoContent();
        $this->assertSame(0, $this->user->mealEntries()->count());
    }

    public function test_cannot_log_another_accounts_food_or_touch_another_accounts_entry(): void
    {
        $other = User::factory()->create();
        $secret = $other->foods()->create(['name' => 'Secret', 'kcal' => 1, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0]);

        $this->postJson('/api/meals', ['eaten_on' => '2026-12-16', 'meal' => 'diner', 'food_id' => $secret->id, 'quantity_g' => 100])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('food_id');

        $entry = $other->mealEntries()->create(['eaten_on' => '2026-12-16', 'meal' => 'diner', 'food_id' => $this->rice->id, 'quantity_g' => 100]);
        $this->putJson("/api/meals/{$entry->id}", ['meal' => 'diner', 'quantity_g' => 50])->assertForbidden();
        $this->deleteJson("/api/meals/{$entry->id}")->assertForbidden();
    }

    public function test_day_says_what_is_missing_before_profile_and_weight(): void
    {
        $this->getJson('/api/nutrition/day?date=2026-12-16')
            ->assertOk()
            ->assertJsonPath('data.missing', ['profile', 'weight'])
            ->assertJsonPath('data.target', null)
            ->assertJsonPath('data.remaining', null);
    }

    public function test_day_gives_target_meals_eaten_and_remaining(): void
    {
        $this->user->nutritionProfile()->create($this->profile());
        $this->user->bodyMeasurements()->create(['measured_on' => '2026-12-10', 'weight_kg' => 74]);
        $workout = $this->user->programs()->create(['name' => 'PPL'])->workouts()->create(['name' => 'Poussée', 'position' => 1]);
        $this->user->workoutLogs()->create(['workout_id' => $workout->id, 'performed_on' => '2026-12-16', 'duration_seconds' => 4500, 'completion' => 100]);
        $this->user->mealEntries()->createMany([
            ['eaten_on' => '2026-12-16', 'meal' => 'dejeuner', 'food_id' => $this->rice->id, 'quantity_g' => 200],
            ['eaten_on' => '2026-12-16', 'meal' => 'dejeuner', 'food_id' => $this->chicken->id, 'quantity_g' => 150],
            ['eaten_on' => '2026-12-15', 'meal' => 'diner', 'food_id' => $this->rice->id, 'quantity_g' => 300],   // autre jour : ignoré
        ]);

        $this->getJson('/api/nutrition/day?date=2026-12-16')
            ->assertOk()
            ->assertJsonPath('data.missing', [])
            ->assertJsonPath('data.target.calories', 2440)
            ->assertJsonPath('data.sessions.0.kcal', 389)
            ->assertJsonCount(2, 'data.meals.dejeuner')
            ->assertJsonCount(0, 'data.meals.petit_dej')
            ->assertJsonPath('data.eaten.kcal', 440)
            ->assertJsonPath('data.eaten.protein_g', 42.5)
            ->assertJsonPath('data.remaining', ['kcal' => 2000, 'protein_g' => 91, 'carbs_g' => 254, 'fat_g' => 70]);
    }
}
