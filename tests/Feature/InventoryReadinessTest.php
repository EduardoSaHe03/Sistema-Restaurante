<?php

use App\Models\InventarioConteo;
use App\Models\InventarioItem;
use App\Models\InventarioMovimiento;
use App\Models\MovimientoSistema;
use App\Models\ProductoReceta;
use App\Services\InventarioService;
use App\Services\InventoryReadinessService;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;
use App\Models\Categoria;
use App\Models\EstacionPreparacion;
use App\Models\Orden;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('inventory auditor is read only and reports incomplete operation', function () {
    $before = [
        'items' => DB::table('inventario_items')->count(),
        'recipes' => DB::table('producto_recetas')->count(),
        'movements' => DB::table('inventario_movimientos')->count(),
    ];

    $this->artisan('restaurante:auditar-inventario')
        ->assertSuccessful()
        ->expectsOutputToContain('AUDITORIA INVENTARIO')
        ->expectsOutputToContain('INVENTARIO PARA PRODUCCION: INCOMPLETO');

    expect(DB::table('inventario_items')->count())->toBe($before['items'])
        ->and(DB::table('producto_recetas')->count())->toBe($before['recipes'])
        ->and(DB::table('inventario_movimientos')->count())->toBe($before['movements']);
});

test('recipe states distinguish missing incomplete and valid recipes', function () {
    [$productoSinReceta] = f3aProductWithRecipe('INV-READINESS-SIN', []);
    $service = app(InventoryReadinessService::class);

    expect($service->recipeStatus($productoSinReceta)['status'])->toBe(InventoryReadinessService::SIN_RECETA);

    [$productoIncompleto, $items] = f3aProductWithRecipe('INV-READINESS-ZERO', [
        ['codigo' => 'INV-READINESS-ZERO-ITEM', 'stock' => 10, 'cantidad' => 0, 'costo' => 1],
    ]);

    expect($service->recipeStatus($productoIncompleto)['status'])->toBe(InventoryReadinessService::RECETA_INCOMPLETA);

    $productoIncompleto->recetas()->update(['cantidad' => 1]);

    expect($service->recipeStatus($productoIncompleto->fresh(['recetas.item']))['status'])->toBe(InventoryReadinessService::RECETA_VALIDA);

    $items[0]->update(['activo' => false]);

    expect($service->recipeStatus($productoIncompleto->fresh(['recetas.item']))['status'])->toBe(InventoryReadinessService::RECETA_INCOMPLETA);
});

test('unit conversions are universal only inside compatible dimensions', function () {
    $service = app(InventoryReadinessService::class);

    expect($service->canConvert(1, 'kilogramos', 'gramos'))->toBe(1000.0)
        ->and($service->canConvert(1, 'litros', 'mililitros'))->toBe(1000.0);

    expect(fn () => $service->canConvert(1, 'piezas', 'gramos'))
        ->toThrow(ValidationException::class);
});

test('sale without recipe does not create fake consumption and is auditable once', function () {
    [$station] = f3aStations();
    $producto = f3aProduct('INV-READINESS-SALE-NO-RECIPE', $station);
    [$orden, $detalle] = f3aOrderDetail($producto, 2, $station);
    $user = f3aUser();

    app(InventarioService::class)->descontarDetalles([$detalle], $orden, $user->id);
    app(InventarioService::class)->descontarDetalles([$detalle->fresh()], $orden, $user->id);

    expect(InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->count())->toBe(0)
        ->and(MovimientoSistema::query()->where('accion', 'VENTA_SIN_RECETA')->where('registro_id', $detalle->id)->count())->toBe(1);
});

test('incomplete recipe does not block sale and does not consume inventory', function () {
    [$producto] = f3aProductWithRecipe('INV-READINESS-INCOMPLETE-SALE', [
        ['codigo' => 'INV-READINESS-INCOMPLETE-ITEM', 'stock' => 10, 'cantidad' => -1, 'costo' => 1],
    ]);
    [$orden, $detalle] = f3aOrderDetail($producto, 1);

    app(InventarioService::class)->descontarDetalles([$detalle], $orden, f3aUser()->id);

    expect($detalle->fresh()->inventario_descontado_at)->not->toBeNull()
        ->and(InventarioMovimiento::query()->where('orden_detalle_id', $detalle->id)->where('tipo', 'SALIDA_VENTA')->count())->toBe(0)
        ->and(MovimientoSistema::query()->where('accion', 'VENTA_SIN_RECETA')->where('registro_id', $detalle->id)->exists())->toBeTrue();
});

