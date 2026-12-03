<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->foreignId('cobranca_de')->nullable()->constrained('lancamentos')->restrictOnDelete();
            $table->uuid('lote_pagamento')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cobranca_de');
            $table->dropColumn('lote_pagamento');
        });
    }
};
