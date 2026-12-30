<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\MealPlanItem;
use App\Models\User;
use Database\Seeders\FoodSeeder;
use Database\Seeders\MyFoodsSeeder;
use Database\Seeders\MyMealPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Menu hebdomadaire du PDF, enregistré comme semaine type du compte choisi (admin par défaut)
class MyMealPlanSeederTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([FoodSeeder::class, MyFoodsSeeder::class]);
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => 'admin'])->save();
    }

    private function seedPlanFor(User $user): void
    {
        $this->artisan('db:seed', ['--class' => MyMealPlanSeeder::class])
            ->expectsQuestion('E-mail du compte qui suivra ce menu', $user->email)
            ->assertSuccessful()
            ->run();
    }

    public function test_every_day_is_close_to_the_calories_of_the_plan(): void
    {
        $this->seedPlanFor($this->admin);

        $kcal = $this->admin->mealPlans()->firstOrFail()->items()->with('food')->get()
            ->groupBy('weekday')
            ->map(fn ($items) => $items->sum(fn (MealPlanItem $item) => $item->food->nutrientsFor($item->quantity_g)['kcal']));

        // Totaux annoncés par le PDF ; le jeudi est le plus éloigné
        foreach ([1 => 2700, 2 => 2650, 3 => 2450, 4 => 2650, 5 => 2550, 6 => 2700, 7 => 2650] as $weekday => $expected) {
            $this->assertEqualsWithDelta($expected, $kcal[$weekday], 220, "Jour $weekday");
        }
    }

    public function test_the_quantities_match_the_shopping_list(): void
    {
        $this->seedPlanFor($this->admin);

        $total = fn (string $name) => (float) $this->admin->mealPlans()->firstOrFail()->items()
            ->whereRelation('food', 'name', $name)->sum('quantity_g');

        $this->assertSame(900.0, $total('Tofu nature Soy'));
        $this->assertSame(280.0, $total('Haché végétal blé-pois'));
        $this->assertSame(300.0, $total('Weenies (saucisses végétales)'));
        $this->assertSame(510.0, $total('Riz thaï ou basmati, cru'));
        $this->assertSame(300.0, $total('Spaghetti complets, crus'));
        $this->assertSame(600.0, $total('Sauce tomate Combino'));
        $this->assertSame(1750.0, $total('Pomme de terre, sans peau, crue'));
        $this->assertSame(110.0, $total('Coulommiers'));
    }

    public function test_running_again_or_with_existing_recipes_creates_no_duplicate(): void
    {
        $recipe = $this->admin->foods()->create(['name' => 'Doko Pancake', 'portion_label' => 'pancake']);
        $recipe->ingredients()->sync([Food::where('name', 'Oeuf cru')->value('id') => ['quantity_g' => 150]]);
        $recipe->recalculate();

        $this->seedPlanFor($this->admin);
        $lines = MealPlanItem::count();
        $this->seedPlanFor($this->admin);

        $this->assertSame($lines, MealPlanItem::count());
        $this->assertSame(2, $this->admin->recipes()->count());
        $this->assertSame(7, MealPlanItem::where('food_id', $recipe->id)->where('quantity_g', 150)->count());
    }

    public function test_the_plan_can_be_saved_for_another_account(): void
    {
        $user = User::factory()->create();
        $this->seedPlanFor($this->admin);

        $this->seedPlanFor($user);

        // Chaque compte a sa semaine, avec ses propres recettes
        $this->assertSame(1, $this->admin->mealPlans()->count());
        $this->assertSame(116, $user->mealPlans()->firstOrFail()->items()->count());
        $this->assertSame(2, $user->recipes()->count());
        $this->assertSame(0, $user->mealPlans()->first()->items()->whereRelation('food', 'user_id', $this->admin->id)->count());
    }
}
