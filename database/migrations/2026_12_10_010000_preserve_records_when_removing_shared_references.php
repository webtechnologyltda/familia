<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array REFERENCES = [
        ['campistas', 'tribo_id', 'tribos', 'no action'],
        ['campistas', 'user_id', 'users', 'no action'],
        ['lancamentos', 'user_id', 'users', 'no action'],
        ['lancamentos', 'categoria_lancamento_id', 'categorias_lancamento', 'restrict'],
        ['lancamento_items', 'categoria_lancamento_id', 'categorias_lancamento', 'restrict'],
    ];

    public function up(): void
    {
        $this->updateReferences(true);
    }

    public function down(): void
    {
        $this->updateReferences(false);
    }

    private function updateReferences(bool $nullOnDelete): void
    {
        foreach (self::REFERENCES as [$source, $column, $target, $previousAction]) {
            Schema::table($source, function (Blueprint $table) use ($column, $target, $previousAction, $nullOnDelete): void {
                $table->dropForeign([$column]);
                $table->foreign($column)->references('id')->on($target)->onDelete($nullOnDelete ? 'set null' : $previousAction);
            });
        }
    }
};
