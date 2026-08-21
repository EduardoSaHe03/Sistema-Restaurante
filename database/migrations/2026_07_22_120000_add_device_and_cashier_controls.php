<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            if (! Schema::hasColumn('cajas', 'dispositivo_id')) {
                $table->foreignId('dispositivo_id')->nullable()->after('cajero_id')->constrained('dispositivos')->nullOnDelete();
                $table->index(['dispositivo_id', 'estado']);
            }
        });

        Schema::table('pagos', function (Blueprint $table) {
            if (! Schema::hasColumn('pagos', 'cancelado_por_id')) {
                $table->foreignId('cancelado_por_id')->nullable()->after('autorizado_por_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pagos', 'motivo_devolucion')) {
                $table->string('motivo_devolucion', 255)->nullable()->after('motivo_cancelacion');
            }
        });

        Schema::table('movimientos_caja', function (Blueprint $table) {
            if (! Schema::hasColumn('movimientos_caja', 'autorizado_por_id')) {
                $table->foreignId('autorizado_por_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_caja', function (Blueprint $table) {
            if (Schema::hasColumn('movimientos_caja', 'autorizado_por_id')) {
                $table->dropConstrainedForeignId('autorizado_por_id');
            }
        });

        Schema::table('pagos', function (Blueprint $table) {
            if (Schema::hasColumn('pagos', 'cancelado_por_id')) {
                $table->dropConstrainedForeignId('cancelado_por_id');
            }
            if (Schema::hasColumn('pagos', 'motivo_devolucion')) {
                $table->dropColumn('motivo_devolucion');
            }
        });

        Schema::table('cajas', function (Blueprint $table) {
            if (Schema::hasColumn('cajas', 'dispositivo_id')) {
                $table->dropConstrainedForeignId('dispositivo_id');
            }
        });
    }
};
