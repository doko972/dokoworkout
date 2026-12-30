<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/*
 * Mon menu sportif hebdomadaire (PDF « Doko Nutrition »), enregistré comme semaine type
 * du compte choisi : la commande demande son e-mail (Entrée = compte admin).
 * Crée aussi les recettes Doko Pancake et Doko Bowl si elles n'existent pas encore.
 *
 * Choix faits là où le PDF ne précise pas :
 * - mélange de légumes = parts égales ; banane = 120 g, pomme = 150 g, œuf = 50 g ;
 * - fruits rouges = 100 g et chocolat noir = 10 g (liste de courses / 2 jours) ;
 * - whey 20 g et créatine 3 g avec la collation ; huile : 10 g d'olive au déjeuner, 10 g de colza au dîner.
 *
 * Peut être relancé : si la semaine existe déjà, elle est laissée telle quelle (corrections gardées).
 * Avant : FoodSeeder et MyFoodsSeeder, pour les aliments.
 * php artisan db:seed --class=MyMealPlanSeeder
 */
class MyMealPlanSeeder extends Seeder
{
    public const NAME = 'Menu sportif hebdomadaire';

    // Nom court => code CIQUAL, ou nom exact d'un aliment de MyFoodsSeeder
    private const FOODS = [
        'œuf' => '22000', 'banane' => '13005', 'avoine' => '32140', 'fromage blanc' => '19646', 'chia' => '15047',
        'riz' => '9119', 'pommes de terre' => '4008', 'pain' => '7110', 'truite' => '27009', 'poulet' => '36017',
        'courgette' => '20020', 'carotte' => '20009', 'haricots verts' => '20061', 'poireau' => '20039',
        'champignons' => '20056', 'épinards' => '20059', 'poivron' => '20041', 'pomme' => '13039',
        'coulommiers' => '12010', 'chocolat' => '31074', 'huile olive' => '17270', 'huile colza' => '17130',
        'tofu' => 'Tofu nature Soy', 'haché' => 'Haché végétal blé-pois', 'préparation U' => 'Préparation végétale U',
        'weenies' => 'Weenies (saucisses végétales)', 'spaghetti' => 'Spaghetti complets, crus',
        'crème de riz' => 'Crème de riz, poudre', 'sauce' => 'Sauce tomate Combino', 'whey' => 'Whey', 'créatine' => 'Créatine',
        'fruits rouges' => 'Fruits rouges, crus (framboises, fraises, groseilles, cassis)',
    ];

    // Recette => [nom de la portion, ingrédients en grammes]
    private const RECIPES = [
        'Doko Pancake' => ['pancake', ['œuf' => 200, 'banane' => 60, 'avoine' => 30]],
        'Doko Bowl' => ['bol', ['fromage blanc' => 250, 'crème de riz' => 50, 'chia' => 10]],
    ];

