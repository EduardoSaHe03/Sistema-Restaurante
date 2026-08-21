<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventario_compras', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_compras', 'team_id')) {
                $table->foreignId('team_id')->nullable()->after('id')->constrained('teams')->nullOnDelete();
            }

            if (! Schema::hasColumn('inventario_compras', 'request_uuid')) {
                $table->uuid('request_uuid')->nullable()->after('folio');
                $table->unique(['team_id', 'request_uuid'], 'inventario_compras_team_request_uuid_unique');
            }
        });

        Schema::table('inventario_conteos', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_conteos', 'team_id')) {
                $table->foreignId('team_id')->nullable()->after('id')->constrained('teams')->nullOnDelete();
            }

            if (! Schema::hasColumn('inventario_conteos', 'request_uuid')) {
                $table->uuid('request_uuid')->nullable()->after('folio');
                $table->unique(['team_id', 'request_uuid'], 'inventario_conteos_team_request_uuid_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventario_conteos', function (Blueprint $table) {
            if (Schema::hasColumn('inventario_conteos', 'request_uuid')) {
                $table->dropUnique('inventario_conteos_team_request_uuid_unique');
                $table->dropColumn('request_uuid');
            }

            if (Schema::hasColumn('inventario_conteos', 'team_id')) {
                $table->dropConstrainedForeignId('team_id');
            }
        });

        Schema::table('inventario_compras', function (Blueprint $table) {
            if (Schema::hasColumn('inventario_compras', 'request_uuid')) {
                $table->dropUnique('inventario_compras_team_request_uuid_unique');
                $table->dropColumn('request_uuid');
            }

            if (Schema::hasColumn('inventario_compras', 'team_id')) {
                $table->dropConstrainedForeignId('team_id');
            }
        });
    }
};
