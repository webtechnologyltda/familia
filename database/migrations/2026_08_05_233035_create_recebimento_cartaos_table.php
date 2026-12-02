<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recebimentos_cartao', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lancamento_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('numero_repasse');
            $table->unsignedSmallInteger('total_repasses');
            $table->unsignedBigInteger('valor');
            $table->date('previsto_em');
            $table->timestamp('recebido_em')->nullable();
            $table->string('status', 32);
            $table->string('modo_conciliacao', 16);
            $table->foreignId('conciliado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('observacao')->nullable();
            $table->timestamps();

            $table->unique(['lancamento_id', 'numero_repasse']);
            $table->index(['status', 'previsto_em']);
            $table->index('recebido_em');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recebimentos_cartao');
    }
};
