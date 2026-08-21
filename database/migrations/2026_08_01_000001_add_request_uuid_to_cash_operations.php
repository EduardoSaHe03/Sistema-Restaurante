<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            if (! Schema::hasColumn('pagos', 'request_uuid')) {
                $table->uuid('request_uuid')->nullable()->after('folio');
                $table->unique('request_uuid', 'pagos_request_uuid_unique');
            }
        });

        Schema::table('movimientos_caja', function (Blueprint $table) {
            if (! Schema::hasColumn('movimientos_caja', 'request_uuid')) {
                $table->uuid('request_uuid')->nullable()->after('id');
                $table->unique('request_uuid', 'movimientos_caja_request_uuid_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_caja', function (Blueprint $table) {
            if (Schema::hasColumn('movimientos_caja', 'request_uuid')) {
                $table->dropUnique('movimientos_caja_request_uuid_unique');
                $table->dropColumn('request_uuid');
            }
        });

        Schema::table('pagos', function (Blueprint $table) {
            if (Schema::hasColumn('pagos', 'request_uuid')) {
                $table->dropUnique('pagos_request_uuid_unique');
                $table->dropColumn('request_uuid');
            }
        });
    }
};
