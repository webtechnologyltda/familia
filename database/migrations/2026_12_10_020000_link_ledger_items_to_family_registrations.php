<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lancamento_items', function (Blueprint $table): void {
            $table->foreignId('campista_id')->nullable()->constrained('campistas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lancamento_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('campista_id');
        });
    }
};
