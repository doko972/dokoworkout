<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Max (charge sur 1 répétition) de chaque utilisateur, par exercice avec charge
    public function up(): void
    {
        Schema::create('user_maxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->decimal('one_rep_max_kg', 6, 2);
            $table->timestamps();

            $table->unique(['user_id', 'exercise_id']);   // un seul max par exercice
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_maxes');
    }
};
