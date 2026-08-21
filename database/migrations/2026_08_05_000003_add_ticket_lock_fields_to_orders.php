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
            if (! Schema::hasColumn('ordenes', 'cuenta_bloqueada')) {
                $table->boolean('cuenta_bloqueada')->default(false)->after('cuenta_solicitada_at')->index();
            }

            if (! Schema::hasColumn('ordenes', 'ticket_impreso_at')) {
                $table->timestamp('ticket_impreso_at')->nullable()->after('cuenta_bloqueada');
            }

            if (! Schema::hasColumn('ordenes', 'ticket_impreso_por_id')) {
                $table->foreignId('ticket_impreso_por_id')->nullable()->after('ticket_impreso_at')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('ordenes', 'ticket_impresiones_count')) {
                $table->unsignedInteger('ticket_impresiones_count')->default(0)->after('ticket_impreso_por_id');
            }

            if (! Schema::hasColumn('ordenes', 'cuenta_reabierta_at')) {
                $table->timestamp('cuenta_reabierta_at')->nullable()->after('ticket_impresiones_count');
            }

            if (! Schema::hasColumn('ordenes', 'cuenta_reabierta_por_id')) {
                $table->foreignId('cuenta_reabierta_por_id')->nullable()->after('cuenta_reabierta_at')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('ordenes', 'cuenta_reapertura_autorizada_por_id')) {
                $table->foreignId('cuenta_reapertura_autorizada_por_id')->nullable()->after('cuenta_reabierta_por_id')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('ordenes', 'motivo_reapertura')) {
                $table->string('motivo_reapertura', 255)->nullable()->after('cuenta_reapertura_autorizada_por_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ordenes')) {
            return;
        }

        Schema::table('ordenes', function (Blueprint $table): void {
            foreach ([
                'ticket_impreso_por_id',
                'cuenta_reabierta_por_id',
                'cuenta_reapertura_autorizada_por_id',
            ] as $column) {
                if (Schema::hasColumn('ordenes', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }

            $columns = array_values(array_filter([
                'cuenta_bloqueada',
                'ticket_impreso_at',
                'ticket_impresiones_count',
                'cuenta_reabierta_at',
                'motivo_reapertura',
            ], fn (string $column): bool => Schema::hasColumn('ordenes', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
