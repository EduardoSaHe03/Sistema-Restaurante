<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permisos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 80)->unique();
            $table->string('nombre', 100);
            $table->string('modulo', 60)->index();
            $table->string('descripcion', 255)->nullable();
            $table->boolean('activo')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('role_permisos', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permiso_id')->constrained('permisos')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['role_id', 'permiso_id']);
        });

        Schema::create('empleados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('codigo_empleado', 30)->nullable()->unique();
            $table->string('telefono', 30)->nullable();
            $table->enum('turno', ['MATUTINO', 'VESPERTINO', 'NOCTURNO', 'MIXTO'])->nullable();
            $table->date('fecha_contratacion')->nullable();
            $table->boolean('activo')->default(true)->index();
            $table->json('permisos_especiales')->nullable();
            $table->string('foto_path')->nullable();
            $table->foreignId('creado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actualizado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('accesos_sistema', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('intento_usuario')->nullable()->index();
            $table->enum('resultado', ['EXITOSO', 'FALLIDO', 'BLOQUEADO'])->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('fecha_acceso')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accesos_sistema');
        Schema::dropIfExists('empleados');
        Schema::dropIfExists('role_permisos');
        Schema::dropIfExists('permisos');
    }
};
