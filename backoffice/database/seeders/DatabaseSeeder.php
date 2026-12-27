<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    // Lancé par : php artisan db:seed (ou php artisan migrate:fresh --seed)
    // L'ordre compte : le programme a besoin du compte admin et du catalogue.
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            CatalogSeeder::class,
            ProgramSeeder::class,
            FoodSeeder::class,
            MyFoodsSeeder::class,
        ]);
    }
}
