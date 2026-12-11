<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Image facultative (chemin dans storage/app/public) sur les 4 tables illustrées dans l'app
return new class extends Migration
{
    private const TABLES = ['exercises', 'skills', 'workouts', 'programs'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('image_path')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('image_path');
            });
        }
    }
};
