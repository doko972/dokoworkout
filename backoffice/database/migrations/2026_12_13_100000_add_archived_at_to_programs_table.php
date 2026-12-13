<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Programme archivé : caché de la liste et de l'app, son historique est gardé (null = en service)
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('is_template');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
