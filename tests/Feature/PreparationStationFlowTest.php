<?php

use App\Models\Categoria;
use App\Models\EstacionPreparacion;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\OrderItemStationStatus;
use App\Models\Producto;
use App\Models\User;
use App\Services\PreparationStationService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('un producto asignado a una estacion crea solo el estado de esa estacion', function () {
    [$stationOne, $stationTwo] = estacionesDePrueba();
    $producto = productoDePrueba('PRUEBA-EST-1', [$stationOne]);
    $orden = ordenDePruebaEstaciones();
    $detalle = detalleEnviadoDePrueba($orden, $producto, $stationOne);

    app(PreparationStationService::class)->crearEstadosParaDetalles([$detalle]);

    expect(OrderItemStationStatus::query()->where('order_item_id', $detalle->id)->count())->toBe(1)
        ->and(OrderItemStationStatus::query()
            ->where('order_item_id', $detalle->id)
            ->where('preparation_station_id', $stationOne->id)
            ->exists())->toBeTrue()
        ->and(OrderItemStationStatus::query()
            ->where('order_item_id', $detalle->id)
            ->where('preparation_station_id', $stationTwo->id)
            ->exists())->toBeFalse();
});

test('estacion uno controla y completa productos asignados a ambas estaciones', function () {
    [$stationOne, $stationTwo] = estacionesDePrueba();
    $producto = productoDePrueba('PRUEBA-AMBAS', [$stationOne, $stationTwo]);
    $orden = ordenDePruebaEstaciones();
    $detalle = detalleEnviadoDePrueba($orden, $producto, $stationOne);
    $service = app(PreparationStationService::class);
    $userId = User::query()->firstOrFail()->id;

    $service->crearEstadosParaDetalles([$detalle]);
    $service->marcarListo($orden, $stationOne, 1, $userId);

    expect($detalle->fresh()->estado)->toBe('LISTO')
        ->and(OrderItemStationStatus::query()
            ->where('order_item_id', $detalle->id)
            ->where('preparation_station_id', $stationTwo->id)
            ->value('status'))->toBe('LISTO');
});

test('cambiar estaciones del producto no modifica el historial ya enviado', function () {
    [$stationOne, $stationTwo] = estacionesDePrueba();
    $producto = productoDePrueba('PRUEBA-HISTORIAL', [$stationOne]);
    $orden = ordenDePruebaEstaciones();
    $detalle = detalleEnviadoDePrueba($orden, $producto, $stationOne);

    app(PreparationStationService::class)->crearEstadosParaDetalles([$detalle]);
    $producto->preparationStations()->sync([$stationTwo->id]);

    $status = OrderItemStationStatus::query()->where('order_item_id', $detalle->id)->firstOrFail();

    expect(OrderItemStationStatus::query()->where('order_item_id', $detalle->id)->pluck('preparation_station_id')->all())
        ->toBe([$stationOne->id])
        ->and($status->station_snapshot['name'] ?? null)->toBe($stationOne->nombre);
});

test('kds muestra como completada una comanda lista aunque la orden tenga otro envio en preparacion', function () {
    [$stationOne] = estacionesDePrueba();
    $producto = productoDePrueba('PRUEBA-COMANDA-LISTA', [$stationOne]);
    $productoPreparacion = productoDePrueba('PRUEBA-COMANDA-PREP', [$stationOne]);
    $orden = ordenDePruebaEstaciones();
    $detalleListo = detalleEnviadoDePrueba($orden, $producto, $stationOne);
    $detallePreparacion = detalleEnviadoDePrueba($orden, $productoPreparacion, $stationOne);
    $detallePreparacion->update(['numero_envio' => 2]);
    $service = app(PreparationStationService::class);
    $user = User::query()->firstOrFail();

    $service->crearEstadosParaDetalles([$detalleListo, $detallePreparacion]);
    $service->marcarListo($orden, $stationOne, 1, $user->id);
    $service->marcarTomado($orden, $stationOne, 2, $user->id);
    $orden->update(['estado' => 'PARCIALMENTE_LISTA']);

    $completadas = $this
        ->actingAs($user)
        ->get(route('cocina.estacion', [
            'current_team' => $user->currentTeam,
            'station' => $stationOne,
            'vista' => 'completadas',
        ]));

    $completadas->assertOk();
    $completadas->assertSee('Orden 1');
    $completadas->assertSee($producto->nombre);
    $completadas->assertDontSee($productoPreparacion->nombre);

    $preparacion = $this
        ->actingAs($user)
        ->get(route('cocina.estacion', [
            'current_team' => $user->currentTeam,
            'station' => $stationOne,
            'vista' => 'preparacion',
        ]));

    $preparacion->assertOk();
    $preparacion->assertSee('Orden 2');
    $preparacion->assertDontSee($producto->nombre);
    $preparacion->assertSee($productoPreparacion->nombre);
});

/**
 * @return array{0: EstacionPreparacion, 1: EstacionPreparacion}
 */
function estacionesDePrueba(): array
{
    $stationOne = EstacionPreparacion::query()->where('codigo', 'ESTACION_1')->firstOrFail();
    $stationTwo = EstacionPreparacion::query()->where('codigo', 'ESTACION_2')->firstOrFail();

    return [$stationOne, $stationTwo];
}

/**
 * @param  array<int, EstacionPreparacion>  $stations
 */
function productoDePrueba(string $codigo, array $stations): Producto
{
    $categoria = Categoria::query()->first()
        ?? Categoria::query()->create([
            'estacion_preparacion_id' => $stations[0]->id,
            'nombre' => 'Pruebas',
            'orden' => 1,
            'activa' => true,
        ]);

    $producto = Producto::query()->create([
        'categoria_id' => $categoria->id,
        'estacion_preparacion_id' => $stations[0]->id,
        'codigo_interno' => $codigo,
        'nombre' => 'Producto '.$codigo,
        'precio' => 100,
        'impuesto_porcentaje' => 0,
        'disponible' => true,
        'activo' => true,
    ]);

    $producto->preparationStations()->sync(collect($stations)->pluck('id')->all());

    return $producto->fresh(['preparationStations']);
}

function ordenDePruebaEstaciones(): Orden
{
    $mesero = User::query()->firstOrFail();

    return Orden::query()->create([
        'folio' => 'ORD-EST-'.fake()->unique()->numberBetween(1000, 9999),
        'mesero_id' => $mesero->id,
        'numero_personas' => 1,
        'estado' => 'ENVIADA',
        'subtotal' => 0,
        'impuestos' => 0,
        'total' => 0,
        'saldo_pendiente' => 0,
        'abierta_at' => now(),
        'enviada_at' => now(),
    ]);
}

function detalleEnviadoDePrueba(Orden $orden, Producto $producto, EstacionPreparacion $fallback): OrdenDetalle
{
    return $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $fallback->id,
        'cantidad' => 2,
        'precio_unitario' => $producto->precio,
        'impuesto_porcentaje' => 0,
        'total' => 200,
        'estado' => 'ENVIADO',
        'enviado_at' => now(),
        'numero_envio' => 1,
    ]);
}
