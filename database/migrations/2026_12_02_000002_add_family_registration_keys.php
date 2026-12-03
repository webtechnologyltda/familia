<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['campistas', 'equipe_trabalho'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->uuid('submission_key')->nullable()->unique();
            });
        }
        Schema::table('campistas', fn (Blueprint $table) => $table->uuid('invitation_key')->nullable());
    }

    public function down(): void
    {
        Schema::table('campistas', fn (Blueprint $table) => $table->dropColumn('invitation_key'));
        foreach (['campistas', 'equipe_trabalho'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['submission_key']);
                $table->dropColumn('submission_key');
            });
        }
    }
};
