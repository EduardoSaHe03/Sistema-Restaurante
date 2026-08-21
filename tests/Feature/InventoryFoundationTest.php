<?php

use App\Http\Controllers\Admin\InventarioController;
use App\Models\InventarioCategoria;
use App\Models\InventarioDocumento;
use App\Models\InventarioItem;
use App\Models\InventarioMovimiento;
use App\Models\InventarioUbicacion;
use App\Models\InventarioUnidad;
use App\Models\Producto;
use App\Services\InventarioService;
use App\Services\RecipeCostService;
use Carbon\Carbon;
use Carbon\CarbonInterface;

test('convierte kilogramos a gramos usando catalogo de unidades', function () {
    seedInventoryFoundationCatalogs();

    $cantidad = app(InventarioService::class)->convertirUnidad(15, 'kilogramos', 'gramos');

    expect($cantidad)->toBe(15000.0);
});

test('calcula costo promedio ponderado al entrar compras', function () {
    seedInventoryFoundationCatalogs();
    $gramos = InventarioUnidad::query()->where('codigo', 'gramos')->firstOrFail();
    $categoria = InventarioCategoria::query()->firstOrFail();
    $ubicacion = InventarioUbicacion::query()->firstOrFail();

    $item = InventarioItem::query()->create([
        'codigo' => 'ARR-TEST',
        'nombre' => 'Arrachera test',
        'inventario_categoria_id' => $categoria->id,
        'categoria' => $categoria->nombre,
        'unidad_base_id' => $gramos->id,
        'unidad_compra_preferida_id' => $gramos->id,
        'unidad_medida' => 'gramos',
        'inventario_ubicacion_id' => $ubicacion->id,
        'ubicacion' => $ubicacion->nombre,
        'stock_actual' => 5000,
        'stock_reservado' => 0,
        'stock_minimo' => 1000,
        'stock_maximo' => 20000,
        'costo_unitario' => 0.18,
        'activo' => true,
    ]);

    app(InventarioService::class)->mover($item, 'ENTRADA_COMPRA', 15000, [
        'costo_unitario' => 0.20,
        'concepto' => 'Compra test',
    ]);

    expect((float) $item->fresh()->costo_unitario)->toBe(0.195);
});

test('reserva stock sin modificar stock fisico', function () {
    seedInventoryFoundationCatalogs();
    $unidad = InventarioUnidad::query()->where('codigo', 'piezas')->firstOrFail();
    $categoria = InventarioCategoria::query()->firstOrFail();

    $item = InventarioItem::query()->create([
        'codigo' => 'REF-TEST',
        'nombre' => 'Refresco test',
        'inventario_categoria_id' => $categoria->id,
        'categoria' => $categoria->nombre,
        'unidad_base_id' => $unidad->id,
        'unidad_medida' => 'piezas',
        'stock_actual' => 10,
        'stock_reservado' => 0,
        'stock_minimo' => 2,
        'stock_maximo' => 24,
        'costo_unitario' => 12,
        'activo' => true,
    ]);

    $reserva = app(InventarioService::class)->reservar($item, 3);

    expect((float) $item->fresh()->stock_actual)->toBe(10.0)
        ->and((float) $item->fresh()->stock_reservado)->toBe(3.0)
        ->and((float) $item->fresh()->stock_disponible)->toBe(7.0);

    app(InventarioService::class)->liberarReserva($reserva);

    expect((float) $item->fresh()->stock_reservado)->toBe(0.0);
});

test('calcula costo de receta con merma y congela historial', function () {
    seedInventoryFoundationCatalogs();
    $gramos = InventarioUnidad::query()->where('codigo', 'gramos')->firstOrFail();
    $categoria = InventarioCategoria::query()->firstOrFail();

    $item = InventarioItem::query()->create([
        'codigo' => 'CAM-TEST',
        'nombre' => 'Camaron test',
        'inventario_categoria_id' => $categoria->id,
        'categoria' => $categoria->nombre,
        'unidad_base_id' => $gramos->id,
        'unidad_compra_preferida_id' => $gramos->id,
        'unidad_medida' => 'gramos',
        'stock_actual' => 10000,
        'stock_reservado' => 0,
        'stock_minimo' => 1000,
        'stock_maximo' => 20000,
        'costo_unitario' => 0.20,
        'activo' => true,
    ]);

    $producto = Producto::query()->create([
        'nombre' => 'Pasta test',
        'precio' => 200,
        'costo_aproximado' => 0,
        'impuesto_porcentaje' => 0,
        'disponible' => true,
        'activo' => true,
    ]);

    $producto->recetas()->create([
        'inventario_item_id' => $item->id,
        'cantidad' => 250,
        'unidad_medida' => 'gramos',
        'merma_porcentaje' => 5,
        'activo' => true,
    ]);

    $calculo = app(RecipeCostService::class)->actualizarProducto($producto, null, 'Test de costeo');

    expect($calculo['costo_total'])->toBe(52.6316)
        ->and((float) $producto->fresh()->costo_receta_actual)->toBe(52.6316)
        ->and((float) $producto->fresh()->margen_porcentaje_actual)->toBe(73.68)
        ->and($producto->fresh()->costosHistorial()->count())->toBe(1);
});

