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
        if (Schema::hasColumn('audits', 'impersonate_id')) {
            return;
        }

        Schema::table('audits', function (Blueprint $table): void {
            $table->foreignId('impersonate_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('audits', 'impersonate_id')) {
            return;
        }

        Schema::table('audits', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('impersonate_id');
        });
    }
};
