<?php

use App\Models\Categoria;
use App\Models\ConfiguracionRestaurante;
use App\Models\EstacionPreparacion;
use App\Models\InventarioCategoria;
use App\Models\InventarioItem;
use App\Models\InventarioMovimiento;
use App\Models\InventarioReserva;
use App\Models\MovimientoSistema;
use App\Models\InventarioUbicacion;
use App\Models\InventarioUnidad;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\OrderItemStationStatus;
use App\Models\Producto;
use App\Models\User;
use App\Services\InventarioService;
use App\Services\PreparationStationService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);

    ConfiguracionRestaurante::query()->updateOrCreate(
        ['id' => ConfiguracionRestaurante::query()->value('id') ?? 1],
        [
            'nombre' => 'L Restaurante Demo',
            'bloquear_stock_negativo' => true,
        ],
    );
});

test('primera llamada descuenta y segunda llamada al mismo detalle no modifica stock ni movimientos', function () {
    [$producto, $items] = invSaleProductWithRecipe('INV-SALE-IDEMP', [
        ['codigo' => 'INV-SALE-A', 'stock' => 100, 'cantidad' => 2, 'costo' => 3],
    ]);
    [$orden, $detalle] = invSaleOrderDetail($producto, 2);
    $user = invSaleUser();

    app(InventarioService::class)->reservarDetalle($detalle, $user->id);
    app(InventarioService::class)->descontarDetalles([$detalle], $orden, $user->id);

    $stockDespuesPrimero = (float) $items[0]->fresh()->stock_actual;
    $reservadoDespuesPrimero = (float) $items[0]->fresh()->stock_reservado;
    $movimientosDespuesPrimero = InventarioMovimiento::query()
        ->where('orden_detalle_id', $detalle->id)
        ->where('tipo', 'SALIDA_VENTA')
        ->count();

    $staleCopyFromAnotherRequest = OrdenDetalle::query()->findOrFail($detalle->id);
    app(InventarioService::class)->descontarDetalles([$staleCopyFromAnotherRequest], $orden, $user->id);

    expect($stockDespuesPrimero)->toBe(96.0)
        ->and((float) $items[0]->fresh()->stock_actual)->toBe($stockDespuesPrimero)
        ->and($reservadoDespuesPrimero)->toBe(0.0)
        ->and((float) $items[0]->fresh()->stock_reservado)->toBe(0.0)
        ->and($movimientosDespuesPrimero)->toBe(1)
        ->and(InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->count())->toBe(1)
        ->and($detalle->fresh()->inventario_descontado_at)->not->toBeNull()
        ->and((float) $detalle->fresh()->costo_total_snapshot)->toBe(12.0);
});

test('dos estaciones completando el mismo detalle de producto ambas descuentan una sola receta', function () {
    [$stationOne, $barra] = invSaleStations();
    [$producto, $items] = invSaleProductWithRecipe('INV-SALE-AMBAS', [
        ['codigo' => 'INV-SALE-B', 'stock' => 50, 'cantidad' => 1.5, 'costo' => 4],
    ], [$stationOne, $barra]);
    [$orden, $detalle] = invSaleOrderDetail($producto, 2, $stationOne);
    $user = invSaleUser('usuario2@example.com');

    app(PreparationStationService::class)->crearEstadosParaDetalles([$detalle]);

    $this->actingAs($user)->post(route('cocina.estacion.completar', [
        'current_team' => $user->currentTeam,
        'station' => $stationOne,
        'orden' => $orden,
    ]));

    expect(InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->count())->toBe(0)
        ->and((float) $items[0]->fresh()->stock_actual)->toBe(50.0);

    $this->actingAs($user)->post(route('barra.completar', [
        'current_team' => $user->currentTeam,
        'orden' => $orden,
    ]));

    $stockDespuesBarra = (float) $items[0]->fresh()->stock_actual;

    $this->actingAs($user)->post(route('barra.completar', [
        'current_team' => $user->currentTeam,
        'orden' => $orden,
    ]));

    expect($detalle->fresh()->estado)->toBe('LISTO')
        ->and($stockDespuesBarra)->toBe(47.0)
        ->and((float) $items[0]->fresh()->stock_actual)->toBe($stockDespuesBarra)
        ->and(InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->count())->toBe(1)
        ->and((float) InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->sum('cantidad'))->toBe(-3.0);
});

