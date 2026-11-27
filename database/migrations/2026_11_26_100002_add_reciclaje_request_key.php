<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reciclajes', function (Blueprint $table): void {
            $table->uuid('solicitud')->nullable();
            $table->unique(['registrado_por', 'solicitud']);
        });
    }

    public function down(): void
    {
        Schema::table('reciclajes', function (Blueprint $table): void {
            $table->dropUnique(['registrado_por', 'solicitud']);
            $table->dropColumn('solicitud');
        });
    }
};
