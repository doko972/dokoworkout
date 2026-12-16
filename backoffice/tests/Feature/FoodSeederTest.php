<?php

namespace Tests\Feature;

use App\Models\Food;
use Database\Seeders\FoodSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Import de la sélection CIQUAL : valeurs pour 100 g, pas de doublon si on relance
class FoodSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_the_selection_and_can_be_run_twice(): void
    {
        $this->seed(FoodSeeder::class);
        $this->seed(FoodSeeder::class);

        $this->assertSame(490, Food::count());
        $this->assertSame(0, Food::whereNotNull('user_id')->count());

        // Boeuf, steak haché 5% MG cru
        $steak = Food::where('ciqual_code', '6250')->first();
        $this->assertSame('Boeuf, steak haché 5% MG cru', $steak->name);
        $this->assertSame('viandes crues', $steak->food_group);
        $this->assertSame(130.0, $steak->kcal);
        $this->assertSame(21.9, $steak->protein_g);
        $this->assertSame(4.59, $steak->fat_g);

        // Portions (database/data/portions.csv)
        $egg = Food::where('ciqual_code', '22000')->first();
        $this->assertSame('œuf', $egg->portion_label);
        $this->assertSame(50.0, $egg->portion_g);
        $this->assertSame(136, Food::whereNotNull('portion_g')->count());
        $this->assertNull(Food::where('ciqual_code', '9104')->value('portion_g'));   // riz cuit : pas de portion
    }
}
