<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Portion d'un aliment (« œuf » = 50 g) : l'app propose de compter en portions plutôt qu'en grammes.
    // Les deux sont vides pour un aliment sans portion naturelle (riz, pâtes...).
    public function up(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->string('portion_label', 40)->nullable()->after('salt_g');
            $table->decimal('portion_g', 6, 1)->nullable()->after('portion_label');
        });
    }

    public function down(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->dropColumn(['portion_label', 'portion_g']);
        });
    }
};
