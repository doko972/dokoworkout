<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Profil nutrition : une seule ligne par compte.
    // Le poids n'est pas ici : il vient de body_measurements (Mon corps).
    public function up(): void
    {
        Schema::create('nutrition_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('birth_date');                       // l'âge se recalcule tout seul
            $table->enum('sex', ['homme', 'femme']);          // sexe physiologique (formule du métabolisme)
            $table->unsignedSmallInteger('height_cm');
            $table->enum('activity_level', ['sedentaire', 'legere', 'active', 'tres_active']);   // activité hors sport
            $table->enum('goal', ['perte', 'recomposition', 'maintien', 'prise']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_profiles');
    }
};
