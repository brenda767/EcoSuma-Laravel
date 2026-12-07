<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materiales', function (Blueprint $table): void {
            $table->string('nombre_normalizado', 180)->nullable()->unique();
            $table->text('descripcion')->nullable();
            $table->string('imagen')->nullable();
            $table->boolean('puntos_pendientes')->default(false);
        });
        Schema::table('centro_materiales', function (Blueprint $table): void {
            $table->boolean('manejo_autorizado')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('centro_materiales', fn (Blueprint $table) => $table->dropColumn('manejo_autorizado'));
        Schema::table('materiales', function (Blueprint $table): void {
            $table->dropUnique(['nombre_normalizado']);
            $table->dropColumn(['nombre_normalizado', 'descripcion', 'imagen', 'puntos_pendientes']);
        });
    }
};
