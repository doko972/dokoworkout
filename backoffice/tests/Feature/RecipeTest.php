<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\User;
use Database\Seeders\FoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Recettes : aliments perso composés d'autres aliments, valeurs calculées
class RecipeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoodSeeder::class);
        $this->user = User::factory()->create();
    }

    private function pancake(): array
    {
        return ['name' => 'Doko Pancake', 'portion_label' => 'pancake', 'ingredients' => [
            ['food' => 'Oeuf cru', 'quantity_g' => 200],
            ['food' => 'Banane, chair sans peau, crue', 'quantity_g' => 60],
            ['food' => "Flocons d'avoine", 'quantity_g' => 30],
            ['food' => '', 'quantity_g' => ''],   // ligne vide : ignorée
        ]];
    }

    private function createPancake(): Food
    {
        $this->actingAs($this->user)->post('/recipes', $this->pancake())->assertSessionHasNoErrors()->assertRedirect('/recipes');

        return $this->user->recipes()->firstOrFail();
    }

    public function test_the_values_are_computed_from_the_ingredients(): void
    {
        $recipe = $this->createPancake();

        // 280 + 52,56 + 110,7 = 443,26 kcal pour 290 g
        $this->assertSame(290.0, $recipe->portion_g);
        $this->assertEqualsWithDelta(152.9, $recipe->kcal, 0.1);
        $this->assertEqualsWithDelta(10.14, $recipe->protein_g, 0.01);
        $this->assertCount(3, $recipe->ingredients);
        $this->get('/recipes')->assertOk()->assertSee('Doko Pancake')->assertSee('443');
        $this->get("/recipes/{$recipe->id}/edit")->assertOk();
    }

    public function test_updating_the_recipe_or_an_ingredient_recomputes_it(): void
    {
        $recipe = $this->createPancake();

        $this->put("/recipes/{$recipe->id}", ['ingredients' => [['food' => 'Oeuf cru', 'quantity_g' => 100]]] + $this->pancake())
            ->assertSessionHasNoErrors();
        $this->assertSame(140.0, $recipe->fresh()->kcal);
        $this->assertSame(100.0, $recipe->fresh()->portion_g);

        Food::where('name', 'Oeuf cru')->firstOrFail()->update(['kcal' => 150]);
        $this->assertSame(150.0, $recipe->fresh()->kcal);
    }

    public function test_an_unknown_food_or_another_recipe_is_refused(): void
    {
        $this->createPancake();

        foreach (['Licorne', 'Doko Pancake (perso)'] as $name) {
            $this->post('/recipes', ['ingredients' => [['food' => $name, 'quantity_g' => 100]]] + $this->pancake())
                ->assertSessionHasErrors('ingredients.0.food');
        }
        $this->post('/recipes', ['ingredients' => []] + $this->pancake())->assertSessionHasErrors('ingredients');
        $this->assertSame(1, $this->user->recipes()->count());
    }

    public function test_a_personal_food_is_not_confused_with_the_common_one(): void
    {
        $own = $this->user->foods()->create(['name' => 'Oeuf cru', 'kcal' => 1, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0]);

        $this->assertFalse($this->createPancake()->ingredients->contains($own));
    }

    public function test_another_account_cannot_open_change_or_delete_it(): void
    {
        $recipe = $this->createPancake();
        $this->actingAs(User::factory()->create());

        $this->get("/recipes/{$recipe->id}/edit")->assertNotFound();
        $this->put("/recipes/{$recipe->id}", $this->pancake())->assertNotFound();
        $this->delete("/recipes/{$recipe->id}")->assertNotFound();
    }

    public function test_the_app_finds_the_recipe_but_cannot_overwrite_its_values(): void
    {
        $recipe = $this->createPancake();

        $this->actingAs($this->user, 'sanctum');
        $this->getJson('/api/foods?q=pancake')->assertOk()->assertJsonPath('data.0.portion_g', 290);
        $this->putJson("/api/foods/{$recipe->id}", ['name' => 'X', 'kcal' => 1, 'protein_g' => 1, 'carbs_g' => 1, 'fat_g' => 1])
            ->assertStatus(422);
    }

    public function test_a_recipe_in_the_journal_cannot_be_deleted(): void
    {
        $recipe = $this->createPancake();
        $entry = $this->user->mealEntries()->create(['eaten_on' => today(), 'meal' => 'petit_dej', 'food_id' => $recipe->id, 'quantity_g' => 290]);

        $this->delete("/recipes/{$recipe->id}")->assertSessionHas('error');
        $entry->delete();
        $this->delete("/recipes/{$recipe->id}")->assertSessionHas('success');
        $this->assertDatabaseCount('food_ingredients', 0);
    }
}
