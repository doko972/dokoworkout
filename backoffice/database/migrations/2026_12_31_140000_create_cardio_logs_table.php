<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Historique cardio : protocoles du coach tapis réalisés
    public function up(): void
    {
        Schema::create('cardio_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id')->nullable();           // créé par le téléphone : jamais de doublon après une coupure
            $table->string('protocol', 20);                  // clé de CardioCoach::PROTOCOLS
            $table->date('performed_on');
            $table->unsignedInteger('duration_seconds');
            $table->timestamps();

            $table->unique(['user_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cardio_logs');
    }
};
