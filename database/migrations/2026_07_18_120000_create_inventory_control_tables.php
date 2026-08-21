<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventario_items', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_items', 'stock_maximo')) {
                $table->decimal('stock_maximo', 12, 2)->default(0)->after('stock_minimo');
            }

            if (! Schema::hasColumn('inventario_items', 'ultima_compra_at')) {
                $table->timestamp('ultima_compra_at')->nullable()->after('ubicacion')->index();
            }

            if (! Schema::hasColumn('inventario_items', 'ultima_salida_at')) {
                $table->timestamp('ultima_salida_at')->nullable()->after('ultima_compra_at')->index();
            }

            if (! Schema::hasColumn('inventario_items', 'ultima_merma_at')) {
                $table->timestamp('ultima_merma_at')->nullable()->after('ultima_salida_at')->index();
            }
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE inventario_items MODIFY stock_actual DECIMAL(12,4) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE inventario_items MODIFY stock_minimo DECIMAL(12,4) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE inventario_items MODIFY stock_maximo DECIMAL(12,4) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE inventario_items MODIFY costo_unitario DECIMAL(12,4) NULL');
        }

        Schema::create('producto_recetas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('inventario_item_id')->constrained('inventario_items')->restrictOnDelete();
            $table->decimal('cantidad', 12, 4);
            $table->string('unidad_medida', 40)->nullable();
            $table->decimal('merma_porcentaje', 5, 2)->default(0);
            $table->text('notas')->nullable();
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();

            $table->unique(['producto_id', 'inventario_item_id'], 'producto_receta_item_unico');
        });

        Schema::create('inventario_compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_restaurante_id')->nullable()->constrained('proveedores_restaurante')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('folio', 50)->unique();
            $table->string('factura', 80)->nullable()->index();
            $table->enum('estado', ['REGISTRADA', 'CANCELADA'])->default('REGISTRADA')->index();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->date('comprado_at')->index();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('inventario_compra_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_compra_id')->constrained('inventario_compras')->cascadeOnDelete();
            $table->foreignId('inventario_item_id')->constrained('inventario_items')->restrictOnDelete();
            $table->decimal('cantidad', 12, 4);
            $table->decimal('costo_unitario', 12, 4)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->string('lote', 80)->nullable()->index();
            $table->date('fecha_caducidad')->nullable()->index();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['inventario_item_id', 'fecha_caducidad'], 'compra_detalle_item_caducidad_idx');
        });

        Schema::create('inventario_mermas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_item_id')->constrained('inventario_items')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('cantidad', 12, 4);
            $table->decimal('costo_unitario', 12, 4)->default(0);
            $table->decimal('importe', 12, 2)->default(0);
            $table->string('motivo', 100)->index();
            $table->text('descripcion')->nullable();
            $table->timestamp('registrada_at')->index();
            $table->timestamps();
        });

        Schema::create('inventario_conteos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('folio', 50)->unique();
            $table->enum('estado', ['APLICADO', 'CANCELADO'])->default('APLICADO')->index();
            $table->timestamp('contado_at')->index();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('inventario_conteo_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_conteo_id')->constrained('inventario_conteos')->cascadeOnDelete();
            $table->foreignId('inventario_item_id')->constrained('inventario_items')->restrictOnDelete();
            $table->decimal('stock_sistema', 12, 4);
            $table->decimal('stock_fisico', 12, 4);
            $table->decimal('diferencia', 12, 4);
            $table->decimal('costo_unitario', 12, 4)->default(0);
            $table->decimal('importe_diferencia', 12, 2)->default(0);
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('inventario_movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_item_id')->constrained('inventario_items')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('orden_id')->nullable()->constrained('ordenes')->nullOnDelete();
            $table->foreignId('orden_detalle_id')->nullable()->constrained('orden_detalles')->nullOnDelete();
            $table->foreignId('proveedor_restaurante_id')->nullable()->constrained('proveedores_restaurante')->nullOnDelete();
            $table->foreignId('inventario_compra_id')->nullable()->constrained('inventario_compras')->nullOnDelete();
            $table->foreignId('inventario_merma_id')->nullable()->constrained('inventario_mermas')->nullOnDelete();
            $table->foreignId('inventario_conteo_id')->nullable()->constrained('inventario_conteos')->nullOnDelete();
            $table->string('tipo', 40)->index();
            $table->string('referencia', 80)->nullable()->index();
            $table->string('concepto', 180);
            $table->decimal('cantidad', 12, 4);
            $table->decimal('stock_antes', 12, 4);
            $table->decimal('stock_despues', 12, 4);
            $table->decimal('costo_unitario', 12, 4)->default(0);
            $table->decimal('importe', 12, 2)->default(0);
            $table->json('metadata')->nullable();
            $table->timestamp('movido_at')->index();
            $table->timestamps();

            $table->index(['inventario_item_id', 'movido_at'], 'movimiento_item_fecha_idx');
            $table->index(['orden_detalle_id', 'tipo'], 'movimiento_detalle_tipo_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_movimientos');
        Schema::dropIfExists('inventario_conteo_detalles');
        Schema::dropIfExists('inventario_conteos');
        Schema::dropIfExists('inventario_mermas');
        Schema::dropIfExists('inventario_compra_detalles');
        Schema::dropIfExists('inventario_compras');
        Schema::dropIfExists('producto_recetas');

        Schema::table('inventario_items', function (Blueprint $table) {
            $table->dropColumn([
                'stock_maximo',
                'ultima_compra_at',
                'ultima_salida_at',
                'ultima_merma_at',
            ]);
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE inventario_items MODIFY stock_actual DECIMAL(12,2) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE inventario_items MODIFY stock_minimo DECIMAL(12,2) NOT NULL DEFAULT 0');
            DB::statement('ALTER TABLE inventario_items MODIFY costo_unitario DECIMAL(12,2) NULL');
        }
    }
};
