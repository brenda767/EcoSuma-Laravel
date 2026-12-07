<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centro_materiales', function (Blueprint $table): void {
            $table->foreignId('centro_id')->constrained('centros_acopio')->restrictOnDelete();
            $table->foreignId('material_id')->constrained('materiales')->restrictOnDelete();
            $table->primary(['centro_id', 'material_id']);
            $table->boolean('aceptado')->default(true);
        });

        // Hasta ahora todos los centros activos podían registrar cualquier material activo.
        DB::table('centro_materiales')->insertUsing(
            ['centro_id', 'material_id'],
            DB::table('centros_acopio')->crossJoin('materiales')
                ->where('centros_acopio.activo', true)->where('materiales.activo', true)
                ->select('centros_acopio.id', 'materiales.id'),
        );

        Schema::table('materiales', function (Blueprint $table): void {
            $table->enum('unidad', ['kg', 'pieza'])->default('kg');
            $table->unsignedInteger('puntos_por_pieza')->nullable();
        });
        Schema::table('reciclajes', function (Blueprint $table): void {
            $table->enum('unidad', ['kg', 'pieza'])->default('kg');
            $table->unsignedInteger('piezas')->nullable();
            $table->unsignedInteger('tasa_por_pieza')->nullable();
        });
        Schema::table('canjes', function (Blueprint $table): void {
            $table->foreignId('centro_id')->nullable()->constrained('centros_acopio')->restrictOnDelete();
            $table->foreignId('operador_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unique(['operador_id', 'solicitud']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('La reversión de esta migración perdería datos de centros, operadores y unidades.');
    }
};
