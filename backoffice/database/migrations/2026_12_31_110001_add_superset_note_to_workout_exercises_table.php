<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workout_exercises', function (Blueprint $table) {
            $table->boolean('per_side')->default(false)->after('reps');              // « 10 / côté »
            $table->boolean('superset_with_next')->default(false)->after('rest_seconds'); // enchaîné avec le suivant, sans repos
            $table->string('note', 500)->nullable()->after('superset_with_next');     // consigne affichée pendant la séance
        });
    }

    public function down(): void
    {
        Schema::table('workout_exercises', function (Blueprint $table) {
            $table->dropColumn(['per_side', 'superset_with_next', 'note']);
        });
    }
};
