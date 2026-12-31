<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Liste de courses : repas prévus additionnés, recettes détaillées, rayons
class ShoppingListTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Food $rice;

    private Food $egg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-30 10:00');   // un mercredi

        $this->rice = Food::create(['name' => 'Riz cru', 'food_group' => 'pâtes, riz et céréales', 'kcal' => 350]);
        $this->egg = Food::create(['name' => 'Œuf', 'food_group' => 'oeufs', 'kcal' => 140, 'portion_label' => 'œuf', 'portion_g' => 50]);
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    private function plan(Food $food, string $date, ?float $planned, ?float $eaten = null)
    {
        return $this->user->mealEntries()->create(['eaten_on' => $date, 'meal' => 'dejeuner', 'food_id' => $food->id, 'planned_g' => $planned, 'quantity_g' => $eaten]);
    }

    // [rayon => [aliment => quantité]]
    private function shopping(string $date = '2026-12-30'): array
    {
        return collect($this->getJson("/api/nutrition/shopping?date=$date")->assertOk()->json('data.aisles'))
            ->mapWithKeys(fn ($aisle) => [$aisle['name'] => array_column($aisle['items'], 'quantity', 'name')])->all();
    }

    public function test_planned_quantities_of_the_week_are_added_up(): void
    {
        $this->plan($this->rice, '2026-12-28', 600, 580);   // déjà mangé : reste compté, à la quantité prévue
        $line = $this->plan($this->rice, '2027-01-03', 650);
        $this->plan($this->rice, '2027-01-04', 100);        // semaine suivante
        $this->plan($this->rice, '2026-12-30', null, 90);   // mangé sans être prévu
        $this->plan($this->egg, '2026-12-31', 120);

        $this->assertSame(['Protéines' => ['Œuf' => '120 g (3 × œuf)'], 'Féculents' => ['Riz cru' => '1,25 kg']], $this->shopping());
        $this->assertSame(['Féculents' => ['Riz cru' => '100 g']], $this->shopping('2027-01-05'));

        $line->update(['planned_g' => 200]);
        $this->assertSame('800 g', $this->shopping()['Féculents']['Riz cru']);
    }

    public function test_a_recipe_is_split_into_its_ingredients(): void
    {
        $water = Food::create(['name' => 'Eau du robinet', 'food_group' => 'boissons sans alcool', 'kcal' => 0]);
        $honey = Food::create(['name' => 'Miel', 'food_group' => 'sucres, miels et assimilés', 'kcal' => 320]);
        $recipe = Food::create(['name' => 'Galette', 'kcal' => 0]);
        $recipe->ingredients()->attach([
            $this->egg->id => ['quantity_g' => 100], $this->rice->id => ['quantity_g' => 50],
            $honey->id => ['quantity_g' => 10], $water->id => ['quantity_g' => 40],
        ]);
        $this->plan($recipe, '2026-12-31', 400);   // deux fois la recette
        $this->plan($this->rice, '2026-12-31', 30);

        $this->assertSame([
            'Protéines' => ['Œuf' => '200 g (4 × œuf)'],
            'Féculents' => ['Riz cru' => '130 g'],
            'Épicerie et divers' => ['Miel' => '20 g'],
        ], $this->shopping());
    }

    public function test_the_backoffice_shows_only_my_list(): void
    {
        $this->plan($this->rice, '2026-12-31', 350);
        $this->actingAs($this->user, 'web')->get('/shopping-list')->assertOk()->assertSee('Riz cru')->assertSee('350 g');
        $this->get('/shopping-list?week=2027-01-04')->assertOk()->assertSee('Aucun repas prévu');

        $this->actingAs(User::factory()->create(), 'web')->get('/shopping-list')->assertOk()->assertDontSee('Riz cru');
    }
}
