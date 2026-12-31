<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Cardio proposé à la fin de la séance : clé de CardioCoach::PROTOCOLS, vide = aucun
    public function up(): void
    {
        Schema::table('workouts', function (Blueprint $table) {
            $table->string('cardio', 20)->nullable()->after('met');
        });
    }

    public function down(): void
    {
        Schema::table('workouts', function (Blueprint $table) {
            $table->dropColumn('cardio');
        });
    }
};
