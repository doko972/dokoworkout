<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Suivi du corps : poids et mensurations, une ligne par jour de mesure.
    // Chaque valeur est facultative : on peut ne noter que son poids.
    public function up(): void
    {
        Schema::create('body_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('measured_on');
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->decimal('waist_cm', 5, 1)->nullable();   // tour de taille
            $table->decimal('chest_cm', 5, 1)->nullable();   // poitrine
            $table->decimal('arm_cm', 5, 1)->nullable();     // bras
            $table->decimal('thigh_cm', 5, 1)->nullable();   // cuisse
            $table->timestamps();

            $table->unique(['user_id', 'measured_on']);   // une seule mesure par jour : la nouvelle remplace l'ancienne
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('body_measurements');
    }
};
