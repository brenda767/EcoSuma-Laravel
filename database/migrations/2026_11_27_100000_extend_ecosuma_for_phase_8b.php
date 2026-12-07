<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('public_id')->nullable()->unique();
            $table->string('colonia', 120)->nullable()->index();
            $table->json('ecopersonaje')->nullable();
        });
        DB::table('users')->select('id')->whereNull('public_id')->chunkById(250, function ($usuarios): void {
            foreach ($usuarios as $usuario) {
                DB::table('users')->where('id', $usuario->id)->update(['public_id' => (string) Str::uuid()]);
            }
        });
        Schema::table('users', fn (Blueprint $table) => $table->uuid('public_id')->nullable(false)->change());
        Schema::table('centros_acopio', function (Blueprint $table): void {
            $table->string('colonia', 120)->nullable();
            $table->string('responsable', 120)->nullable();
        });
        Schema::table('beneficios', function (Blueprint $table): void {
            $table->string('imagen')->nullable();
            $table->date('desde')->nullable();
            $table->date('hasta')->nullable();
        });
        Schema::table('canjes', fn (Blueprint $table) => $table->uuid('folio')->nullable()->unique());
        DB::table('canjes')->select('id')->whereNull('folio')->chunkById(250, function ($canjes): void {
            foreach ($canjes as $canje) {
                DB::table('canjes')->where('id', $canje->id)->update(['folio' => (string) Str::uuid()]);
            }
        });
        Schema::table('canjes', fn (Blueprint $table) => $table->uuid('folio')->nullable(false)->change());

        Schema::create('talleres', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion');
            $table->string('imagen')->nullable();
            $table->date('fecha');
            $table->string('horario');
            $table->string('ubicacion');
            $table->unsignedInteger('cupo');
            $table->string('formulario', 2048)->nullable();
            $table->enum('estado', ['Borrador', 'Publicado', 'Inactivo'])->default('Borrador')->index();
            $table->timestamps();
        });
        Schema::create('campanas', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion');
            $table->string('imagen')->nullable();
            $table->date('desde');
            $table->date('hasta');
            $table->enum('estado', ['Borrador', 'Publicado', 'Inactivo'])->default('Borrador')->index();
            $table->timestamps();
        });
        Schema::create('campana_materiales', function (Blueprint $table): void {
            $table->foreignId('campana_id')->constrained('campanas')->restrictOnDelete();
            $table->foreignId('material_id')->constrained('materiales')->restrictOnDelete();
            $table->primary(['campana_id', 'material_id']);
        });
        Schema::create('campana_centros', function (Blueprint $table): void {
            $table->foreignId('campana_id')->constrained('campanas')->restrictOnDelete();
            $table->foreignId('centro_id')->constrained('centros_acopio')->restrictOnDelete();
            $table->primary(['campana_id', 'centro_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('La reversión eliminaría identificadores y datos de la fase 8B.');
    }
};
