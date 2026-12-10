<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Catalogue commun des exercices
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('muscle_group', ['tirage', 'poussee', 'jambes']);
            $table->enum('type', ['charge', 'poids_du_corps']);
            // Exercice au poids du corps : son objectif vient du skill lié
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
