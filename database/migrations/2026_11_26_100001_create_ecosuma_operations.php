<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reciclajes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('centro_id')->constrained('centros_acopio')->restrictOnDelete();
            $table->foreignId('material_id')->constrained('materiales')->restrictOnDelete();
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('gramos');
            $table->unsignedInteger('tasa_por_kg');
            $table->unsignedBigInteger('puntos')->default(0);
            $table->enum('estado', ['Pendiente', 'Validado', 'Rechazado'])->default('Pendiente');
            $table->timestamp('resuelto_en')->nullable();
            $table->timestamps();
            $table->index(['centro_id', 'estado']);
        });
        Schema::create('canjes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('beneficio_id')->constrained('beneficios')->restrictOnDelete();
            $table->unsignedInteger('puntos');
            $table->uuid('solicitud');
            $table->unique(['usuario_id', 'solicitud']);
            $table->timestamps();
        });
        Schema::create('movimientos_ecopuntos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reciclaje_id')->nullable()->unique()->constrained('reciclajes')->restrictOnDelete();
            $table->foreignId('canje_id')->nullable()->unique()->constrained('canjes')->restrictOnDelete();
            $table->bigInteger('puntos');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_ecopuntos');
        Schema::dropIfExists('canjes');
        Schema::dropIfExists('reciclajes');
    }
};
