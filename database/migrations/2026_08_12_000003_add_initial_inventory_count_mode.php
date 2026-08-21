<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventario_conteos', function (Blueprint $table): void {
            if (! Schema::hasColumn('inventario_conteos', 'tipo')) {
                $table->string('tipo', 40)->default('NORMAL')->after('request_uuid')->index();
            }

            if (! Schema::hasColumn('inventario_conteos', 'protegido')) {
                $table->boolean('protegido')->default(false)->after('tipo')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventario_conteos', function (Blueprint $table): void {
            foreach (['protegido', 'tipo'] as $column) {
                if (Schema::hasColumn('inventario_conteos', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