test('lista de compras pondera ventas recientes y adapta arrachera contra rib eye', function () {
    Carbon::setTestNow(Carbon::parse('2026-08-05 12:00:00'));
    seedInventoryFoundationCatalogs();
    $gramos = InventarioUnidad::query()->where('codigo', 'gramos')->firstOrFail();
    $categoria = InventarioCategoria::query()->firstOrFail();

    $arrachera = inventoryFoundationItem('ARRACHERA-AUTO', 'Arrachera', $gramos->id, $categoria->id);
    $ribEye = inventoryFoundationItem('RIBEYE-AUTO', 'Rib eye', $gramos->id, $categoria->id);

    inventoryFoundationSaleMovement($arrachera, 14000, now()->subDays(1));
    inventoryFoundationSaleMovement($arrachera, 11000, now()->subDays(8));
    inventoryFoundationSaleMovement($arrachera, 9000, now()->subDays(15));
    inventoryFoundationPendingPurchase($arrachera, 'REVISION', 1, 'pieza', 2000, 'gramos');
    inventoryFoundationPendingPurchase($arrachera, 'CONFIRMADO', 1, 'pieza', 2000, 'gramos');
    inventoryFoundationPendingPurchase($arrachera, 'CANCELADO', 1, 'pieza', 2000, 'gramos');

    inventoryFoundationSaleMovement($ribEye, 5000, now()->subDays(1));
    inventoryFoundationSaleMovement($ribEye, 7500, now()->subDays(8));
    inventoryFoundationSaleMovement($ribEye, 10000, now()->subDays(15));
    inventoryFoundationPendingPurchase($ribEye, 'REVISION', 1, 'pieza', 1, 'piezas');

    $metodo = new ReflectionMethod(InventarioController::class, 'sugerenciasCompra');
    $metodo->setAccessible(true);
    $sugerencias = $metodo->invoke(app(InventarioController::class), 21, 7, 0.0)->keyBy(fn ($linea) => $linea->item->id);

    $lineaArrachera = $sugerencias->get($arrachera->id);
    $lineaRibEye = $sugerencias->get($ribEye->id);

    expect($lineaArrachera)->not->toBeNull()
        ->and($lineaRibEye)->not->toBeNull()
        ->and($lineaArrachera->tendencia)->toBe('Aumentando')
        ->and($lineaRibEye->tendencia)->toBe('Disminuyendo')
        ->and((float) $lineaArrachera->cantidad_recomendada)->toBeGreaterThan((float) $lineaRibEye->cantidad_recomendada)
        ->and((float) $lineaArrachera->stock_actual)->toBe(0.0)
        ->and((float) $lineaArrachera->compras_pendientes)->toBe(2000.0)
        ->and((float) $lineaRibEye->compras_pendientes)->toBe(0.0);

    Carbon::setTestNow();
});

function seedInventoryFoundationCatalogs(): void
{
    foreach ([
        ['codigo' => 'gramos', 'nombre' => 'Gramo', 'abreviatura' => 'g', 'dimension' => 'PESO', 'factor_base' => 1, 'es_base' => true],
        ['codigo' => 'kilogramos', 'nombre' => 'Kilogramo', 'abreviatura' => 'kg', 'dimension' => 'PESO', 'factor_base' => 1000, 'es_base' => false],
        ['codigo' => 'piezas', 'nombre' => 'Pieza', 'abreviatura' => 'pz', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => true],
    ] as $unidad) {
        InventarioUnidad::query()->updateOrCreate(['codigo' => $unidad['codigo']], $unidad + ['activa' => true]);
    }

    InventarioCategoria::query()->updateOrCreate(['nombre' => 'GENERAL'], ['activa' => true]);
    InventarioUbicacion::query()->updateOrCreate(['nombre' => 'Almacen principal'], ['tipo' => 'ALMACEN', 'activa' => true]);
}

function inventoryFoundationItem(string $codigo, string $nombre, int $unidadId, int $categoriaId): InventarioItem
{
    return InventarioItem::query()->create([
        'codigo' => $codigo,
        'nombre' => $nombre,
        'inventario_categoria_id' => $categoriaId,
        'categoria' => 'GENERAL',
        'unidad_base_id' => $unidadId,
        'unidad_compra_preferida_id' => $unidadId,
        'unidad_medida' => 'gramos',
        'stock_actual' => 0,
        'stock_reservado' => 0,
        'stock_minimo' => 0,
        'stock_maximo' => 1000000,
        'costo_unitario' => 0.20,
        'activo' => true,
    ]);
}

function inventoryFoundationSaleMovement(InventarioItem $item, float $cantidad, CarbonInterface $movidoAt): void
{
    InventarioMovimiento::query()->create([
        'inventario_item_id' => $item->id,
        'tipo' => 'SALIDA_VENTA',
        'referencia' => 'VENTA-TEST',
        'concepto' => 'Venta de prueba para sugerencias',
        'cantidad' => -$cantidad,
        'stock_antes' => $cantidad,
        'stock_despues' => 0,
        'costo_unitario' => 0.20,
        'importe' => round($cantidad * 0.20, 2),
        'movido_at' => $movidoAt,
    ]);
}

function inventoryFoundationPendingPurchase(
    InventarioItem $item,
    string $estado,
    float $cantidad,
    string $unidad,
    ?float $cantidadPresentacion = null,
    ?string $unidadPresentacion = null
): void {
    $documento = InventarioDocumento::query()->create([
        'tipo' => 'COMPRA',
        'estado' => $estado,
        'nombre_original' => 'compra-'.$estado.'.jpg',
        'ruta_archivo' => 'inventario-documentos/testing/compra-'.$estado.'.jpg',
        'mime_type' => 'image/jpeg',
        'tamano' => 1,
    ]);

    $documento->lineas()->create([
        'inventario_item_id' => $item->id,
        'descripcion_original' => $item->nombre,
        'cantidad' => $cantidad,
        'unidad' => $unidad,
        'cantidad_presentacion' => $cantidadPresentacion,
        'unidad_presentacion' => $unidadPresentacion,
        'confianza' => 90,
        'requiere_revision' => false,
    ]);
}
