<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Programme modèle (Reprise, Sèche, Volume) : créé par un admin, copié par chaque utilisateur qui le choisit
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->boolean('is_template')->default(false)->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn('is_template');
        });
    }
};
