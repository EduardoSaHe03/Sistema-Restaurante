<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventario_unidades')) {
            Schema::create('inventario_unidades', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre', 80);
                $table->string('abreviatura', 20);
                $table->enum('dimension', ['PESO', 'VOLUMEN', 'CONTEO']);
                $table->decimal('factor_base', 14, 6)->default(1);
                $table->boolean('es_base')->default(false)->index();
                $table->boolean('activa')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('inventario_categorias')) {
            Schema::create('inventario_categorias', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100)->unique();
                $table->string('descripcion', 255)->nullable();
                $table->boolean('activa')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('inventario_ubicaciones')) {
            Schema::create('inventario_ubicaciones', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100)->unique();
                $table->enum('tipo', ['ALMACEN', 'COCINA', 'BARRA', 'GENERAL'])->default('GENERAL')->index();
                $table->string('descripcion', 255)->nullable();
                $table->boolean('activa')->default(true)->index();
                $table->timestamps();
            });
        }

        Schema::table('inventario_items', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_items', 'inventario_categoria_id')) {
                $table->foreignId('inventario_categoria_id')
                    ->nullable()
                    ->after('nombre')
                    ->constrained('inventario_categorias')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('inventario_items', 'unidad_base_id')) {
                $table->foreignId('unidad_base_id')
                    ->nullable()
                    ->after('categoria')
                    ->constrained('inventario_unidades')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('inventario_items', 'unidad_compra_preferida_id')) {
                $table->foreignId('unidad_compra_preferida_id')
                    ->nullable()
                    ->after('unidad_base_id')
                    ->constrained('inventario_unidades')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('inventario_items', 'inventario_ubicacion_id')) {
                $table->foreignId('inventario_ubicacion_id')
                    ->nullable()
                    ->after('ubicacion')
                    ->constrained('inventario_ubicaciones')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('inventario_items', 'stock_reservado')) {
                $table->decimal('stock_reservado', 12, 4)->default(0)->after('stock_actual');
            }

            if (! Schema::hasColumn('inventario_items', 'ultimo_costo_unitario')) {
                $table->decimal('ultimo_costo_unitario', 12, 4)->nullable()->after('costo_unitario');
            }

            if (! Schema::hasColumn('inventario_items', 'merma_normal_porcentaje')) {
                $table->decimal('merma_normal_porcentaje', 5, 2)->default(0)->after('stock_maximo');
            }

            if (! Schema::hasColumn('inventario_items', 'dias_caducidad')) {
                $table->unsignedSmallInteger('dias_caducidad')->nullable()->after('merma_normal_porcentaje');
            }

            if (! Schema::hasColumn('inventario_items', 'permite_fraccion')) {
                $table->boolean('permite_fraccion')->default(true)->after('dias_caducidad');
            }
        });

        Schema::table('inventario_compras', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_compras', 'inventario_ubicacion_id')) {
                $table->foreignId('inventario_ubicacion_id')
                    ->nullable()
                    ->after('proveedor_restaurante_id')
                    ->constrained('inventario_ubicaciones')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('inventario_compras', 'forma_pago')) {
                $table->string('forma_pago', 40)->nullable()->after('factura');
            }

            if (! Schema::hasColumn('inventario_compras', 'recibido_at')) {
                $table->timestamp('recibido_at')->nullable()->after('comprado_at');
            }

            if (! Schema::hasColumn('inventario_compras', 'impuestos')) {
                $table->decimal('impuestos', 12, 2)->default(0)->after('subtotal');
            }

            if (! Schema::hasColumn('inventario_compras', 'descuentos')) {
                $table->decimal('descuentos', 12, 2)->default(0)->after('impuestos');
            }
        });

        Schema::table('inventario_movimientos', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_movimientos', 'inventario_ubicacion_id')) {
                $table->foreignId('inventario_ubicacion_id')
                    ->nullable()
                    ->after('inventario_item_id')
                    ->constrained('inventario_ubicaciones')
                    ->nullOnDelete();
            }
        });

        if (! Schema::hasTable('inventario_aliases')) {
            Schema::create('inventario_aliases', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inventario_item_id')->constrained('inventario_items')->cascadeOnDelete();
                $table->foreignId('proveedor_restaurante_id')->nullable()->constrained('proveedores_restaurante')->nullOnDelete();
                $table->string('alias', 140);
                $table->unsignedSmallInteger('prioridad')->default(50);
                $table->boolean('activo')->default(true)->index();
                $table->timestamps();

                $table->unique(['inventario_item_id', 'alias', 'proveedor_restaurante_id'], 'inventario_alias_unico');
                $table->index('alias');
            });
        }

        if (! Schema::hasTable('inventario_lotes')) {
            Schema::create('inventario_lotes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inventario_item_id')->constrained('inventario_items')->restrictOnDelete();
                $table->foreignId('inventario_compra_detalle_id')->nullable()->constrained('inventario_compra_detalles')->nullOnDelete();
                $table->foreignId('inventario_ubicacion_id')->nullable()->constrained('inventario_ubicaciones')->nullOnDelete();
                $table->string('lote', 80)->nullable()->index();
                $table->decimal('cantidad_recibida', 12, 4);
                $table->decimal('cantidad_restante', 12, 4);
                $table->decimal('costo_unitario', 12, 4)->default(0);
                $table->date('fecha_caducidad')->nullable()->index();
                $table->enum('estado', ['ACTIVO', 'AGOTADO', 'CANCELADO'])->default('ACTIVO')->index();
                $table->timestamps();

                $table->index(['inventario_item_id', 'estado', 'fecha_caducidad'], 'inventario_lote_item_estado_cad_idx');
            });
        }

        if (! Schema::hasTable('inventario_reservas')) {
            Schema::create('inventario_reservas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('orden_detalle_id')->nullable()->constrained('orden_detalles')->cascadeOnDelete();
                $table->foreignId('inventario_item_id')->constrained('inventario_items')->restrictOnDelete();
                $table->foreignId('inventario_ubicacion_id')->nullable()->constrained('inventario_ubicaciones')->nullOnDelete();
                $table->decimal('cantidad', 12, 4);
                $table->enum('estado', ['ACTIVA', 'CONSUMIDA', 'LIBERADA', 'CANCELADA'])->default('ACTIVA')->index();
                $table->timestamp('reservada_at')->nullable();
                $table->timestamp('consumida_at')->nullable();
                $table->timestamp('liberada_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['inventario_item_id', 'estado'], 'inventario_reserva_item_estado_idx');
                $table->index(['orden_detalle_id', 'estado'], 'inventario_reserva_detalle_estado_idx');
            });
        }

        $this->seedCatalogos();
        $this->backfillItems();
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_reservas');
        Schema::dropIfExists('inventario_lotes');
        Schema::dropIfExists('inventario_aliases');

        Schema::table('inventario_compras', function (Blueprint $table) {
            foreach (['descuentos', 'impuestos', 'recibido_at', 'forma_pago'] as $column) {
                if (Schema::hasColumn('inventario_compras', $column)) {
                    $table->dropColumn($column);
                }
            }

            if (Schema::hasColumn('inventario_compras', 'inventario_ubicacion_id')) {
                $table->dropConstrainedForeignId('inventario_ubicacion_id');
            }
        });

        Schema::table('inventario_movimientos', function (Blueprint $table) {
            if (Schema::hasColumn('inventario_movimientos', 'inventario_ubicacion_id')) {
                $table->dropConstrainedForeignId('inventario_ubicacion_id');
            }
        });

        Schema::table('inventario_items', function (Blueprint $table) {
            foreach ([
                'permite_fraccion',
                'dias_caducidad',
                'merma_normal_porcentaje',
                'ultimo_costo_unitario',
                'stock_reservado',
            ] as $column) {
                if (Schema::hasColumn('inventario_items', $column)) {
                    $table->dropColumn($column);
                }
            }

            foreach ([
                'inventario_ubicacion_id',
                'unidad_compra_preferida_id',
                'unidad_base_id',
                'inventario_categoria_id',
            ] as $column) {
                if (Schema::hasColumn('inventario_items', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }
        });

        Schema::dropIfExists('inventario_ubicaciones');
        Schema::dropIfExists('inventario_categorias');
        Schema::dropIfExists('inventario_unidades');
    }

    private function seedCatalogos(): void
    {
        $now = now();

        foreach ([
            ['codigo' => 'gramos', 'nombre' => 'Gramo', 'abreviatura' => 'g', 'dimension' => 'PESO', 'factor_base' => 1, 'es_base' => true],
            ['codigo' => 'kilogramos', 'nombre' => 'Kilogramo', 'abreviatura' => 'kg', 'dimension' => 'PESO', 'factor_base' => 1000, 'es_base' => false],
            ['codigo' => 'mililitros', 'nombre' => 'Mililitro', 'abreviatura' => 'ml', 'dimension' => 'VOLUMEN', 'factor_base' => 1, 'es_base' => true],
            ['codigo' => 'litros', 'nombre' => 'Litro', 'abreviatura' => 'l', 'dimension' => 'VOLUMEN', 'factor_base' => 1000, 'es_base' => false],
            ['codigo' => 'piezas', 'nombre' => 'Pieza', 'abreviatura' => 'pz', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => true],
            ['codigo' => 'paquetes', 'nombre' => 'Paquete', 'abreviatura' => 'paq', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => false],
            ['codigo' => 'cajas', 'nombre' => 'Caja', 'abreviatura' => 'cja', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => false],
            ['codigo' => 'botellas', 'nombre' => 'Botella', 'abreviatura' => 'bot', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => false],
            ['codigo' => 'latas', 'nombre' => 'Lata', 'abreviatura' => 'lata', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => false],
            ['codigo' => 'bolsas', 'nombre' => 'Bolsa', 'abreviatura' => 'bolsa', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => false],
            ['codigo' => 'porciones', 'nombre' => 'Porcion', 'abreviatura' => 'porc', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => false],
            ['codigo' => 'onzas', 'nombre' => 'Onza', 'abreviatura' => 'oz', 'dimension' => 'PESO', 'factor_base' => 28.3495, 'es_base' => false],
        ] as $unidad) {
            DB::table('inventario_unidades')->updateOrInsert(
                ['codigo' => $unidad['codigo']],
                $unidad + ['activa' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        foreach (['CARNES', 'MARISCOS', 'VERDURAS', 'FRUTAS', 'LACTEOS', 'ABARROTES', 'BEBIDAS', 'CERVEZAS', 'VINOS', 'LICORES', 'DESECHABLES', 'LIMPIEZA', 'SALSAS', 'CONGELADOS', 'GENERAL'] as $categoria) {
            DB::table('inventario_categorias')->updateOrInsert(
                ['nombre' => $categoria],
                ['descripcion' => null, 'activa' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        foreach ([
            ['nombre' => 'Almacen principal', 'tipo' => 'ALMACEN'],
            ['nombre' => 'Cocina', 'tipo' => 'COCINA'],
            ['nombre' => 'Barra', 'tipo' => 'BARRA'],
        ] as $ubicacion) {
            DB::table('inventario_ubicaciones')->updateOrInsert(
                ['nombre' => $ubicacion['nombre']],
                $ubicacion + ['descripcion' => null, 'activa' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    private function backfillItems(): void
    {
        $categoriaIds = DB::table('inventario_categorias')->pluck('id', 'nombre');
        $unidadIds = DB::table('inventario_unidades')->pluck('id', 'codigo');
        $ubicacionIds = DB::table('inventario_ubicaciones')->pluck('id', 'nombre');
        $ubicacionDefault = $ubicacionIds['Almacen principal'] ?? null;

        DB::table('inventario_items')
            ->orderBy('id')
            ->select(['id', 'categoria', 'unidad_medida', 'ubicacion', 'costo_unitario'])
            ->each(function ($item) use ($categoriaIds, $unidadIds, $ubicacionIds, $ubicacionDefault): void {
                $categoria = strtoupper((string) ($item->categoria ?: 'GENERAL'));
                $unidad = $this->normalizarUnidad((string) ($item->unidad_medida ?: 'piezas'));
                $ubicacion = trim((string) ($item->ubicacion ?: ''));

                DB::table('inventario_items')
                    ->where('id', $item->id)
                    ->update([
                        'inventario_categoria_id' => $categoriaIds[$categoria] ?? $categoriaIds['GENERAL'] ?? null,
                        'unidad_base_id' => $unidadIds[$unidad] ?? null,
                        'unidad_compra_preferida_id' => $unidadIds[$unidad] ?? null,
                        'inventario_ubicacion_id' => $ubicacion !== '' ? ($ubicacionIds[$ubicacion] ?? $ubicacionDefault) : $ubicacionDefault,
                        'ultimo_costo_unitario' => $item->costo_unitario,
                        'updated_at' => now(),
                    ]);
            });
    }

    private function normalizarUnidad(string $unidad): string
    {
        return match (strtolower(trim($unidad))) {
            'kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos' => 'kilogramos',
            'g', 'gr', 'gramo', 'gramos' => 'gramos',
            'l', 'lt', 'lts', 'litro', 'litros' => 'litros',
            'ml', 'mililitro', 'mililitros' => 'mililitros',
            'oz', 'onza', 'onzas' => 'onzas',
            'pz', 'pza', 'pieza', 'piezas', 'unidad', 'unidades' => 'piezas',
            'caja', 'cajas' => 'cajas',
            'paquete', 'paquetes' => 'paquetes',
            'botella', 'botellas' => 'botellas',
            'lata', 'latas' => 'latas',
            'bolsa', 'bolsas' => 'bolsas',
            'porcion', 'porciones' => 'porciones',
            default => strtolower(trim($unidad)),
        };
    }
};
