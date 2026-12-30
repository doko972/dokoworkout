<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Recettes : une recette est un aliment perso (recipe_id) composé d'autres aliments (food_id).
    // Table pivot entre foods et foods, sans modèle, comme food_favorites.
    public function up(): void
    {
        Schema::create('food_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained('foods')->cascadeOnDelete();
            $table->foreignId('food_id')->constrained('foods')->restrictOnDelete();   // un ingrédient utilisé ne peut pas être supprimé
            $table->decimal('quantity_g', 6, 1);
            $table->timestamps();

            $table->unique(['recipe_id', 'food_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_ingredients');
    }
};
