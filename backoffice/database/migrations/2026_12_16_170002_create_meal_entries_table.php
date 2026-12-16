<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Journal des repas : une ligne = un aliment mangé, avec sa quantité.
    // Les calories et macros ne sont pas stockées : quantité x valeurs pour 100 g de l'aliment.
    public function up(): void
    {
        Schema::create('meal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('eaten_on');
            $table->enum('meal', ['petit_dej', 'dejeuner', 'collation', 'diner']);
            $table->foreignId('food_id')->constrained('foods')->restrictOnDelete();   // un aliment du journal ne peut pas être supprimé
            $table->decimal('quantity_g', 6, 1);
            $table->uuid('client_id')->nullable();   // pour le futur mode hors ligne (pas de doublon si l'envoi est rejoué)
            $table->timestamps();

            $table->index(['user_id', 'eaten_on']);
            $table->unique(['user_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_entries');
    }
};
