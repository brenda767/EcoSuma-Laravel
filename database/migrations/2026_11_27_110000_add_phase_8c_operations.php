<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('numeracion_ciudadana', fn (Blueprint $table) => $table->id());
        Schema::table('users', fn (Blueprint $table) => $table->string('codigo_ciudadano', 24)->nullable()->unique());
        DB::table('users')->where('rol', 'CIUDADANO')->select('id')->chunkById(500, function ($ciudadanos): void {
            foreach ($ciudadanos as $ciudadano) {
                DB::table('users')->where('id', $ciudadano->id)->update(['codigo_ciudadano' => sprintf('ECO-%06d', $ciudadano->id)]);
            }
        });
        if ($ultimo = DB::table('users')->max('id')) {
            DB::table('numeracion_ciudadana')->insert(['id' => $ultimo]);
        }
        Schema::create('entregas_lote', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operador_id')->constrained('users');
            $table->foreignId('centro_id')->constrained('centros_acopio');
            $table->uuid('solicitud');
            $table->string('huella', 64);
            $table->unique(['operador_id', 'solicitud']);
        });
        Schema::table('reciclajes', function (Blueprint $table): void {
            $table->foreignId('lote_id')->nullable()->constrained('entregas_lote');
            $table->string('motivo_rechazo', 300)->nullable();
        });
        Schema::create('ecosuma_eventos', function (Blueprint $table): void {
            $table->string('clave', 145)->primary();
            $table->string('tipo', 60);
            $table->json('datos');
            $table->timestamp('created_at');
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }
};
