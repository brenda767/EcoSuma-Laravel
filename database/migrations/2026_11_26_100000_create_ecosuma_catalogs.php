<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centros_acopio', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('direccion');
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 10, 7)->nullable();
            $table->string('horario')->default('');
            $table->string('telefono')->default('');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        Schema::create('materiales', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre')->unique();
            $table->string('categoria');
            $table->unsignedInteger('puntos_por_kg');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('rol', ['CIUDADANO', 'ACOPIO', 'ADMINISTRADOR'])->default('CIUDADANO')->index();
            $table->foreignId('centro_id')->nullable()->constrained('centros_acopio')->restrictOnDelete();
            $table->boolean('activo')->default(true);
        });
        Schema::create('beneficios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre')->unique();
            $table->text('descripcion');
            $table->unsignedInteger('puntos');
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficios');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('centro_id');
            $table->dropColumn(['rol', 'activo']);
        });
        Schema::dropIfExists('materiales');
        Schema::dropIfExists('centros_acopio');
    }
};
