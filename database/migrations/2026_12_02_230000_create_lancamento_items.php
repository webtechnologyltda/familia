<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lancamento_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lancamento_id')->constrained()->cascadeOnDelete();
            $table->foreignId('categoria_lancamento_id')->nullable()->constrained('categorias_lancamento')->restrictOnDelete();
            $table->string('nome');
            $table->unsignedBigInteger('valor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lancamento_items');
    }
};
