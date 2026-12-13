<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Nouvelle catégorie d'exercices : Abdos (en plus de Tirage, Poussée, Jambes)
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->enum('muscle_group', ['tirage', 'poussee', 'jambes', 'abdos'])->change();
        });
    }

    // Retour arrière : échoue s'il reste des exercices "abdos" (à changer de catégorie avant)
    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->enum('muscle_group', ['tirage', 'poussee', 'jambes'])->change();
        });
    }
};
