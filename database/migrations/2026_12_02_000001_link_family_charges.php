<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->nullableMorphs('registration');
            $table->unique(['registration_type', 'registration_id']);
        });
    }

    public function down(): void
    {
        Schema::table('lancamentos', function (Blueprint $table) {
            $table->dropUnique(['registration_type', 'registration_id']);
            $table->dropMorphs('registration');
        });
    }
};
