<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Niveau actuel de chaque utilisateur sur chaque skill
    public function up(): void
    {
        Schema::create('user_skill_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('current_level');
            $table->timestamps();

            $table->unique(['user_id', 'skill_id']);         // un seul niveau par skill et par compte
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_skill_levels');
    }
};
