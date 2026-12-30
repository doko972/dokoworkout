<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\MealPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Semaine type : menus d'une semaine, sans date
class MealPlanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private MealPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        Food::create(['name' => 'Riz cru', 'kcal' => 350, 'protein_g' => 7, 'carbs_g' => 78, 'fat_g' => 0.6]);
        Food::create(['name' => 'Tofu', 'kcal' => 145, 'protein_g' => 14, 'carbs_g' => 1, 'fat_g' => 9]);
        $this->user = User::factory()->create();
        $this->plan = $this->user->mealPlans()->create(['name' => 'Ma semaine']);
        $this->actingAs($this->user);
    }

    private function saveDay(int $weekday, array $lines)
    {
        return $this->put("/meal-plans/{$this->plan->id}/days/{$weekday}", ['lines' => $lines]);
    }

    public function test_a_plan_is_created_then_opened(): void
    {
        $this->post('/meal-plans', ['name' => 'Été'])->assertSessionHasNoErrors();
        $plan = $this->user->mealPlans()->where('name', 'Été')->firstOrFail();

        $this->get('/meal-plans')->assertOk()->assertSee('Été');
        $this->get("/meal-plans/{$plan->id}/edit")->assertOk()->assertSee('Rien de prévu.');
    }

    public function test_a_day_is_saved_replaced_and_totalled(): void
    {
        $this->saveDay(1, [
            ['meal' => 'dejeuner', 'food' => 'Riz cru', 'quantity_g' => 100],
            ['meal' => 'diner', 'food' => 'Tofu', 'quantity_g' => 200],
            ['meal' => 'diner', 'food' => '', 'quantity_g' => ''],   // ligne vide : ignorée
        ])->assertSessionHasNoErrors()->assertRedirect("/meal-plans/{$this->plan->id}/edit");
        $this->saveDay(2, [['meal' => 'diner', 'food' => 'Tofu', 'quantity_g' => 50]]);

        $this->assertSame(3, $this->plan->items()->count());
        $this->get("/meal-plans/{$this->plan->id}/edit")->assertSee('640 kcal')->assertSee('protéines 35 g');
        $this->get("/meal-plans/{$this->plan->id}/days/1")->assertOk();

        // Enregistrer à nouveau remplace le lundi, sans toucher au mardi
        $this->saveDay(1, []);
        $this->assertSame([2], $this->plan->items()->pluck('weekday')->all());
    }

    public function test_a_recipe_can_be_used_in_a_day(): void
    {
        $this->post('/recipes', ['name' => 'Bol', 'portion_label' => 'bol', 'ingredients' => [['food' => 'Riz cru', 'quantity_g' => 50]]]);

        $this->saveDay(3, [['meal' => 'collation', 'food' => 'Bol (perso)', 'quantity_g' => 50]])->assertSessionHasNoErrors();
    }

    public function test_bad_lines_are_refused(): void
    {
        $riz = ['meal' => 'diner', 'food' => 'Riz cru', 'quantity_g' => 80];

        $this->saveDay(1, [['food' => 'Licorne'] + $riz])->assertSessionHasErrors('lines.0.food');
        $this->saveDay(1, [['meal' => 'gouter'] + $riz])->assertSessionHasErrors('lines.0.meal');
        $this->saveDay(1, [$riz, $riz])->assertSessionHasErrors('lines');
        $this->saveDay(8, [$riz])->assertNotFound();
        $this->assertSame(0, $this->plan->items()->count());
    }

    public function test_another_account_has_no_access(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get("/meal-plans/{$this->plan->id}/edit")->assertNotFound();
        $this->put("/meal-plans/{$this->plan->id}", ['name' => 'X'])->assertNotFound();
        $this->saveDay(1, [])->assertNotFound();
        $this->delete("/meal-plans/{$this->plan->id}")->assertNotFound();
    }

    public function test_deleting_the_plan_deletes_its_lines(): void
    {
        $this->saveDay(1, [['meal' => 'diner', 'food' => 'Tofu', 'quantity_g' => 50]]);

        $this->delete("/meal-plans/{$this->plan->id}")->assertRedirect('/meal-plans');
        $this->assertDatabaseCount('meal_plan_items', 0);
    }
}
