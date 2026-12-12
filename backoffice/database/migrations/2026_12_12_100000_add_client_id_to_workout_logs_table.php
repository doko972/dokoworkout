<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Identifiant créé par le téléphone pour une séance faite hors ligne :
    // si l'app l'envoie deux fois, la séance n'est enregistrée qu'une fois
    public function up(): void
    {
        Schema::table('workout_logs', function (Blueprint $table) {
            $table->uuid('client_id')->nullable()->after('workout_id');
            $table->unique(['user_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::table('workout_logs', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'client_id']);
            $table->dropColumn('client_id');
        });
    }
};