test('fallo en segundo insumo revierte stock movimientos reservas e indicador del detalle', function () {
    [$producto, $items] = invSaleProductWithRecipe('INV-SALE-ROLLBACK', [
        ['codigo' => 'INV-SALE-OK', 'stock' => 20, 'cantidad' => 2, 'costo' => 5],
        ['codigo' => 'INV-SALE-FAIL', 'stock' => 1, 'cantidad' => 3, 'costo' => 7],
    ]);
    [$orden, $detalle] = invSaleOrderDetail($producto, 1);
    $user = invSaleUser();

    InventarioReserva::query()->create([
        'orden_detalle_id' => $detalle->id,
        'inventario_item_id' => $items[0]->id,
        'inventario_ubicacion_id' => $items[0]->inventario_ubicacion_id,
        'cantidad' => 2,
        'estado' => 'ACTIVA',
        'reservada_at' => now(),
    ]);
    $items[0]->update(['stock_reservado' => 2]);

    expect(fn () => app(InventarioService::class)->descontarDetalles([$detalle], $orden, $user->id))
        ->toThrow(ValidationException::class);

    expect((float) $items[0]->fresh()->stock_actual)->toBe(20.0)
        ->and((float) $items[0]->fresh()->stock_reservado)->toBe(2.0)
        ->and((float) $items[1]->fresh()->stock_actual)->toBe(1.0)
        ->and(InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->count())->toBe(0)
        ->and(InventarioReserva::query()->where('orden_detalle_id', $detalle->id)->where('estado', 'ACTIVA')->count())->toBe(1)
        ->and($detalle->fresh()->inventario_descontado_at)->toBeNull();
});

test('producto sin receta conserva comportamiento y no genera salidas', function () {
    [$stationOne] = invSaleStations();
    $producto = invSaleProduct('INV-SALE-SIN-RECETA', $stationOne);
    [$orden, $detalle] = invSaleOrderDetail($producto, 1, $stationOne);

    app(InventarioService::class)->descontarDetalles([$detalle], $orden, invSaleUser()->id);

    expect($detalle->fresh()->inventario_descontado_at)->not->toBeNull()
        ->and(InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->count())->toBe(0)
        ->and(MovimientoSistema::query()
            ->where('accion', 'VENTA_SIN_RECETA')
            ->where('registro_tipo', OrdenDetalle::class)
            ->where('registro_id', $detalle->id)
            ->count())->toBe(1);
});

test('producto sin control de inventario no genera salidas incorrectas aunque se repita la solicitud', function () {
    [$stationOne] = invSaleStations();
    $producto = invSaleProduct('INV-SALE-SIN-CONTROL', $stationOne);
    $producto->update(['inventario_item_id' => null, 'cantidad_inventario' => 0]);
    [$orden, $detalle] = invSaleOrderDetail($producto, 1, $stationOne);

    app(InventarioService::class)->descontarDetalles([$detalle], $orden, invSaleUser()->id);
    app(InventarioService::class)->descontarDetalles([OrdenDetalle::query()->findOrFail($detalle->id)], $orden, invSaleUser()->id);

    expect($detalle->fresh()->inventario_descontado_at)->not->toBeNull()
        ->and(InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->count())->toBe(0);
});

/**
 * @return array{0: EstacionPreparacion, 1: EstacionPreparacion}
 */
function invSaleStations(): array
{
    return [
        EstacionPreparacion::query()->where('codigo', 'ESTACION_1')->firstOrFail(),
        EstacionPreparacion::query()->where('codigo', 'BARRA')->firstOrFail(),
    ];
}

function invSaleUser(string $email = 'usuario2@example.com'): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

