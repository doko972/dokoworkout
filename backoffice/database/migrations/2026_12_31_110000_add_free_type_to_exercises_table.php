<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Troisième type d'exercice : « libre » (élastique, gainage, step-up...), sans charge ni échelle de niveaux.
    // measure : son objectif se compte en répétitions ou en secondes.
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->enum('type', ['charge', 'poids_du_corps', 'libre'])->change();
            $table->enum('measure', ['reps', 'seconds'])->default('reps')->after('type');
        });
    }

    // Retour arrière : échoue s'il reste des exercices « libre » (à changer de type avant)
    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn('measure');
            $table->enum('type', ['charge', 'poids_du_corps'])->change();
        });
    }
};
