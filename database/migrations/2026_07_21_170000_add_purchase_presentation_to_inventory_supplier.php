<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventario_item_proveedor', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_item_proveedor', 'cantidad_presentacion')) {
                $table->decimal('cantidad_presentacion', 12, 4)->nullable()->after('unidad_compra');
            }

            if (! Schema::hasColumn('inventario_item_proveedor', 'unidad_presentacion')) {
                $table->string('unidad_presentacion', 40)->nullable()->after('cantidad_presentacion');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventario_item_proveedor', function (Blueprint $table) {
            if (Schema::hasColumn('inventario_item_proveedor', 'unidad_presentacion')) {
                $table->dropColumn('unidad_presentacion');
            }

            if (Schema::hasColumn('inventario_item_proveedor', 'cantidad_presentacion')) {
                $table->dropColumn('cantidad_presentacion');
            }
        });
    }
};
