<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Échelle de niveaux d'un skill, chacun avec son objectif à atteindre
    public function up(): void
    {
        Schema::create('skill_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');            // 1, 2, 3...
            $table->string('name');                          // ex. Traction australienne
            $table->unsignedTinyInteger('target_sets');      // séries à réussir
            $table->unsignedSmallInteger('target_value');    // répétitions ou secondes par série
            $table->timestamps();

            $table->unique(['skill_id', 'level']);           // un seul niveau 2 par skill
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_levels');
    }
};
