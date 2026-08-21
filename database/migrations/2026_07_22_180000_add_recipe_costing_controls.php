<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producto_recetas', function (Blueprint $table) {
            if (! Schema::hasColumn('producto_recetas', 'cantidad_bruta')) {
                $table->decimal('cantidad_bruta', 12, 4)->nullable()->after('cantidad');
            }

            if (! Schema::hasColumn('producto_recetas', 'costo_unitario_snapshot')) {
                $table->decimal('costo_unitario_snapshot', 12, 4)->nullable()->after('merma_porcentaje');
            }

            if (! Schema::hasColumn('producto_recetas', 'costo_total_snapshot')) {
                $table->decimal('costo_total_snapshot', 12, 4)->nullable()->after('costo_unitario_snapshot');
            }
        });

        Schema::table('productos', function (Blueprint $table) {
            if (! Schema::hasColumn('productos', 'costo_receta_actual')) {
                $table->decimal('costo_receta_actual', 12, 4)->nullable()->after('costo_aproximado');
            }

            if (! Schema::hasColumn('productos', 'ganancia_bruta_actual')) {
                $table->decimal('ganancia_bruta_actual', 12, 4)->nullable()->after('costo_receta_actual');
            }

            if (! Schema::hasColumn('productos', 'margen_porcentaje_actual')) {
                $table->decimal('margen_porcentaje_actual', 8, 2)->nullable()->after('ganancia_bruta_actual');
            }

            if (! Schema::hasColumn('productos', 'porcentaje_costo_actual')) {
                $table->decimal('porcentaje_costo_actual', 8, 2)->nullable()->after('margen_porcentaje_actual');
            }

            if (! Schema::hasColumn('productos', 'costeado_at')) {
                $table->timestamp('costeado_at')->nullable()->after('porcentaje_costo_actual')->index();
            }
        });

        if (! Schema::hasTable('producto_costo_historial')) {
            Schema::create('producto_costo_historial', function (Blueprint $table) {
                $table->id();
                $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('precio_venta', 12, 4)->default(0);
                $table->decimal('costo_total', 12, 4)->default(0);
                $table->decimal('ganancia_bruta', 12, 4)->default(0);
                $table->decimal('margen_porcentaje', 8, 2)->default(0);
                $table->decimal('porcentaje_costo', 8, 2)->default(0);
                $table->json('detalle_calculo')->nullable();
                $table->string('motivo', 120)->nullable();
                $table->timestamp('calculado_at')->index();
                $table->timestamps();

                $table->index(['producto_id', 'calculado_at'], 'producto_costo_historial_producto_fecha_idx');
            });
        }

        Schema::table('orden_detalles', function (Blueprint $table) {
            if (! Schema::hasColumn('orden_detalles', 'costo_total_snapshot')) {
                $table->decimal('costo_total_snapshot', 12, 4)->nullable()->after('inventario_receta_snapshot');
            }

            if (! Schema::hasColumn('orden_detalles', 'ganancia_snapshot')) {
                $table->decimal('ganancia_snapshot', 12, 4)->nullable()->after('costo_total_snapshot');
            }

            if (! Schema::hasColumn('orden_detalles', 'margen_porcentaje_snapshot')) {
                $table->decimal('margen_porcentaje_snapshot', 8, 2)->nullable()->after('ganancia_snapshot');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orden_detalles', function (Blueprint $table) {
            foreach (['margen_porcentaje_snapshot', 'ganancia_snapshot', 'costo_total_snapshot'] as $column) {
                if (Schema::hasColumn('orden_detalles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('producto_costo_historial');

        Schema::table('productos', function (Blueprint $table) {
            foreach (['costeado_at', 'porcentaje_costo_actual', 'margen_porcentaje_actual', 'ganancia_bruta_actual', 'costo_receta_actual'] as $column) {
                if (Schema::hasColumn('productos', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('producto_recetas', function (Blueprint $table) {
            foreach (['costo_total_snapshot', 'costo_unitario_snapshot', 'cantidad_bruta'] as $column) {
                if (Schema::hasColumn('producto_recetas', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
