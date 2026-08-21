<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orden_entregas')) {
            return;
        }

        Schema::create('orden_entregas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->unique()->constrained('ordenes')->cascadeOnDelete();
            $table->string('calle', 160)->nullable();
            $table->string('numero', 40)->nullable();
            $table->string('entre_calles', 220)->nullable();
            $table->text('referencias')->nullable();
            $table->string('estado_entrega', 30)->default('PENDIENTE')->index();
            $table->decimal('paga_con', 12, 2)->nullable();
            $table->timestamp('confirmada_at')->nullable()->index();
            $table->timestamp('en_entrega_at')->nullable();
            $table->timestamp('entregada_at')->nullable()->index();
            $table->timestamp('cancelada_at')->nullable();
            $table->timestamp('ticket_repartidor_impreso_at')->nullable();
            $table->foreignId('ticket_repartidor_impreso_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('ticket_repartidor_impresiones_count')->default(0);
            $table->timestamps();

            $table->index(['estado_entrega', 'updated_at'], 'orden_entregas_estado_updated_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_entregas');
    }
};
