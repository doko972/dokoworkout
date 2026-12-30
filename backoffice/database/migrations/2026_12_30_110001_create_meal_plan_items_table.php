<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Ligne d'une semaine type : un jour de la semaine, un repas, un aliment (ou une recette), des grammes
    public function up(): void
    {
        Schema::create('meal_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');   // 1 = lundi ... 7 = dimanche (norme ISO, comme Carbon)
            $table->enum('meal', ['petit_dej', 'dejeuner', 'collation', 'diner']);
            $table->foreignId('food_id')->constrained('foods')->restrictOnDelete();   // un aliment utilisé ne peut pas être supprimé
            $table->decimal('quantity_g', 6, 1);
            $table->timestamps();

            // Un aliment une seule fois par repas
            $table->unique(['meal_plan_id', 'weekday', 'meal', 'food_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_plan_items');
    }
};
