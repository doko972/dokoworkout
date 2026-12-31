<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Historique : ressenti et RIR notés pour un exercice pendant une séance (suivi seulement, aucun effet sur les charges)
    public function up(): void
    {
        Schema::create('workout_log_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_log_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->restrictOnDelete();
            $table->string('feeling', 20)->nullable();        // clé de WorkoutLogFeedback::FEELINGS
            $table->unsignedTinyInteger('rir')->nullable();   // répétitions en réserve à la dernière série, 5 = 5 ou plus
            $table->timestamps();

            $table->unique(['workout_log_id', 'exercise_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_log_feedback');
    }
};
