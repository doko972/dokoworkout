<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Charge de départ = max de l'utilisateur × ce pourcentage (ex. 75 pour 75 %)
    public function up(): void
    {
        Schema::table('workout_exercises', function (Blueprint $table) {
            $table->decimal('percent_of_max', 5, 2)->nullable()->after('load_kg');
        });
    }

    public function down(): void
    {
        Schema::table('workout_exercises', function (Blueprint $table) {
            $table->dropColumn('percent_of_max');
        });
    }
};
