<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ordenes', 'tiempo_actual')) {
            Schema::table('ordenes', function (Blueprint $table): void {
                $table->unsignedTinyInteger('tiempo_actual')->default(1)->after('numero_personas');
            });
        }

        if (! Schema::hasColumn('orden_detalles', 'tiempo_servicio')) {
            Schema::table('orden_detalles', function (Blueprint $table): void {
                $table->unsignedTinyInteger('tiempo_servicio')->default(1)->after('estado');
            });
        }

        // Normaliza cualquier registro previo por seguridad.
        DB::table('ordenes')
            ->whereNull('tiempo_actual')
            ->update(['tiempo_actual' => 1]);

        DB::table('orden_detalles')
            ->whereNull('tiempo_servicio')
            ->update(['tiempo_servicio' => 1]);
    }

    public function down(): void
    {
        // Reparacion deliberadamente no destructiva.
        // No eliminamos columnas para no perder el historial de tiempos.
    }
};
