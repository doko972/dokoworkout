<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Exercice en pause : gardé dans la séance, mais ni proposé dans l'app ni compté
    public function up(): void
    {
        Schema::table('workout_exercises', function (Blueprint $table) {
            $table->boolean('paused')->default(false)->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('workout_exercises', function (Blueprint $table) {
            $table->dropColumn('paused');
        });
    }
};