/**
 * @param  array<int, array{codigo: string, stock: float|int, cantidad: float|int, costo: float|int}>  $receta
 * @param  array<int, EstacionPreparacion>|null  $stations
 * @return array{0: Producto, 1: array<int, InventarioItem>}
 */
function invSaleProductWithRecipe(string $codigo, array $receta, ?array $stations = null): array
{
    [$stationOne] = invSaleStations();
    $producto = invSaleProduct($codigo, $stations[0] ?? $stationOne);
    $items = [];

    foreach ($receta as $linea) {
        $item = invSaleItem($linea['codigo'], (float) $linea['stock'], (float) $linea['costo']);
        $items[] = $item;
        $producto->recetas()->create([
            'inventario_item_id' => $item->id,
            'cantidad' => (float) $linea['cantidad'],
            'unidad_medida' => $item->unidad_medida,
            'merma_porcentaje' => 0,
            'activo' => true,
        ]);
    }

    if ($stations) {
        $producto->preparationStations()->sync(collect($stations)->pluck('id')->all());
    }

    return [$producto->fresh(['recetas.item', 'preparationStations']), $items];
}

function invSaleProduct(string $codigo, EstacionPreparacion $station): Producto
{
    $categoria = Categoria::query()->firstOrCreate(
        ['nombre' => 'Inventario pruebas'],
        [
            'estacion_preparacion_id' => $station->id,
            'orden' => 900,
            'activa' => true,
        ],
    );

    $producto = Producto::query()->create([
        'categoria_id' => $categoria->id,
        'estacion_preparacion_id' => $station->id,
        'codigo_interno' => $codigo.'-'.Str::upper(Str::random(5)),
        'nombre' => 'Producto '.$codigo,
        'precio' => 100,
        'impuesto_porcentaje' => 0,
        'disponible' => true,
        'activo' => true,
    ]);

    $producto->preparationStations()->sync([$station->id]);

    return $producto->fresh(['preparationStations']);
}

function invSaleItem(string $codigo, float $stock, float $costo): InventarioItem
{
    $unidad = InventarioUnidad::query()->where('codigo', 'piezas')->firstOrFail();
    $categoria = InventarioCategoria::query()->firstOrFail();
    $ubicacion = InventarioUbicacion::query()->first();

    return InventarioItem::query()->create([
        'codigo' => $codigo.'-'.Str::upper(Str::random(5)),
        'nombre' => 'Insumo '.$codigo,
        'inventario_categoria_id' => $categoria->id,
        'categoria' => $categoria->nombre,
        'unidad_base_id' => $unidad->id,
        'unidad_medida' => 'piezas',
        'inventario_ubicacion_id' => $ubicacion?->id,
        'ubicacion' => $ubicacion?->nombre,
        'stock_actual' => $stock,
        'stock_reservado' => 0,
        'stock_minimo' => 0,
        'stock_maximo' => 1000,
        'costo_unitario' => $costo,
        'activo' => true,
    ]);
}

/**
 * @return array{0: Orden, 1: OrdenDetalle}
 */
function invSaleOrderDetail(Producto $producto, int $cantidad, ?EstacionPreparacion $station = null): array
{
    $station ??= invSaleStations()[0];
    $user = invSaleUser();
    $orden = Orden::query()->create([
        'folio' => 'ORD-INV-'.Str::upper(Str::random(8)),
        'mesero_id' => $user->id,
        'numero_personas' => 1,
        'estado' => 'ENVIADA',
        'subtotal' => $cantidad * (float) $producto->precio,
        'impuestos' => 0,
        'total' => $cantidad * (float) $producto->precio,
        'saldo_pendiente' => $cantidad * (float) $producto->precio,
        'abierta_at' => now(),
        'enviada_at' => now(),
    ]);

    $detalle = $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $station->id,
        'cantidad' => $cantidad,
        'precio_unitario' => $producto->precio,
        'impuesto_porcentaje' => 0,
        'total' => $cantidad * (float) $producto->precio,
        'estado' => 'LISTO',
        'enviado_at' => now(),
        'listo_at' => now(),
        'numero_envio' => 1,
    ]);

    return [$orden, $detalle];
}
