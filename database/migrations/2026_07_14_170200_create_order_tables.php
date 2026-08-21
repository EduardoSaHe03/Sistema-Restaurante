<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordenes', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 40)->unique();
            $table->foreignId('mesa_id')->nullable()->constrained('mesas')->restrictOnDelete();
            $table->foreignId('mesero_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cajero_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cliente_nombre')->nullable();
            $table->string('cliente_telefono', 30)->nullable();
            $table->enum('tipo_servicio', [
                'COMER_EN_RESTAURANTE',
                'PARA_LLEVAR',
                'RECOGER_EN_SUCURSAL',
                'SERVICIO_A_DOMICILIO',
            ])->default('COMER_EN_RESTAURANTE')->index();
            $table->unsignedSmallInteger('numero_personas')->default(1);
            $table->enum('estado', [
                'BORRADOR',
                'ENVIADA',
                'EN_PREPARACION',
                'PARCIALMENTE_LISTA',
                'LISTA',
                'ENTREGADA',
                'CUENTA_SOLICITADA',
                'PAGADA',
                'CANCELADA',
            ])->default('BORRADOR')->index();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('impuestos', 12, 2)->default(0);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('propina', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('saldo_pendiente', 12, 2)->default(0);
            $table->timestamp('abierta_at')->nullable();
            $table->timestamp('enviada_at')->nullable();
            $table->timestamp('cuenta_solicitada_at')->nullable();
            $table->timestamp('cerrada_at')->nullable();
            $table->timestamp('cancelada_at')->nullable();
            $table->foreignId('cancelada_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_cancelacion', 255)->nullable();
            $table->foreignId('creado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['mesa_id', 'estado']);
            $table->index(['mesero_id', 'estado']);
            $table->index(['created_at', 'estado']);
        });

        Schema::create('orden_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->foreignId('estacion_preparacion_id')->constrained('estaciones_preparacion')->restrictOnDelete();
            $table->decimal('cantidad', 10, 2)->default(1);
            $table->decimal('precio_unitario', 12, 2);
            $table->decimal('impuesto_porcentaje', 5, 2)->default(0);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->enum('estado', [
                'PENDIENTE',
                'ENVIADO',
                'ACEPTADO',
                'PREPARANDO',
                'LISTO',
                'RECOGIDO',
                'ENTREGADO',
                'CANCELADO',
            ])->default('PENDIENTE')->index();
            $table->text('observaciones')->nullable();
            $table->json('modificadores_resumen')->nullable();
            $table->timestamp('enviado_at')->nullable();
            $table->timestamp('aceptado_at')->nullable();
            $table->timestamp('preparacion_iniciada_at')->nullable();
            $table->timestamp('listo_at')->nullable();
            $table->timestamp('recogido_at')->nullable();
            $table->timestamp('entregado_at')->nullable();
            $table->timestamp('cancelado_at')->nullable();
            $table->foreignId('preparado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recogido_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('entregado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_cancelacion', 255)->nullable();
            $table->boolean('es_ampliacion')->default(false)->index();
            $table->unsignedInteger('numero_envio')->default(1);
            $table->timestamps();

            $table->index(['orden_id', 'estado']);
            $table->index(['estacion_preparacion_id', 'estado'], 'orden_detalles_estacion_estado_idx');
            $table->index(['enviado_at', 'estado']);
        });

        Schema::create('orden_detalle_modificadores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_detalle_id')->constrained('orden_detalles')->cascadeOnDelete();
            $table->foreignId('modificador_id')->nullable()->constrained('modificadores')->nullOnDelete();
            $table->foreignId('modificador_opcion_id')->nullable()->constrained('modificador_opciones')->nullOnDelete();
            $table->string('nombre_modificador', 100);
            $table->string('nombre_opcion', 100)->nullable();
            $table->decimal('precio_delta', 12, 2)->default(0);
            $table->decimal('cantidad', 10, 2)->default(1);
            $table->timestamps();
        });

        Schema::create('historial_estados_ordenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->cascadeOnDelete();
            $table->string('estado_anterior', 40)->nullable();
            $table->string('estado_nuevo', 40);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['orden_id', 'created_at']);
        });

        Schema::create('historial_estados_productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_detalle_id')->constrained('orden_detalles')->cascadeOnDelete();
            $table->string('estado_anterior', 40)->nullable();
            $table->string('estado_nuevo', 40);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['orden_detalle_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_estados_productos');
        Schema::dropIfExists('historial_estados_ordenes');
        Schema::dropIfExists('orden_detalle_modificadores');
        Schema::dropIfExists('orden_detalles');
        Schema::dropIfExists('ordenes');
    }
};
