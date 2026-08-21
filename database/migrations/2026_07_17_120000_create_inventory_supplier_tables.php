<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventario_items', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 140);
            $table->string('categoria', 80)->default('GENERAL')->index();
            $table->string('unidad_medida', 40)->default('pieza');
            $table->decimal('stock_actual', 12, 2)->default(0);
            $table->decimal('stock_minimo', 12, 2)->default(0);
            $table->decimal('costo_unitario', 12, 2)->nullable();
            $table->string('ubicacion', 120)->nullable();
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();

            $table->index(['nombre', 'categoria']);
            $table->index(['stock_actual', 'stock_minimo']);
        });

        Schema::create('proveedores_restaurante', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 140);
            $table->string('categoria', 80)->nullable()->index();
            $table->string('contacto', 120)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->string('correo', 120)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->text('notas')->nullable();
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();

            $table->index(['nombre', 'activo']);
        });

        Schema::create('inventario_item_proveedor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_item_id')->constrained('inventario_items')->cascadeOnDelete();
            $table->foreignId('proveedor_restaurante_id')->constrained('proveedores_restaurante')->cascadeOnDelete();
            $table->decimal('precio_unitario', 12, 2)->nullable();
            $table->string('unidad_compra', 60)->nullable();
            $table->unsignedSmallInteger('tiempo_entrega_dias')->nullable();
            $table->boolean('es_preferido')->default(false)->index();
            $table->boolean('activo')->default(true)->index();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->unique(['inventario_item_id', 'proveedor_restaurante_id'], 'inventario_proveedor_unico');
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->foreignId('inventario_item_id')
                ->nullable()
                ->after('estacion_preparacion_id')
                ->constrained('inventario_items')
                ->nullOnDelete();
            $table->decimal('cantidad_inventario', 10, 2)->default(1)->after('inventario_item_id');
        });

        Schema::table('orden_detalles', function (Blueprint $table) {
            $table->timestamp('inventario_descontado_at')->nullable()->after('cancelado_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('orden_detalles', function (Blueprint $table) {
            $table->dropColumn('inventario_descontado_at');
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventario_item_id');
            $table->dropColumn('cantidad_inventario');
        });

        Schema::dropIfExists('inventario_item_proveedor');
        Schema::dropIfExists('proveedores_restaurante');
        Schema::dropIfExists('inventario_items');
    }
};
