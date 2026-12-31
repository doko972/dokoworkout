<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Cycle de 6 semaines : lundi de la semaine 1. Vide = programme sans cycle.
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->date('cycle_started_on')->nullable()->after('is_template');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn('cycle_started_on');
        });
    }
};
