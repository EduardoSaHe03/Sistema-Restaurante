<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventario_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('proveedor_restaurante_id')->nullable()->constrained('proveedores_restaurante')->nullOnDelete();
            $table->foreignId('inventario_ubicacion_id')->nullable()->constrained('inventario_ubicaciones')->nullOnDelete();
            $table->string('tipo', 24);
            $table->string('estado', 24)->default('REVISION');
            $table->string('nombre_original');
            $table->string('ruta_archivo');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('tamano')->default(0);
            $table->string('hash_archivo', 80)->nullable();
            $table->longText('texto_detectado')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('confirmado_at')->nullable();
            $table->timestamps();

            $table->index(['tipo', 'estado']);
            $table->index('created_at');
        });

        Schema::create('inventario_documento_lineas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_documento_id')->constrained('inventario_documentos')->cascadeOnDelete();
            $table->foreignId('inventario_item_id')->nullable()->constrained('inventario_items')->nullOnDelete();
            $table->string('descripcion_original', 180)->nullable();
            $table->decimal('cantidad', 14, 4)->nullable();
            $table->string('unidad', 40)->nullable();
            $table->decimal('cantidad_presentacion', 14, 4)->nullable();
            $table->string('unidad_presentacion', 40)->nullable();
            $table->decimal('costo_unitario', 14, 4)->nullable();
            $table->decimal('subtotal', 14, 2)->nullable();
            $table->decimal('stock_sistema', 14, 4)->nullable();
            $table->decimal('stock_fisico', 14, 4)->nullable();
            $table->decimal('diferencia', 14, 4)->nullable();
            $table->unsignedTinyInteger('confianza')->default(0);
            $table->boolean('requiere_revision')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['inventario_documento_id', 'inventario_item_id'], 'inv_doc_lineas_doc_item_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_documento_lineas');
        Schema::dropIfExists('inventario_documentos');
    }
};
