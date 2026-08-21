<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracion_restaurante', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('logo_path')->nullable();
            $table->string('direccion')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->json('datos_fiscales')->nullable();
            $table->string('moneda', 3)->default('MXN');
            $table->decimal('porcentaje_impuesto', 5, 2)->default(0);
            $table->decimal('propina_sugerida', 5, 2)->default(10);
            $table->unsignedBigInteger('folio_ticket_siguiente')->default(1);
            $table->unsignedSmallInteger('minutos_alerta_orden')->default(15);
            $table->json('configuracion_impresoras')->nullable();
            $table->json('horarios')->nullable();
            $table->timestamps();
        });

        Schema::create('estaciones_preparacion', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 80);
            $table->string('descripcion', 255)->nullable();
            $table->string('color', 20)->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('descripcion', 255)->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->string('numero', 30);
            $table->string('nombre', 80)->nullable();
            $table->unsignedSmallInteger('capacidad')->default(4);
            $table->enum('estado', [
                'DISPONIBLE',
                'OCUPADA',
                'RESERVADA',
                'POR_LIMPIAR',
                'FUERA_DE_SERVICIO',
                'CUENTA_SOLICITADA',
            ])->default('DISPONIBLE')->index();
            $table->foreignId('mesero_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('abierta_at')->nullable();
            $table->json('ubicacion')->nullable();
            $table->boolean('activa')->default(true)->index();
            $table->timestamps();

            $table->unique(['area_id', 'numero']);
            $table->index(['mesero_id', 'estado']);
        });

        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estacion_preparacion_id')
                ->nullable()
                ->constrained('estaciones_preparacion')
                ->nullOnDelete();
            $table->string('nombre', 100);
            $table->string('descripcion', 255)->nullable();
            $table->string('imagen_path')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
            $table->foreignId('estacion_preparacion_id')->constrained('estaciones_preparacion')->restrictOnDelete();
            $table->string('codigo_interno', 40)->nullable()->unique();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->decimal('precio', 12, 2);
            $table->decimal('costo_aproximado', 12, 2)->nullable();
            $table->decimal('impuesto_porcentaje', 5, 2)->default(0);
            $table->unsignedSmallInteger('tiempo_preparacion_minutos')->nullable();
            $table->text('receta')->nullable();
            $table->string('imagen_path')->nullable();
            $table->boolean('disponible')->default(true)->index();
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();

            $table->index(['estacion_preparacion_id', 'disponible', 'activo'], 'productos_estacion_disponible_idx');
            $table->index(['categoria_id', 'activo']);
        });

        Schema::create('modificadores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('descripcion', 255)->nullable();
            $table->enum('tipo_seleccion', ['UNICA', 'MULTIPLE'])->default('MULTIPLE');
            $table->boolean('obligatorio')->default(false);
            $table->unsignedSmallInteger('min_selecciones')->default(0);
            $table->unsignedSmallInteger('max_selecciones')->nullable();
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('modificador_opciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modificador_id')->constrained('modificadores')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->decimal('precio_delta', 12, 2)->default(0);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('producto_modificadores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->foreignId('modificador_id')->constrained('modificadores')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();

            $table->unique(['producto_id', 'modificador_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_modificadores');
        Schema::dropIfExists('modificador_opciones');
        Schema::dropIfExists('modificadores');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('categorias');
        Schema::dropIfExists('mesas');
        Schema::dropIfExists('areas');
        Schema::dropIfExists('estaciones_preparacion');
        Schema::dropIfExists('configuracion_restaurante');
    }
};
