<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_setup', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('completed');
        });

        DB::table('admin_setup')->insert([
            'id' => 1,
            'completed' => DB::table('users')->exists(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_setup');
    }
};