test('negative stock and missing cost are reported by verifier', function () {
    $item = f3aItem('INV-READINESS-NEGATIVE', 1, 1);
    $item->update(['stock_actual' => -1, 'costo_unitario' => null]);

    $this->artisan('restaurante:verificar-inventario')
        ->assertFailed()
        ->expectsOutputToContain('OPERACION INVENTARIO: INCOMPLETA')
        ->expectsOutputToContain('insumos con stock negativo')
        ->expectsOutputToContain('insumos sin costo');
});

test('initial production count is protected and cannot be duplicated', function () {
    $admin = f3aUser();
    $item = f3aItem('INV-READINESS-COUNT', 1, 1);
    $payload = [
        'request_uuid' => (string) Str::uuid(),
        'tipo' => 'INICIAL_PRODUCCION',
        'detalles' => [[
            'inventario_item_id' => $item->id,
            'stock_fisico' => 1,
            'unidad_capturada' => $item->unidad_medida,
        ]],
    ];

    $this->actingAs($admin)->post(route('admin.inventario.conteos.store', [
        'current_team' => $admin->currentTeam,
    ]), $payload)->assertSessionHasNoErrors();

    $conteo = InventarioConteo::query()->where('tipo', 'INICIAL_PRODUCCION')->firstOrFail();

    expect($conteo->protegido)->toBeTrue();

    $payload['request_uuid'] = (string) Str::uuid();
    $this->actingAs($admin)->post(route('admin.inventario.conteos.store', [
        'current_team' => $admin->currentTeam,
    ]), $payload)->assertSessionHasErrors('tipo');
});

test('recipe CSV import dry run validates but does not write and rejects invalid units', function () {
    [$producto, $items] = f3aProductWithRecipe('INV-READINESS-IMPORT', []);
    $item = $items[0] ?? f3aItem('INV-READINESS-IMPORT-ITEM', 10, 1);
    $path = storage_path('framework/testing/recetas-import.csv');
    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0777, true);
    }

    file_put_contents($path, "PRODUCTO,INSUMO,CANTIDAD,UNIDAD\n{$producto->nombre},{$item->nombre},1,piezas\n");

    $before = ProductoReceta::query()->count();
    $this->artisan('restaurante:importar-recetas', ['archivo' => $path])
        ->assertSuccessful()
        ->expectsOutputToContain('Dry-run completo');

    expect(ProductoReceta::query()->count())->toBe($before);

    file_put_contents($path, "PRODUCTO,INSUMO,CANTIDAD,UNIDAD\n{$producto->nombre},No existe,1,unidad-rara\n");

    $this->artisan('restaurante:importar-recetas', ['archivo' => $path])
        ->assertFailed()
        ->expectsOutputToContain('unidad invalida');
});

function f3aUser(string $email = 'usuario2@example.com'): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function f3aStations(): array
{
    return [
        EstacionPreparacion::query()->where('codigo', 'ESTACION_1')->firstOrFail(),
        EstacionPreparacion::query()->where('codigo', 'BARRA')->firstOrFail(),
    ];
}

function f3aProduct(string $codigo, EstacionPreparacion $station): Producto
{
    $categoria = Categoria::query()->firstOrCreate(
        ['nombre' => 'Inventario F3A'],
        ['estacion_preparacion_id' => $station->id, 'orden' => 901, 'activa' => true],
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

function f3aItem(string $codigo, float $stock, float $costo): InventarioItem
{
    $unidad = DB::table('inventario_unidades')->where('codigo', 'piezas')->first();
    $categoria = DB::table('inventario_categorias')->first();
    $ubicacion = DB::table('inventario_ubicaciones')->first();

    return InventarioItem::query()->create([
        'codigo' => $codigo.'-'.Str::upper(Str::random(5)),
        'nombre' => 'Insumo '.$codigo,
        'inventario_categoria_id' => $categoria?->id,
        'categoria' => $categoria?->nombre ?? 'GENERAL',
        'unidad_base_id' => $unidad?->id,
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

function f3aProductWithRecipe(string $codigo, array $receta): array
{
    [$station] = f3aStations();
    $producto = f3aProduct($codigo, $station);
    $items = [];

    foreach ($receta as $linea) {
        $item = f3aItem($linea['codigo'], (float) $linea['stock'], (float) $linea['costo']);
        $items[] = $item;
        $producto->recetas()->create([
            'inventario_item_id' => $item->id,
            'cantidad' => (float) $linea['cantidad'],
            'unidad_medida' => $item->unidad_medida,
            'merma_porcentaje' => 0,
            'activo' => true,
        ]);
    }

    return [$producto->fresh(['recetas.item', 'preparationStations']), $items];
}

function f3aOrderDetail(Producto $producto, int $cantidad, ?EstacionPreparacion $station = null): array
{
    $station ??= f3aStations()[0];
    $user = f3aUser();
    $orden = Orden::query()->create([
        'folio' => 'ORD-F3A-'.Str::upper(Str::random(8)),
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
