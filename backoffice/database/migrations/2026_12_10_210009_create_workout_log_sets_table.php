<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Historique : séries réalisées pendant une séance
    public function up(): void
    {
        Schema::create('workout_log_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_log_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('set_number');       // 1re, 2e série...
            $table->unsignedSmallInteger('reps_done');       // répétitions ou secondes faites
            $table->decimal('load_kg', 6, 2)->nullable();    // vide au poids du corps
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_log_sets');
    }
};