    // Jour (1 = lundi) => ce qui change d'un jour à l'autre, en grammes (poids secs ou crus).
    // Le reste (pancake, bowl, whey, créatine, huile) est ajouté à chaque jour dans run().
    private const DAYS = [
        1 => [
            'dejeuner' => ['haché' => 130, 'spaghetti' => 100, 'sauce' => 150, 'courgette' => 200, 'coulommiers' => 30],
            'collation' => ['banane' => 120],
            'diner' => ['œuf' => 100, 'tofu' => 100, 'pommes de terre' => 350, 'haricots verts' => 200],
        ],
        2 => [
            'dejeuner' => ['tofu' => 200, 'riz' => 100, 'carotte' => 125, 'courgette' => 125],
            'collation' => ['banane' => 120],
            'diner' => ['weenies' => 120, 'pommes de terre' => 350, 'poireau' => 125, 'champignons' => 125, 'coulommiers' => 30],
        ],
        3 => [
            'dejeuner' => ['truite' => 150, 'riz' => 100, 'carotte' => 125, 'haricots verts' => 125],
            'collation' => ['fruits rouges' => 100, 'chocolat' => 10],
            'diner' => ['tofu' => 150, 'œuf' => 50, 'épinards' => 100, 'champignons' => 100, 'pain' => 100],
        ],
        4 => [
            'dejeuner' => ['préparation U' => 150, 'riz' => 110, 'poivron' => 125, 'courgette' => 125],
            'collation' => ['banane' => 120],
            'diner' => ['tofu' => 200, 'pommes de terre' => 350, 'poireau' => 125, 'champignons' => 125],
        ],
        5 => [
            'dejeuner' => ['haché' => 150, 'riz' => 100, 'sauce' => 150, 'poivron' => 150, 'courgette' => 150],
            'collation' => ['pomme' => 150],
            'diner' => ['poulet' => 150, 'pommes de terre' => 350, 'poireau' => 125, 'carotte' => 125],
        ],
        6 => [
            'dejeuner' => ['weenies' => 100, 'spaghetti' => 100, 'sauce' => 150, 'champignons' => 200],
            'collation' => ['banane' => 120],
            'diner' => ['œuf' => 100, 'tofu' => 100, 'pommes de terre' => 350, 'épinards' => 125, 'haricots verts' => 125, 'coulommiers' => 30],
        ],
        7 => [
            'dejeuner' => ['weenies' => 80, 'œuf' => 50, 'riz' => 100, 'courgette' => 125, 'carotte' => 125, 'coulommiers' => 20],
            'collation' => ['fruits rouges' => 100, 'chocolat' => 10],
            'diner' => ['tofu' => 150, 'spaghetti' => 100, 'sauce' => 150, 'courgette' => 100, 'épinards' => 100],
        ],
    ];

    public function run(): void
    {
        $admin = User::where('role', 'admin')->orderBy('id')->firstOrFail();
        $email = $this->command->ask('E-mail du compte qui suivra ce menu', $admin->email);
        $user = User::where('email', $email)->first()
            ?? throw new \RuntimeException("Aucun compte avec l'e-mail « {$email} ».");

        if ($user->mealPlans()->where('name', self::NAME)->exists()) {
            $this->command->warn('« '.self::NAME." » existe déjà pour {$user->name} : rien n'est modifié.");

            return;
        }

        DB::transaction(function () use ($user) {
            $foods = collect(self::FOODS)->map(fn ($key) => $this->food($key));
            [$pancake, $bowl] = collect(self::RECIPES)
                ->map(fn ($recipe, $name) => $this->recipe($user, $name, $recipe[0], $recipe[1], $foods))->values()->all();
            $plan = $user->mealPlans()->create(['name' => self::NAME]);

            foreach (self::DAYS as $weekday => $meals) {
                $add = fn (string $meal, Food $food, float $grams) => $plan->items()->create([
                    'weekday' => $weekday, 'meal' => $meal, 'food_id' => $food->id, 'quantity_g' => $grams,
                ]);

                $add('petit_dej', $pancake, $pancake->portion_g);
                $add('collation', $bowl, $bowl->portion_g);

                $meals['dejeuner']['huile olive'] = 10;
                $meals['collation'] += ['whey' => 20, 'créatine' => 3];
                $meals['diner']['huile colza'] = 10;

                foreach ($meals as $meal => $lines) {
                    foreach ($lines as $name => $grams) {
                        $add($meal, $foods[$name], $grams);
                    }
                }
            }
        });

        $this->command->info('« '.self::NAME." » enregistré pour {$user->name}.");
    }

    // Aliment du catalogue commun ; s'il manque, l'erreur dit lequel et rien n'est enregistré
    private function food(string $key): Food
    {
        return Food::whereNull('user_id')->where(ctype_digit($key) ? 'ciqual_code' : 'name', $key)->first()
            ?? throw new \RuntimeException("Aliment « {$key} » introuvable : lance d'abord FoodSeeder et MyFoodsSeeder.");
    }

    // La recette du compte portant ce nom, ou une nouvelle
    private function recipe(User $user, string $name, string $portion, array $ingredients, Collection $foods): Food
    {
        if ($existing = $user->recipes()->where('name', $name)->first()) {
            return $existing;
        }

        $recipe = $user->foods()->create(['name' => $name, 'portion_label' => $portion]);
        $recipe->ingredients()->sync(collect($ingredients)->mapWithKeys(
            fn ($grams, $food) => [$foods[$food]->id => ['quantity_g' => $grams]]
        ));
        $recipe->recalculate();

        return $recipe;
    }
}
