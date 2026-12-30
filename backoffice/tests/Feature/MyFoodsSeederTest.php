<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\User;
use Database\Seeders\MyFoodsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Aliments ajoutés à la main au catalogue commun, en plus de CIQUAL
class MyFoodsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_adds_common_foods_with_their_macros(): void
    {
        $this->seed(MyFoodsSeeder::class);

        $this->assertSame(16, Food::whereNull('user_id')->count());

        $weenies = Food::where('name', 'Weenies (saucisses végétales)')->firstOrFail();
        $this->assertSame(269.0, $weenies->kcal);
        $this->assertSame(31.0, $weenies->protein_g);
        $this->assertSame(3.7, $weenies->carbs_g);
        $this->assertSame(15.0, $weenies->fat_g);
        $this->assertSame('saucisse', $weenies->portion_label);
        $this->assertSame(50.0, $weenies->portion_g);
    }

    public function test_running_again_keeps_corrections_and_adds_no_duplicate(): void
    {
        $this->seed(MyFoodsSeeder::class);
        Food::where('name', 'Whey')->update(['protein_g' => 80]);

        $this->seed(MyFoodsSeeder::class);

        $this->assertSame(16, Food::count());
        $this->assertSame(80.0, Food::where('name', 'Whey')->firstOrFail()->protein_g);
    }

    public function test_personal_food_with_the_same_name_does_not_block_the_common_one(): void
    {
        $user = User::factory()->create();
        $user->foods()->create(['name' => 'Whey', 'kcal' => 400, 'protein_g' => 75, 'carbs_g' => 8, 'fat_g' => 6]);

        $this->seed(MyFoodsSeeder::class);

        $this->assertSame(400.0, $user->foods()->firstOrFail()->kcal);
        $this->assertSame(1, Food::whereNull('user_id')->where('name', 'Whey')->count());
    }
}
