<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            if (! Schema::hasColumn('cajas', 'dispositivo_abierto_id')) {
                $table->unsignedBigInteger('dispositivo_abierto_id')->nullable()->after('dispositivo_id');
            }
        });

        DB::table('cajas')
            ->where('estado', 'ABIERTA')
            ->whereNotNull('dispositivo_id')
            ->update(['dispositivo_abierto_id' => DB::raw('dispositivo_id')]);

        Schema::table('cajas', function (Blueprint $table) {
            $table->unique('dispositivo_abierto_id', 'cajas_dispositivo_abierto_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            if (Schema::hasColumn('cajas', 'dispositivo_abierto_id')) {
                $table->dropUnique('cajas_dispositivo_abierto_unique');
                $table->dropColumn('dispositivo_abierto_id');
            }
        });
    }
};
