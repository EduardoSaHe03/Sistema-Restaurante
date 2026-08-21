<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preparation_station_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preparation_station_id')->constrained('estaciones_preparacion')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('productos')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['preparation_station_id', 'product_id'], 'station_product_unique');
            $table->index(['product_id', 'preparation_station_id'], 'station_product_product_idx');
        });

        Schema::create('order_item_station_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('orden_detalles')->cascadeOnDelete();
            $table->foreignId('preparation_station_id')->constrained('estaciones_preparacion')->restrictOnDelete();
            $table->string('status', 40)->default('NUEVO')->index();
            $table->timestamp('received_at')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('station_snapshot')->nullable();
            $table->text('problem_note')->nullable();
            $table->timestamps();

            $table->unique(['order_item_id', 'preparation_station_id'], 'order_item_station_unique');
            $table->index(['preparation_station_id', 'status', 'received_at'], 'station_status_received_idx');
        });

        DB::table('estaciones_preparacion')->updateOrInsert(
            ['codigo' => 'ESTACION_1'],
            [
                'nombre' => 'Estacion 1',
                'descripcion' => 'Parrilla, carnes y platillos calientes',
                'color' => '#10264a',
                'orden' => 1,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('estaciones_preparacion')->updateOrInsert(
            ['codigo' => 'ESTACION_2'],
            [
                'nombre' => 'Estacion 2',
                'descripcion' => 'Ensaladas, guarniciones, postres y platillos frios',
                'color' => '#154a9a',
                'orden' => 2,
                'activa' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $stationOneId = DB::table('estaciones_preparacion')->where('codigo', 'ESTACION_1')->value('id');

        DB::table('productos')
            ->leftJoin('estaciones_preparacion', 'estaciones_preparacion.id', '=', 'productos.estacion_preparacion_id')
            ->whereNotNull('productos.estacion_preparacion_id')
            ->orderBy('productos.id')
            ->select(['productos.id', 'productos.estacion_preparacion_id', 'estaciones_preparacion.codigo'])
            ->each(function ($producto) use ($stationOneId): void {
                $targetStationId = strtoupper((string) $producto->codigo) === 'COCINA' && $stationOneId
                    ? $stationOneId
                    : $producto->estacion_preparacion_id;

                DB::table('preparation_station_product')->updateOrInsert(
                    [
                        'preparation_station_id' => $targetStationId,
                        'product_id' => $producto->id,
                    ],
                    [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            });

        if ($stationOneId) {
            $legacyKitchenIds = DB::table('estaciones_preparacion')->where('codigo', 'COCINA')->pluck('id');

            if ($legacyKitchenIds->isNotEmpty()) {
                DB::table('preparation_station_product')
                    ->whereIn('preparation_station_id', $legacyKitchenIds)
                    ->delete();

                DB::table('estaciones_preparacion')
                    ->whereIn('id', $legacyKitchenIds)
                    ->update([
                        'activa' => false,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_station_statuses');
        Schema::dropIfExists('preparation_station_product');
    }
};
