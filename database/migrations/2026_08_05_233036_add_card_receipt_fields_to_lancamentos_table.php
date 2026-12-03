<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lancamentos', function (Blueprint $table): void {
            $table->unsignedSmallInteger('quantidade_parcelas_cartao')->nullable()->after('forma_pagamento');
            $table->string('regra_recebimento_cartao', 32)->nullable()->after('quantidade_parcelas_cartao');
            $table->string('contagem_dias_cartao', 24)->nullable()->after('regra_recebimento_cartao');
            $table->unsignedSmallInteger('primeiro_repasse_dias_cartao')->nullable()->after('contagem_dias_cartao');
            $table->unsignedSmallInteger('intervalo_repasses_dias_cartao')->nullable()->after('primeiro_repasse_dias_cartao');
            $table->string('modo_conciliacao_cartao', 16)->nullable()->after('intervalo_repasses_dias_cartao');
            $table->boolean('cartao_revisao_pendente')->default(false)->index()->after('modo_conciliacao_cartao');
            $table->timestamp('cartao_revisado_em')->nullable()->after('cartao_revisao_pendente');
            $table->foreignId('cartao_revisado_por')->nullable()->after('cartao_revisado_em')->constrained('users')->nullOnDelete();
        });

        DB::table('lancamentos')
            ->where('forma_pagamento', 3)
            ->update(['cartao_revisao_pendente' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lancamentos', function (Blueprint $table): void {
            $table->dropForeign(['cartao_revisado_por']);
            $table->dropColumn([
                'quantidade_parcelas_cartao',
                'regra_recebimento_cartao',
                'contagem_dias_cartao',
                'primeiro_repasse_dias_cartao',
                'intervalo_repasses_dias_cartao',
                'modo_conciliacao_cartao',
                'cartao_revisao_pendente',
                'cartao_revisado_em',
                'cartao_revisado_por',
            ]);
        });
    }
};
