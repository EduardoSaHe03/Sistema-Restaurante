<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orden_detalles', function (Blueprint $table) {
            if (! Schema::hasColumn('orden_detalles', 'inventario_receta_snapshot')) {
                $table->json('inventario_receta_snapshot')->nullable()->after('inventario_descontado_at');
            }
        });

        Schema::table('modificador_opciones', function (Blueprint $table) {
            if (! Schema::hasColumn('modificador_opciones', 'inventario_item_id')) {
                $table->foreignId('inventario_item_id')
                    ->nullable()
                    ->after('precio_delta')
                    ->constrained('inventario_items')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('modificador_opciones', 'inventario_delta')) {
                $table->decimal('inventario_delta', 12, 4)->default(0)->after('inventario_item_id');
            }

            if (! Schema::hasColumn('modificador_opciones', 'unidad_medida')) {
                $table->string('unidad_medida', 40)->nullable()->after('inventario_delta');
            }

            if (! Schema::hasColumn('modificador_opciones', 'afecta_inventario')) {
                $table->boolean('afecta_inventario')->default(false)->after('unidad_medida')->index();
            }
        });

        Schema::table('inventario_compra_detalles', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_compra_detalles', 'cantidad_compra')) {
                $table->decimal('cantidad_compra', 12, 4)->nullable()->after('inventario_item_id');
            }

            if (! Schema::hasColumn('inventario_compra_detalles', 'unidad_compra')) {
                $table->string('unidad_compra', 60)->nullable()->after('cantidad_compra');
            }

            if (! Schema::hasColumn('inventario_compra_detalles', 'cantidad_presentacion')) {
                $table->decimal('cantidad_presentacion', 12, 4)->nullable()->after('unidad_compra');
            }

            if (! Schema::hasColumn('inventario_compra_detalles', 'unidad_presentacion')) {
                $table->string('unidad_presentacion', 40)->nullable()->after('cantidad_presentacion');
            }

            if (! Schema::hasColumn('inventario_compra_detalles', 'cantidad_stock')) {
                $table->decimal('cantidad_stock', 12, 4)->nullable()->after('unidad_presentacion');
            }
        });

        Schema::table('configuracion_restaurante', function (Blueprint $table) {
            if (! Schema::hasColumn('configuracion_restaurante', 'bloquear_stock_negativo')) {
                $table->boolean('bloquear_stock_negativo')->default(false)->after('minutos_alerta_orden');
            }
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_restaurante', function (Blueprint $table) {
            if (Schema::hasColumn('configuracion_restaurante', 'bloquear_stock_negativo')) {
                $table->dropColumn('bloquear_stock_negativo');
            }
        });

        Schema::table('inventario_compra_detalles', function (Blueprint $table) {
            foreach (['cantidad_stock', 'unidad_presentacion', 'cantidad_presentacion', 'unidad_compra', 'cantidad_compra'] as $column) {
                if (Schema::hasColumn('inventario_compra_detalles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('modificador_opciones', function (Blueprint $table) {
            foreach (['afecta_inventario', 'unidad_medida', 'inventario_delta'] as $column) {
                if (Schema::hasColumn('modificador_opciones', $column)) {
                    $table->dropColumn($column);
                }
            }

            if (Schema::hasColumn('modificador_opciones', 'inventario_item_id')) {
                $table->dropConstrainedForeignId('inventario_item_id');
            }
        });

        Schema::table('orden_detalles', function (Blueprint $table) {
            if (Schema::hasColumn('orden_detalles', 'inventario_receta_snapshot')) {
                $table->dropColumn('inventario_receta_snapshot');
            }
        });
    }
};
