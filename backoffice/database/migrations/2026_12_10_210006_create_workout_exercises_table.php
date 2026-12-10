<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lignes d'une séance : l'objectif en cours de chaque exercice
    public function up(): void
    {
        Schema::create('workout_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_id')->constrained()->cascadeOnDelete();
            // Un exercice utilisé dans une séance ne peut pas être supprimé
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('position');         // ordre dans la séance

            // Vides pour un exercice au poids du corps (objectif = niveau du skill)
            $table->unsignedTinyInteger('sets')->nullable();
            $table->unsignedSmallInteger('reps')->nullable();
            $table->decimal('load_kg', 6, 2)->nullable();    // mise à jour par la progression

            $table->unsignedSmallInteger('rest_seconds');    // temps de repos entre les séries
            $table->enum('increment_type', ['kg', 'percent'])->nullable();
            $table->decimal('increment_value', 6, 2)->nullable(); // ex. 2 (kg) ou 2.5 (%)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_exercises');
    }
};
