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
        Schema::create('grupo_equipe_trabalhos', function (Blueprint $table): void {
            $table->id();
            $table->string('nome');
            $table->string('image_path')->nullable();
            $table->boolean('is_equipe_externa')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::table('equipe_trabalho', function (Blueprint $table): void {
            $table
                ->foreignId('grupo_equipe_trabalho_id')
                ->nullable()
                ->after('status')
                ->constrained('grupo_equipe_trabalhos')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipe_trabalho', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('grupo_equipe_trabalho_id');
        });

        Schema::dropIfExists('grupo_equipe_trabalhos');
    }
};
