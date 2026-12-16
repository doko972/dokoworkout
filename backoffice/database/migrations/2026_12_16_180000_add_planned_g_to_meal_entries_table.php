<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Repas prévus : planned_g = quantité prévue (null si ajouté sans prévision),
    // quantity_g = quantité réellement mangée (null = pas encore confirmée, 0 = pas mangé).
    // Les lignes existantes gardent leur quantité : elles restent « mangées ».
    public function up(): void
    {
        Schema::table('meal_entries', function (Blueprint $table) {
            $table->decimal('quantity_g', 6, 1)->nullable()->change();
            $table->decimal('planned_g', 6, 1)->nullable()->after('quantity_g');
        });
    }

    public function down(): void
    {
        Schema::table('meal_entries', function (Blueprint $table) {
            $table->dropColumn('planned_g');
        });
    }
};
