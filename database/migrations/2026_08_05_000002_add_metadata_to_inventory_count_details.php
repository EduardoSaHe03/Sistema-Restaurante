<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventario_conteo_detalles', function (Blueprint $table) {
            if (! Schema::hasColumn('inventario_conteo_detalles', 'metadata')) {
                $table->json('metadata')->nullable()->after('notas');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventario_conteo_detalles', function (Blueprint $table) {
            if (Schema::hasColumn('inventario_conteo_detalles', 'metadata')) {
                $table->dropColumn('metadata');
            }
        });
    }
};
