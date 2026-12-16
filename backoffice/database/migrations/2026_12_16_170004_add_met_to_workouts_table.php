<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // MET de la séance : sert à estimer les calories dépensées avec la durée du chrono.
    // 5.0 = musculation / street workout, temps de repos compris.
    public function up(): void
    {
        Schema::table('workouts', function (Blueprint $table) {
            $table->decimal('met', 3, 1)->default(5.0)->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('workouts', function (Blueprint $table) {
            $table->dropColumn('met');
        });
    }
};
