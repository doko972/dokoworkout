<?php

namespace Database\Seeders;

use App\Models\Food;
use Illuminate\Database\Seeder;

/*
 * Aliments de ma liste absents de la sélection CIQUAL (FoodSeeder), valeurs pour 100 g.
 * Déjà fournis par CIQUAL, donc pas repris ici : œufs, truite, légumes, légumineuses, riz, pain...
 *
 * Sources : CIQUAL (Anses), sinon étiquettes relevées sur Open Food Facts.
 * « À vérifier » = produit exact inconnu, valeurs d'un produit proche : à corriger avec l'étiquette.
 *
 * Peut être relancé : un aliment commun du même nom est laissé tel quel,
 * les corrections faites dans le back-office ne sont donc pas écrasées.
 * php artisan db:seed --class=MyFoodsSeeder
 */
class MyFoodsSeeder extends Seeder
{
    private const COLUMNS = ['name', 'food_group', 'kcal', 'protein_g', 'carbs_g', 'sugars_g', 'fat_g', 'fiber_g', 'salt_g', 'portion_label', 'portion_g'];

    // null = valeur inconnue ou pas de portion, à ne pas confondre avec 0
    private const FOODS = [
        // Protéines
        ['Tofu nature Soy', 'ingrédients pour végétariens', 145, 14, 1, 0.8, 9, 2.5, 0.01, null, null],
        ['Haché végétal blé-pois', 'ingrédients pour végétariens', 191, 18, 9.9, 0.9, 7.8, 4.4, 1.1, null, null],   // À vérifier : Sojasun
        ['Préparation végétale U', 'ingrédients pour végétariens', 107, 21, 1.4, 0.5, 0.5, 7.2, 0.75, null, null],   // À vérifier : haché végétal de soja U
        ['Weenies (saucisses végétales)', 'charcuteries et alternatives végétales', 269, 31, 3.7, 0.5, 15, 3.8, 1.67, 'saucisse', 50],   // Wheaty
        ['Tranches de lentilles corail', 'charcuteries et alternatives végétales', 143, 8.1, 11, 0.5, 6.5, 3.8, 1.8, 'tranche', 30],   // Fleury Michon

        // Féculents, fruits : CIQUAL 9871 (pâtes au blé complet, cuites) et 13997 (énergie calculée : 4/4/9/2)
        ['Spaghetti complets, cuits', 'pâtes, riz et céréales', 179, 7.35, 31.3, 0.94, 1.4, 5.1, 0.055, null, null],
        // Plan de la semaine, en poids sec. Spaghetti : table CIQUAL 2013. Crème de riz, à vérifier : Nutrimuscle
        ['Spaghetti complets, crus', 'pâtes, riz et céréales', 353, 11.8, 67.6, 1.8, 2.2, 6.1, 0.01, null, null],
        ['Crème de riz, poudre', 'pâtes, riz et céréales', 364, 7.36, 74.2, 3.1, 3.26, 3.55, 0.01, null, null],
        ['Fruits rouges, crus (framboises, fraises, groseilles, cassis)', 'fruits', 45.5, 1, 7, 6.99, 0.5, 4.5, 0.01, null, null],

        // Épicerie : CIQUAL 11025 et 11081 pour la cannelle et les épices
        ['Sauce tomate Combino', 'sauces', 59, 1.4, 5.1, 5.1, 2.9, null, 0.79, null, null],   // À vérifier : version napolitaine
        ['Cannelle, poudre', 'condiments', 243, 3.99, 27.5, 2.17, 1.24, 53.1, 0.025, null, null],
        ['Épices (moyenne)', 'condiments', 327, 12.6, 37.8, 2.09, 7.85, 27.7, 0.059, null, null],

        // Compléments, dose de 30 g. À vérifier : whey vanille Auchan, caséine micellaire Myprotein
        ['Whey', 'compléments alimentaires', 374, 73, 9.3, 9.1, 4.2, 3.3, 1.6, 'dose', 30],
        ['Caséine', 'compléments alimentaires', 350, 82, 4.7, 4.6, 1.2, 0, 0.6, 'dose', 30],
        ['Créatine', 'compléments alimentaires', 0, 0, 0, 0, 0, 0, 0, 'dose', 5],   // étiquetée à 0, comme la plupart des marques

        // Boissons : CIQUAL 18066
        ['Eau du robinet', 'boissons sans alcool', 0, 0, 0, 0, 0, 0, 0.0076, 'verre', 200],
    ];

    public function run(): void
    {
        foreach (self::FOODS as $values) {
            $food = array_combine(self::COLUMNS, $values);

            // Aliments communs seulement : l'aliment perso d'un compte peut porter le même nom
            Food::whereNull('user_id')->firstOrCreate(['name' => $food['name']], $food);
        }
    }
}
