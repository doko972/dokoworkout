<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Programme suivi en ce moment (sa copie personnelle d'un modèle)
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('current_program_id')->nullable()->after('role')
                ->constrained('programs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_program_id');
        });
    }
};
