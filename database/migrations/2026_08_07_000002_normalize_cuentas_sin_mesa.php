<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Las cuentas creadas desde "Abrir una cuenta" usan folio CTA-*.
        // Versiones anteriores las marcaban como PARA_LLEVAR, mezclándolas
        // con Servicio rápido. Las normalizamos como consumo en restaurante
        // sin mesa física (mesa virtual).
        DB::table('ordenes')
            ->whereNull('mesa_id')
            ->where('tipo_servicio', 'PARA_LLEVAR')
            ->where('folio', 'like', 'CTA-%')
            ->update(['tipo_servicio' => 'COMER_EN_RESTAURANTE']);
    }

    public function down(): void
    {
        DB::table('ordenes')
            ->whereNull('mesa_id')
            ->where('tipo_servicio', 'COMER_EN_RESTAURANTE')
            ->where('folio', 'like', 'CTA-%')
            ->update(['tipo_servicio' => 'PARA_LLEVAR']);
    }
};
