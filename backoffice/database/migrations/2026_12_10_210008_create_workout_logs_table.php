<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Historique : séances réalisées
    public function up(): void
    {
        Schema::create('workout_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Une séance qui a un historique ne peut pas être supprimée
            $table->foreignId('workout_id')->constrained()->restrictOnDelete();
            $table->date('performed_on');
            $table->unsignedInteger('duration_seconds');
            $table->unsignedTinyInteger('completion');       // réussite en %, de 0 à 100
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_logs');
    }
};
