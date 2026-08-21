<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ordenes')) {
            return;
        }

        Schema::table('ordenes', function (Blueprint $table): void {
            if (! Schema::hasColumn('ordenes', 'fusionada_con_orden_id')) {
                $table->foreignId('fusionada_con_orden_id')
                    ->nullable()
                    ->after('motivo_cancelacion')
                    ->constrained('ordenes')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('ordenes', 'fusionada_at')) {
                $table->timestamp('fusionada_at')->nullable()->after('fusionada_con_orden_id');
            }

            if (! Schema::hasColumn('ordenes', 'fusionada_por_id')) {
                $table->foreignId('fusionada_por_id')
                    ->nullable()
                    ->after('fusionada_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ordenes')) {
            return;
        }

        Schema::table('ordenes', function (Blueprint $table): void {
            if (Schema::hasColumn('ordenes', 'fusionada_por_id')) {
                $table->dropConstrainedForeignId('fusionada_por_id');
            }

            if (Schema::hasColumn('ordenes', 'fusionada_con_orden_id')) {
                $table->dropConstrainedForeignId('fusionada_con_orden_id');
            }

            if (Schema::hasColumn('ordenes', 'fusionada_at')) {
                $table->dropColumn('fusionada_at');
            }
        });
    }
};
