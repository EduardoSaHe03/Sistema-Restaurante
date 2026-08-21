<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metodos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('nombre', 80);
            $table->boolean('requiere_referencia')->default(false);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('cajas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cajero_id')->constrained('users')->restrictOnDelete();
            $table->enum('estado', ['ABIERTA', 'CERRADA', 'CANCELADA'])->default('ABIERTA')->index();
            $table->string('turno', 60)->nullable();
            $table->decimal('fondo_inicial', 12, 2)->default(0);
            $table->decimal('efectivo_esperado', 12, 2)->default(0);
            $table->decimal('efectivo_contado', 12, 2)->nullable();
            $table->decimal('diferencia', 12, 2)->nullable();
            $table->timestamp('abierta_at')->nullable();
            $table->timestamp('cerrada_at')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['cajero_id', 'estado']);
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->restrictOnDelete();
            $table->foreignId('caja_id')->constrained('cajas')->restrictOnDelete();
            $table->foreignId('cajero_id')->constrained('users')->restrictOnDelete();
            $table->string('folio', 40)->unique();
            $table->enum('estado', ['REGISTRADO', 'CANCELADO'])->default('REGISTRADO')->index();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('propina', 12, 2)->default(0);
            $table->decimal('total_pagado', 12, 2)->default(0);
            $table->decimal('cambio', 12, 2)->default(0);
            $table->foreignId('autorizado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_cancelacion', 255)->nullable();
            $table->timestamp('pagado_at')->nullable();
            $table->timestamp('cancelado_at')->nullable();
            $table->timestamps();

            $table->index(['orden_id', 'estado']);
            $table->index(['caja_id', 'estado']);
        });

        Schema::create('pago_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->foreignId('metodo_pago_id')->constrained('metodos_pago')->restrictOnDelete();
            $table->decimal('monto', 12, 2);
            $table->decimal('recibido', 12, 2)->nullable();
            $table->decimal('cambio', 12, 2)->default(0);
            $table->string('referencia')->nullable();
            $table->string('autorizacion')->nullable();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->restrictOnDelete();
            $table->foreignId('pago_id')->nullable()->constrained('pagos')->nullOnDelete();
            $table->foreignId('ticket_original_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->string('folio', 40)->unique();
            $table->enum('tipo', ['ORIGINAL', 'REIMPRESION', 'CANCELACION'])->default('ORIGINAL')->index();
            $table->json('contenido')->nullable();
            $table->decimal('total', 12, 2)->default(0);
            $table->foreignId('impreso_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('impreso_at')->nullable();
            $table->string('observaciones', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('movimientos_caja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_id')->constrained('cajas')->cascadeOnDelete();
            $table->foreignId('pago_id')->nullable()->constrained('pagos')->nullOnDelete();
            $table->foreignId('orden_id')->nullable()->constrained('ordenes')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('metodo_pago_id')->nullable()->constrained('metodos_pago')->nullOnDelete();
            $table->enum('tipo', [
                'APERTURA',
                'VENTA',
                'ENTRADA',
                'SALIDA',
                'PROPINA',
                'DEVOLUCION',
                'GASTO',
                'CORTE',
                'AJUSTE',
            ])->index();
            $table->decimal('monto', 12, 2);
            $table->string('concepto', 160);
            $table->string('referencia')->nullable();
            $table->timestamps();

            $table->index(['caja_id', 'tipo']);
            $table->index(['created_at', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_caja');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('pago_detalles');
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('cajas');
        Schema::dropIfExists('metodos_pago');
    }
};
