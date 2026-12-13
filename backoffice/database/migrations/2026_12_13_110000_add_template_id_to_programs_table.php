<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Modèle d'origine d'une copie personnelle : choisir à nouveau ce modèle reprend la même copie
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->foreignId('template_id')->nullable()->after('is_template')
                ->constrained('programs')->nullOnDelete();
        });

        // Copies déjà créées : elles portent le nom de leur modèle
        foreach (DB::table('programs')->where('is_template', true)->get(['id', 'name']) as $template) {
            DB::table('programs')->where('is_template', false)->where('name', $template->name)
                ->update(['template_id' => $template->id]);
        }
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('template_id');
        });
    }
};
