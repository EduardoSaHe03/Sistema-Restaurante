<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terminales_caja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->string('codigo', 60);
            $table->string('nombre', 120);
            $table->boolean('activa')->default(true)->index();
            $table->unsignedBigInteger('caja_abierta_id')->nullable();
            $table->timestamps();

            $table->unique(['team_id', 'codigo'], 'terminales_caja_team_codigo_unique');
            $table->unique('caja_abierta_id', 'terminales_caja_abierta_unique');
        });

        $terminales = [
            ['codigo' => 'CAJA-PRINCIPAL', 'nombre' => 'Caja principal'],
            ['codigo' => 'CAJA-BARRA', 'nombre' => 'Caja barra'],
            ['codigo' => 'CAJA-AUXILIAR', 'nombre' => 'Caja auxiliar'],
        ];

        $teams = DB::table('teams')->select('id')->get();

        foreach ($teams as $team) {
            foreach ($terminales as $terminal) {
                DB::table('terminales_caja')->insertOrIgnore([
                    'team_id' => $team->id,
                    'codigo' => $terminal['codigo'],
                    'nombre' => $terminal['nombre'],
                    'activa' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('cajas', function (Blueprint $table) {
            if (! Schema::hasColumn('cajas', 'terminal_caja_id')) {
                $table->unsignedBigInteger('terminal_caja_id')->nullable()->after('dispositivo_abierto_id');
                $table->index(['terminal_caja_id', 'estado'], 'cajas_terminal_estado_index');
            }

            if (! Schema::hasColumn('cajas', 'terminal_abierta_id')) {
                $table->unsignedBigInteger('terminal_abierta_id')->nullable()->after('terminal_caja_id');
                $table->unique('terminal_abierta_id', 'cajas_terminal_abierta_unique');
            }
        });

        Schema::table('cajas', function (Blueprint $table) {
            $table->foreign('terminal_caja_id', 'cajas_terminal_caja_foreign')
                ->references('id')
                ->on('terminales_caja')
                ->nullOnDelete();

            $table->foreign('terminal_abierta_id', 'cajas_terminal_abierta_foreign')
                ->references('id')
                ->on('terminales_caja')
                ->nullOnDelete();
        });

        Schema::table('terminales_caja', function (Blueprint $table) {
            $table->foreign('caja_abierta_id', 'terminales_caja_abierta_foreign')
                ->references('id')
                ->on('cajas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('terminales_caja', function (Blueprint $table) {
            if (Schema::hasColumn('terminales_caja', 'caja_abierta_id')) {
                $table->dropForeign('terminales_caja_abierta_foreign');
            }
        });

        Schema::table('cajas', function (Blueprint $table) {
            if (Schema::hasColumn('cajas', 'terminal_abierta_id')) {
                $table->dropForeign('cajas_terminal_abierta_foreign');
                $table->dropUnique('cajas_terminal_abierta_unique');
            }

            if (Schema::hasColumn('cajas', 'terminal_caja_id')) {
                $table->dropForeign('cajas_terminal_caja_foreign');
                $table->dropIndex('cajas_terminal_estado_index');
            }
        });

        Schema::table('cajas', function (Blueprint $table) {
            if (Schema::hasColumn('cajas', 'terminal_abierta_id')) {
                $table->dropColumn('terminal_abierta_id');
            }

            if (Schema::hasColumn('cajas', 'terminal_caja_id')) {
                $table->dropColumn('terminal_caja_id');
            }
        });

        Schema::dropIfExists('terminales_caja');
    }
};
