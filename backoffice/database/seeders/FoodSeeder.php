<?php

namespace Database\Seeders;

use App\Models\Food;
use Illuminate\Database\Seeder;

/*
 * Aliments courants (490) tirés de la table CIQUAL 2025, valeurs pour 100 g.
 * Source : « Anses. 2025. Table de composition nutritionnelle des aliments Ciqual » (Licence Ouverte).
 * Fichier : database/data/ciqual-2025-selection.csv. Colonne vide = valeur inconnue (NULL) ;
 * « traces » et « < x » de CIQUAL ont été écrits 0.
 *
 * Peut être relancé : un aliment déjà présent (même ciqual_code) est mis à jour, pas dupliqué.
 * php artisan db:seed --class=FoodSeeder
 */
class FoodSeeder extends Seeder
{
    public function run(): void
    {
        $file = fopen(database_path('data/ciqual-2025-selection.csv'), 'r');
        $columns = fgetcsv($file, escape: '');

        while (($line = fgetcsv($file, escape: '')) !== false) {
            $row = array_combine($columns, $line);
            $code = $row['ciqual_code'];
            unset($row['ciqual_code']);

            // Chaîne vide -> null (valeur inconnue), à ne pas confondre avec 0
            $values = array_map(fn ($value) => $value === '' ? null : $value, $row);

            Food::updateOrCreate(['ciqual_code' => $code], $values);
        }

        fclose($file);
    }
}
