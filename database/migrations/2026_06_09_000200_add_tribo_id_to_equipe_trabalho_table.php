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
        if (Schema::hasColumn('equipe_trabalho', 'tribo_id')) {
            return;
        }

        Schema::table('equipe_trabalho', function (Blueprint $table): void {
            $table->foreignId('tribo_id')
                ->nullable()
                ->after('status')
                ->constrained('tribos')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('equipe_trabalho', 'tribo_id')) {
            Schema::table('equipe_trabalho', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('tribo_id');
            });
        }
    }
};
