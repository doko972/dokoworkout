<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Aliments : ceux importés de CIQUAL (ciqual_code rempli, user_id vide)
    // et les aliments perso d'un compte (user_id rempli).
    // Toutes les valeurs sont pour 100 g. NULL = valeur inconnue, à ne pas confondre avec 0.
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->string('ciqual_code', 10)->nullable()->unique();   // clé de l'import : relancer l'import met à jour
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('food_group')->nullable();
            $table->decimal('kcal', 6, 1)->nullable();
            $table->decimal('protein_g', 5, 2)->nullable();
            $table->decimal('carbs_g', 5, 2)->nullable();
            $table->decimal('sugars_g', 5, 2)->nullable();    // dont sucres
            $table->decimal('fat_g', 5, 2)->nullable();
            $table->decimal('fiber_g', 5, 2)->nullable();
            $table->decimal('salt_g', 5, 2)->nullable();
            $table->timestamps();

            $table->index('name');   // recherche par nom
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};
