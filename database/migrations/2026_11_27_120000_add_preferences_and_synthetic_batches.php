<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->json('preferencias')->nullable());
        Schema::create('ecosuma_lotes_sinteticos', function (Blueprint $table): void {
            $table->string('clave')->primary();
            $table->json('resumen')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecosuma_lotes_sinteticos');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('preferencias'));
    }
};
