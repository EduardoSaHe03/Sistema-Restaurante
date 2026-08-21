<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventario_conteos')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE inventario_conteos MODIFY estado ENUM('PENDIENTE_AUTORIZACION','APLICADO','CANCELADO') NOT NULL DEFAULT 'PENDIENTE_AUTORIZACION'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('inventario_conteos')) {
            return;
        }

        DB::table('inventario_conteos')
            ->where('estado', 'PENDIENTE_AUTORIZACION')
            ->update(['estado' => 'APLICADO']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE inventario_conteos MODIFY estado ENUM('APLICADO','CANCELADO') NOT NULL DEFAULT 'APLICADO'");
        }
    }
};
