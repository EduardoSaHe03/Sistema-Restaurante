<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('orden_id')->nullable()->constrained('ordenes')->cascadeOnDelete();
            $table->foreignId('orden_detalle_id')->nullable()->constrained('orden_detalles')->nullOnDelete();
            $table->enum('tipo', [
                'PRODUCTO_LISTO',
                'PRODUCTO_AGOTADO',
                'ORDEN_RETRASADA',
                'CUENTA_SOLICITADA',
                'PAGO_REALIZADO',
                'SISTEMA',
            ])->index();
            $table->string('titulo', 120);
            $table->string('mensaje', 255);
            $table->timestamp('leida_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'leida_at']);
        });

        Schema::create('movimientos_sistema', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion', 80)->index();
            $table->string('modulo', 80)->index();
            $table->string('registro_tipo', 120)->nullable();
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->json('datos_anteriores')->nullable();
            $table->json('datos_nuevos')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('motivo', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['registro_tipo', 'registro_id']);
            $table->index(['created_at', 'modulo']);
        });

        Schema::create('dispositivos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 60)->unique();
            $table->string('nombre', 120);
            $table->enum('tipo', ['SERVIDOR', 'TABLETA', 'COCINA', 'BARRA', 'CAJA', 'ADMINISTRACION'])->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('ultimo_ping_at')->nullable();
            $table->enum('estado', ['EN_LINEA', 'SIN_CONEXION', 'MANTENIMIENTO'])->default('SIN_CONEXION')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('respaldos', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo', ['MANUAL', 'AUTOMATICO'])->index();
            $table->enum('estado', ['PENDIENTE', 'EN_PROCESO', 'COMPLETADO', 'FALLIDO'])->default('PENDIENTE')->index();
            $table->string('ruta')->nullable();
            $table->unsignedBigInteger('tamano_bytes')->nullable();
            $table->boolean('incluye_base_datos')->default(true);
            $table->boolean('incluye_archivos')->default(true);
            $table->foreignId('iniciado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('iniciado_at')->nullable();
            $table->timestamp('terminado_at')->nullable();
            $table->text('mensaje_error')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respaldos');
        Schema::dropIfExists('dispositivos');
        Schema::dropIfExists('movimientos_sistema');
        Schema::dropIfExists('notificaciones');
    }
};
