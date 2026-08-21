<?php

use App\Models\Caja;
use App\Models\EstacionPreparacion;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('seeders create the restaurant core catalog', function () {
    expect(EstacionPreparacion::query()->where('codigo', 'COCINA')->exists())->toBeTrue()
        ->and(EstacionPreparacion::query()->where('codigo', 'BARRA')->exists())->toBeTrue()
        ->and(Mesa::query()->count())->toBeGreaterThan(0)
        ->and(Producto::query()->where('codigo_interno', 'HAMB_ESPECIAL')->exists())->toBeTrue()
        ->and(MetodoPago::query()->where('codigo', 'EFECTIVO')->exists())->toBeTrue();
});

test('order details keep independent station and preparation states', function () {
    $orden = crearOrdenDemo();

    $cocina = EstacionPreparacion::query()->where('codigo', 'COCINA')->firstOrFail();
    $barra = EstacionPreparacion::query()->where('codigo', 'BARRA')->firstOrFail();
    $hamburguesa = Producto::query()->where('codigo_interno', 'HAMB_ESPECIAL')->firstOrFail();
    $mojito = Producto::query()->where('codigo_interno', 'MOJITO')->firstOrFail();

    $detalleCocina = $orden->detalles()->create([
        'producto_id' => $hamburguesa->id,
        'estacion_preparacion_id' => $cocina->id,
        'cantidad' => 2,
        'precio_unitario' => $hamburguesa->precio,
        'impuesto_porcentaje' => 16,
        'total' => 290,
        'estado' => 'PREPARANDO',
        'enviado_at' => now(),
    ]);

    $detalleBarra = $orden->detalles()->create([
        'producto_id' => $mojito->id,
        'estacion_preparacion_id' => $barra->id,
        'cantidad' => 2,
        'precio_unitario' => $mojito->precio,
        'impuesto_porcentaje' => 16,
        'total' => 190,
        'estado' => 'LISTO',
        'enviado_at' => now(),
        'listo_at' => now(),
    ]);

    expect($orden->detallesParaEstacion('COCINA')->count())->toBe(1)
        ->and($orden->detallesParaEstacion('BARRA')->count())->toBe(1)
        ->and($detalleCocina->fresh()->estado)->toBe('PREPARANDO')
        ->and($detalleBarra->fresh()->estado)->toBe('LISTO');
});

test('payments support mixed methods linked to a cash register', function () {
    $orden = crearOrdenDemo([
        'subtotal' => 1250,
        'impuestos' => 0,
        'total' => 1250,
        'saldo_pendiente' => 0,
        'estado' => 'PAGADA',
    ]);

    $cajero = User::query()->where('email', 'usuario4@example.com')->firstOrFail();
    $caja = Caja::query()->create([
        'cajero_id' => $cajero->id,
        'estado' => 'ABIERTA',
        'turno' => 'VESPERTINO',
        'fondo_inicial' => 1000,
        'abierta_at' => now(),
    ]);

    $pago = Pago::query()->create([
        'orden_id' => $orden->id,
        'caja_id' => $caja->id,
        'cajero_id' => $cajero->id,
        'folio' => 'PAGO-TEST-001',
        'subtotal' => 1250,
        'total_pagado' => 1250,
        'cambio' => 0,
        'pagado_at' => now(),
    ]);

    $efectivo = MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail();
    $tarjeta = MetodoPago::query()->where('codigo', 'TARJETA')->firstOrFail();

    $pago->detalles()->create([
        'metodo_pago_id' => $efectivo->id,
        'monto' => 500,
        'recibido' => 500,
    ]);

    $pago->detalles()->create([
        'metodo_pago_id' => $tarjeta->id,
        'monto' => 750,
        'referencia' => 'AUTH-123',
    ]);

    expect($pago->detalles()->count())->toBe(2)
        ->and((float) $pago->detalles()->sum('monto'))->toBe(1250.0)
        ->and($pago->caja->is($caja))->toBeTrue();
});

/**
 * @param  array<string, mixed>  $overrides
 */
function crearOrdenDemo(array $overrides = []): Orden
{
    $mesero = User::query()->where('email', 'usuario5@example.com')->firstOrFail();
    $mesa = Mesa::query()->where('numero', '1')->firstOrFail();

    return Orden::query()->create([
        ...[
            'folio' => 'ORD-TEST-'.fake()->unique()->numberBetween(1000, 9999),
            'mesa_id' => $mesa->id,
            'mesero_id' => $mesero->id,
            'numero_personas' => 4,
            'estado' => 'ENVIADA',
            'subtotal' => 0,
            'impuestos' => 0,
            'total' => 0,
            'saldo_pendiente' => 0,
            'abierta_at' => now(),
            'enviada_at' => now(),
        ],
        ...$overrides,
    ]);
}
