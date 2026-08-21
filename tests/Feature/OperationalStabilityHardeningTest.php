<?php

use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Dispositivo;
use App\Models\EstacionPreparacion;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\Modificador;
use App\Models\MovimientoSistema;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\OrdenEntrega;
use App\Models\Pago;
use App\Models\OrderItemStationStatus;
use App\Models\Producto;
use App\Models\TerminalCaja;
use App\Models\Ticket;
use App\Models\User;
use App\Support\SafeRealtime;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('admin double send does not duplicate dispatch or station state', function () {
    $admin = stabilityUser('usuario2@example.com');
    [$orden, $detalle] = stabilityTableOrder();

    $first = $this->actingAs($admin)->post(route('admin.mesas-control.enviar-orden', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));

    $second = $this->actingAs($admin)->post(route('admin.mesas-control.enviar-orden', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));

    $first->assertRedirect(route('admin.mesas-control.index', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden->id,
    ]));
    $second->assertRedirect(route('admin.mesas-control.productos', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden->id,
    ]));
    $second->assertSessionHas('error', 'No hay productos nuevos por enviar.');

    expect($detalle->fresh()->estado)->toBe('ENVIADO')
        ->and((int) $detalle->fresh()->numero_envio)->toBe(1)
        ->and(OrderItemStationStatus::query()->where('order_item_id', $detalle->id)->count())->toBe(1)
        ->and($orden->fresh()->estado)->toBe('ENVIADA');
});

test('printed table account is locked and repeated print does not create a second original', function () {
    $admin = stabilityUser('usuario2@example.com');
    [$orden, $detalle, $producto] = stabilityTableOrder();

    $first = $this->actingAs($admin)->get(route('admin.mesas-control.imprimir', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));
    $second = $this->actingAs($admin)->get(route('admin.mesas-control.imprimir', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));

    $first->assertOk();
    $second->assertOk();

    expect((bool) $orden->fresh()->cuenta_bloqueada)->toBeTrue()
        ->and((int) $orden->fresh()->ticket_impresiones_count)->toBe(1)
        ->and(Ticket::query()->where('orden_id', $orden->id)->where('tipo', 'ORIGINAL')->count())->toBe(1)
        ->and(MovimientoSistema::query()
            ->where('accion', 'IMPRESION_SOLICITADA_NAVEGADOR')
            ->where('registro_tipo', Ticket::class)
            ->whereIn('registro_id', Ticket::query()->where('orden_id', $orden->id)->select('id'))
            ->count())->toBe(1);

    $blocked = $this->actingAs($admin)
        ->from(route('admin.mesas-control.productos', ['current_team' => $admin->currentTeam, 'orden' => $orden]))
        ->post(route('admin.mesas-control.agregar-producto', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]), [
            'producto_id' => $producto->id,
            'cantidad' => 1,
        ]);

    $blocked->assertSessionHasErrors('orden');
    expect((int) $detalle->fresh()->cantidad)->toBe(1);
});

test('authorized reopen unlocks account and allows modifications again', function () {
    $admin = stabilityUser('usuario2@example.com');
    [$orden, $detalle, $producto] = stabilityTableOrder();

    $this->actingAs($admin)->get(route('admin.mesas-control.imprimir', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]))->assertOk();

    $reopen = $this->actingAs($admin)->post(route('admin.mesas-control.reabrir', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]), [
        'admin_login' => 'usuario2@example.com',
        'admin_password' => 'password',
        'motivo' => 'Prueba controlada P5',
    ]);

    $reopen->assertRedirect();
    $reopen->assertSessionHasNoErrors();
    expect((bool) $orden->fresh()->cuenta_bloqueada)->toBeFalse()
        ->and($orden->fresh()->estado)->toBe('BORRADOR');

    $add = $this->actingAs($admin)->post(route('admin.mesas-control.agregar-producto', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 1,
    ]);

    $add->assertRedirect();
    $add->assertSessionHasNoErrors();
    expect((int) $detalle->fresh()->cantidad)->toBe(2);
});

test('another waiter cannot take over an occupied table by posting open twice', function () {
    $cajero = stabilityUser('usuario4@example.com');
    stabilityOpenCashRegister($cajero);
    $meseroA = stabilityUser('usuario5@example.com');
    $meseroB = User::query()->create([
        'name' => 'Mesero Fase 6',
        'email' => 'usuario14@example.com',
        'password' => bcrypt('Password-Fase6-123!'),
        'role_id' => $meseroA->role_id,
        'current_team_id' => $meseroA->current_team_id,
    ]);
    $meseroB->teams()->syncWithoutDetaching([
        $meseroA->current_team_id => ['role' => 'member'],
    ]);
    $mesa = Mesa::query()->where('activa', true)->where('estado', 'DISPONIBLE')->firstOrFail();

    $first = $this->actingAs($meseroA)->post(route('mesero.abrir-mesa', [
        'current_team' => $meseroA->currentTeam,
        'mesa' => $mesa,
    ]), ['numero_personas' => 2]);

    $second = $this->actingAs($meseroB)->post(route('mesero.abrir-mesa', [
        'current_team' => $meseroB->fresh()->currentTeam,
        'mesa' => $mesa,
    ]), ['numero_personas' => 4]);

    $first->assertRedirect(route('mesero.mesa', ['current_team' => $meseroA->currentTeam, 'mesa' => $mesa]));
    $second->assertForbidden();

    expect(Orden::query()->where('mesa_id', $mesa->id)->abiertas()->count())->toBe(1)
        ->and((int) $mesa->fresh()->mesero_id)->toBe((int) $meseroA->id);
});

test('paid table order cannot be modified from another device after cashier closes it', function () {
    $admin = stabilityUser('usuario2@example.com');
    $cajero = stabilityUser('usuario4@example.com');
    [$orden, $detalle, $producto] = stabilityTableOrder();
    $caja = stabilityOpenCashRegister($cajero);
    $efectivo = MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail();

    $orden->update([
        'estado' => 'PAGADA',
        'saldo_pendiente' => 0,
    ]);
    $orden->mesa?->update(['estado' => 'DISPONIBLE']);

    $attempt = $this->actingAs($admin)
        ->from(route('admin.mesas-control.productos', ['current_team' => $admin->currentTeam, 'orden' => $orden]))
        ->post(route('admin.mesas-control.agregar-producto', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]), [
            'producto_id' => $producto->id,
            'cantidad' => 1,
        ]);

    $attempt->assertRedirect();
    $attempt->assertSessionHasErrors('orden');
    expect($orden->fresh()->estado)->toBe('PAGADA')
        ->and((float) $orden->fresh()->saldo_pendiente)->toBe(0.0)
        ->and((int) $detalle->fresh()->cantidad)->toBe(1);
});

test('waiter review keeps equal products as independent editable unit rows', function () {
    config(['broadcasting.default' => 'null']);

    $cajero = stabilityUser('usuario4@example.com');
    stabilityOpenCashRegister($cajero);
    [$orden, $detalleInicial, $producto] = stabilityTableOrder();
    [$proteina, $extras, $opciones] = stabilityAttachModifiers($producto);
    $mesero = $orden->mesero;
    $detalleInicial->delete();

    $add = $this->actingAs($mesero)->post(route('mesero.agregar-producto', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 3,
        'observaciones_unidades' => [
            0 => 'Sin cebolla',
            1 => 'Sin pepinillos',
            2 => 'Salsa aparte',
        ],
        'modificadores_unidades' => [
            0 => ['__present' => '1', $proteina->id => [$opciones['pollo']->id]],
            1 => ['__present' => '1', $proteina->id => [$opciones['pollo']->id]],
            2 => ['__present' => '1', $proteina->id => [$opciones['pollo']->id]],
        ],
    ]);

    $add->assertRedirect();
    $add->assertSessionHasNoErrors();

    $detalles = $orden->fresh()->detalles()
        ->where('estado', 'PENDIENTE')
        ->where('producto_id', $producto->id)
        ->orderBy('id')
        ->get();

    expect($detalles)->toHaveCount(3)
        ->and($detalles->pluck('cantidad')->all())->toBe([1, 1, 1])
        ->and($detalles->pluck('observaciones')->all())->toBe(['Sin cebolla', 'Sin pepinillos', 'Salsa aparte'])
        ->and((float) $orden->fresh()->total)->toBe(300.0);

    $this->actingAs($mesero)->patch(route('mesero.actualizar-detalle', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
        'detalle' => $detalles[1],
    ]), [
        'observaciones' => 'Sin tomate',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($detalles[0]->fresh()->observaciones)->toBe('Sin cebolla')
        ->and($detalles[1]->fresh()->observaciones)->toBe('Sin tomate')
        ->and($detalles[2]->fresh()->observaciones)->toBe('Salsa aparte');

    $this->actingAs($mesero)->delete(route('mesero.eliminar-detalle', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
        'detalle' => $detalles[0],
    ]))->assertRedirect()->assertSessionHasNoErrors();

    expect(OrdenDetalle::query()->whereKey($detalles[0]->id)->exists())->toBeFalse()
        ->and($orden->fresh()->detalles()->where('estado', 'PENDIENTE')->count())->toBe(2);

    $detalleAEditar = $detalles[1]->fresh();
    $this->actingAs($mesero)->patch(route('mesero.actualizar-detalle', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
        'detalle' => $detalleAEditar,
    ]), [
        'cantidad' => 1,
        'observaciones' => $detalleAEditar->observaciones,
        'modificadores_unidades' => [
            0 => [
                '__present' => '1',
                $proteina->id => [$opciones['arrachera']->id],
                $extras->id => [$opciones['extra_tocino']->id],
            ],
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $pendientes = $orden->fresh()->detalles()
        ->where('estado', 'PENDIENTE')
        ->orderBy('id')
        ->get();

    expect($pendientes)->toHaveCount(2)
        ->and($pendientes->pluck('cantidad')->all())->toBe([1, 1])
        ->and($pendientes->where('observaciones', 'Sin tomate')->first()?->modificadores_resumen)
        ->toHaveCount(2)
        ->and((float) $orden->fresh()->total)->toBe(245.0);

    $this->actingAs($mesero)->post(route('mesero.enviar-orden', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]))->assertRedirect()->assertSessionHasNoErrors();

    expect($orden->fresh()->detalles()->where('estado', 'PENDIENTE')->count())->toBe(0)
        ->and($orden->fresh()->detalles()->where('estado', 'ENVIADO')->count())->toBe(2);
});

test('admin can change waiter without changing products totals or sent status', function () {
    $admin = stabilityUser('usuario2@example.com');
    [$orden, $detalle] = stabilityTableOrder();
    $meseroRole = $orden->mesero->role;
    $nuevoMesero = User::query()->create([
        'name' => 'Mesero Cambio Cuenta',
        'email' => 'usuario15@example.com',
        'password' => bcrypt('Password-Cambio-123!'),
        'role_id' => $meseroRole->id,
        'current_team_id' => $admin->current_team_id,
    ]);
    $nuevoMesero->teams()->syncWithoutDetaching([
        $admin->current_team_id => ['role' => 'member'],
    ]);

    $detalle->update([
        'estado' => 'ENVIADO',
        'enviado_at' => now(),
    ]);

    $response = $this->actingAs($admin)->post(route('admin.mesas-control.guardar-cambio-mesero', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]), [
        'mesero_id' => $nuevoMesero->id,
    ]);

    $response->assertRedirect(route('admin.mesas-control.index', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden->id,
    ]));
    $response->assertSessionHasNoErrors();

    expect((int) $orden->fresh()->mesero_id)->toBe((int) $nuevoMesero->id)
        ->and((int) $orden->mesa->fresh()->mesero_id)->toBe((int) $nuevoMesero->id)
        ->and((float) $orden->fresh()->total)->toBe(100.0)
        ->and($detalle->fresh()->estado)->toBe('ENVIADO')
        ->and(MovimientoSistema::query()->where('accion', 'CAMBIAR_MESERO')->where('registro_id', $orden->id)->exists())->toBeTrue()
        ->and($orden->historialEstados()->where('estado_nuevo', 'MESERO_CAMBIADO')->exists())->toBeTrue();
});

test('admin can merge open accounts preserving details modifiers status and traceability', function () {
    $admin = stabilityUser('usuario2@example.com');
    [$destino] = stabilityTableOrder();
    [$origen, $detalleOrigen, $producto] = stabilityTableOrder();
    $mesaOrigen = Mesa::query()
        ->where('activa', true)
        ->whereKeyNot($destino->mesa_id)
        ->firstOrFail();
    $mesaOrigen->update([
        'estado' => 'OCUPADA',
        'mesero_id' => $origen->mesero_id,
        'abierta_at' => now(),
    ]);

    $origen->update([
        'mesa_id' => $mesaOrigen->id,
        'descuento' => 10,
        'propina' => 5,
        'subtotal' => 70,
        'total' => 65,
        'saldo_pendiente' => 65,
    ]);
    $detalleOrigen->update([
        'precio_unitario' => 70,
        'total' => 70,
        'estado' => 'ENVIADO',
        'enviado_at' => now(),
    ]);
    $modificador = $detalleOrigen->modificadores()->create([
        'modificador_id' => null,
        'modificador_opcion_id' => null,
        'nombre_modificador' => 'Salsa',
        'nombre_opcion' => 'Roja',
        'precio_delta' => 0,
        'cantidad' => 1,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.mesas-control.guardar-juntar-cuentas', [
        'current_team' => $admin->currentTeam,
        'orden' => $destino,
    ]), [
        'orden_origen_id' => $origen->id,
    ]);

    $response->assertRedirect(route('admin.mesas-control.index', [
        'current_team' => $admin->currentTeam,
        'orden' => $destino->id,
    ]));
    $response->assertSessionHasNoErrors();

    $destino->refresh();
    $origen->refresh();

    expect($detalleOrigen->fresh()->orden_id)->toBe($destino->id)
        ->and($detalleOrigen->fresh()->estado)->toBe('ENVIADO')
        ->and($modificador->fresh()->orden_detalle_id)->toBe($detalleOrigen->id)
        ->and((float) $destino->subtotal)->toBe(170.0)
        ->and((float) $destino->descuento)->toBe(10.0)
        ->and((float) $destino->propina)->toBe(5.0)
        ->and((float) $destino->total)->toBe(165.0)
        ->and($origen->estado)->toBe('CANCELADA')
        ->and($origen->fusionada_con_orden_id)->toBe($destino->id)
        ->and((float) $origen->total)->toBe(0.0)
        ->and($origen->mesa->fresh()->estado)->toBe('DISPONIBLE')
        ->and(MovimientoSistema::query()->where('accion', 'JUNTAR_CUENTAS')->where('registro_id', $destino->id)->exists())->toBeTrue()
        ->and($destino->historialEstados()->where('estado_nuevo', 'CUENTAS_JUNTADAS')->exists())->toBeTrue()
        ->and($origen->historialEstados()->where('estado_nuevo', 'CUENTA_FUSIONADA')->exists())->toBeTrue();
});

test('admin cannot merge an account with registered payments', function () {
    $admin = stabilityUser('usuario2@example.com');
    $cajero = stabilityUser('usuario4@example.com');
    $caja = stabilityOpenCashRegister($cajero);
    [$destino] = stabilityTableOrder();
    [$origen, $detalleOrigen] = stabilityTableOrder();

    Pago::query()->create([
        'orden_id' => $origen->id,
        'caja_id' => $caja->id,
        'cajero_id' => $cajero->id,
        'folio' => 'PAGO-MERGE-'.Str::upper(Str::random(8)),
        'request_uuid' => (string) Str::uuid(),
        'estado' => 'REGISTRADO',
        'subtotal' => 100,
        'descuento' => 0,
        'propina' => 0,
        'total_pagado' => 100,
        'cambio' => 0,
        'pagado_at' => now(),
    ]);

    $response = $this->actingAs($admin)->from(route('admin.mesas-control.index', [
        'current_team' => $admin->currentTeam,
        'orden' => $destino,
    ]))->post(route('admin.mesas-control.guardar-juntar-cuentas', [
        'current_team' => $admin->currentTeam,
        'orden' => $destino,
    ]), [
        'orden_origen_id' => $origen->id,
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors('orden_origen_id');

    expect($detalleOrigen->fresh()->orden_id)->toBe($origen->id)
        ->and($origen->fresh()->estado)->toBe('BORRADOR')
        ->and($destino->fresh()->detalles()->count())->toBe(1);
});

test('waiter product modifiers are validated globally for required and max rules', function () {
    $cajero = stabilityUser('usuario4@example.com');
    stabilityOpenCashRegister($cajero);
    [$orden, , $producto] = stabilityTableOrder();
    $mesero = $orden->mesero;
    [$proteina, $extras, $opciones] = stabilityAttachModifiers($producto);

    $missingRequired = $this->actingAs($mesero)->post(route('mesero.agregar-producto', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 1,
        'modificadores_unidades' => [
            0 => [
                $extras->id => [$opciones['extra_tocino']->id],
            ],
        ],
    ]);

    $tooManyExtras = $this->actingAs($mesero)->post(route('mesero.agregar-producto', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 1,
        'modificadores_unidades' => [
            0 => [
                $proteina->id => [$opciones['pollo']->id],
                $extras->id => [$opciones['extra_tocino']->id, $opciones['extra_queso']->id],
            ],
        ],
    ]);

    $missingRequired->assertSessionHasErrors('modificadores');
    $tooManyExtras->assertSessionHasErrors('modificadores');
});

test('waiter can add multiple units with different modifiers notes and dynamic price', function () {
    $cajero = stabilityUser('usuario4@example.com');
    stabilityOpenCashRegister($cajero);
    [$orden, , $producto] = stabilityTableOrder();
    $mesero = $orden->mesero;
    [$proteina, $extras, $opciones] = stabilityAttachModifiers($producto);

    $response = $this->actingAs($mesero)->post(route('mesero.agregar-producto', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 2,
        'modificadores_unidades' => [
            0 => [
                $proteina->id => [$opciones['pollo']->id],
                $extras->id => [$opciones['extra_tocino']->id],
            ],
            1 => [
                $proteina->id => [$opciones['arrachera']->id],
            ],
        ],
        'observaciones_unidades' => [
            0 => 'Sin cebolla',
            1 => 'Salsa aparte',
        ],
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    $detalles = $orden->fresh()->detalles()
        ->where('producto_id', $producto->id)
        ->whereIn('observaciones', ['Sin cebolla', 'Salsa aparte'])
        ->orderBy('observaciones')
        ->get();

    expect($detalles)->toHaveCount(2)
        ->and($detalles->sum('cantidad'))->toBe(2)
        ->and($detalles->pluck('observaciones')->sort()->values()->all())->toBe(['Salsa aparte', 'Sin cebolla'])
        ->and($detalles->pluck('precio_unitario')->map(fn ($value) => (float) $value)->sort()->values()->all())->toBe([120.0, 125.0]);
});

test('waiter edit uses global modifiers and recalculates pending detail total', function () {
    $cajero = stabilityUser('usuario4@example.com');
    stabilityOpenCashRegister($cajero);
    [$orden, , $producto] = stabilityTableOrder();
    $mesero = $orden->mesero;
    [$proteina, $extras, $opciones] = stabilityAttachModifiers($producto);

    $this->actingAs($mesero)->post(route('mesero.agregar-producto', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 1,
        'modificadores_unidades' => [
            0 => [
                $proteina->id => [$opciones['pollo']->id],
            ],
        ],
    ])->assertSessionHasNoErrors();

    $detalle = $orden->fresh()->detalles()
        ->where('producto_id', $producto->id)
        ->where('precio_unitario', 100)
        ->latest('id')
        ->firstOrFail();

    $response = $this->actingAs($mesero)->patch(route('mesero.actualizar-detalle', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
        'detalle' => $detalle,
    ]), [
        'cantidad' => 1,
        'modificadores_unidades' => [
            0 => [
                $proteina->id => [$opciones['arrachera']->id],
                $extras->id => [$opciones['extra_tocino']->id],
            ],
        ],
        'observaciones_unidades' => [
            0 => 'Termino medio',
        ],
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    $editado = $orden->fresh()->detalles()
        ->where('producto_id', $producto->id)
        ->where('observaciones', 'Termino medio')
        ->firstOrFail();

    expect((float) $editado->precio_unitario)->toBe(145.0)
        ->and((float) $editado->total)->toBe(145.0)
        ->and($editado->modificadores)->toHaveCount(2)
        ->and($detalle->fresh())->toBeNull();
});

test('waiter service time defaults to second, preserves manual choices, and resets after send', function () {
    config(['broadcasting.default' => 'null']);

    $cajero = stabilityUser('usuario4@example.com');
    stabilityOpenCashRegister($cajero);
    $mesero = stabilityUser('usuario5@example.com');
    $producto = stabilityProduct();
    $mesa = Mesa::query()->where('activa', true)->where('estado', 'DISPONIBLE')->firstOrFail();

    $this->actingAs($mesero)->post(route('mesero.abrir-mesa', [
        'current_team' => $mesero->currentTeam,
        'mesa' => $mesa,
    ]), ['numero_personas' => 2])->assertRedirect();

    $orden = $mesa->fresh()->ordenes()->abiertas()->latest('id')->firstOrFail();
    expect((int) $orden->tiempo_actual)->toBe(2);

    $this->actingAs($mesero)->post(route('mesero.agregar-producto', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $detalleSegundo = $orden->fresh()->detalles()->latest('id')->firstOrFail();
    expect((int) $detalleSegundo->tiempo_servicio)->toBe(2);

    $this->actingAs($mesero)->post(route('mesero.actualizar-tiempo', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), ['tiempo' => 1])->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAs($mesero)->post(route('mesero.agregar-producto', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $detallePrimero = $orden->fresh()->detalles()->latest('id')->firstOrFail();
    expect((int) $detallePrimero->tiempo_servicio)->toBe(1);

    $this->actingAs($mesero)->post(route('mesero.actualizar-tiempo', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), ['tiempo' => 3])->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAs($mesero)->post(route('mesero.agregar-producto', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]), [
        'producto_id' => $producto->id,
        'cantidad' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();

    $detalleTercero = $orden->fresh()->detalles()->latest('id')->firstOrFail();
    expect((int) $detalleTercero->tiempo_servicio)->toBe(3);

    $this->actingAs($mesero)->post(route('mesero.enviar-orden', [
        'current_team' => $mesero->currentTeam,
        'orden' => $orden,
    ]))->assertRedirect()->assertSessionHasNoErrors();

    expect((int) $detalleSegundo->fresh()->tiempo_servicio)->toBe(2)
        ->and((int) $detallePrimero->fresh()->tiempo_servicio)->toBe(1)
        ->and((int) $detalleTercero->fresh()->tiempo_servicio)->toBe(3)
        ->and((int) $orden->fresh()->tiempo_actual)->toBe(2);
});

test('kitchen displays service time groups without changing internal values', function () {
    config(['broadcasting.default' => 'null']);

    $admin = stabilityUser('usuario2@example.com');
    [$orden, $detalle, $producto] = stabilityTableOrder();
    $station = EstacionPreparacion::query()->where('codigo', 'ESTACION_1')->firstOrFail();
    $producto->preparationStations()->syncWithoutDetaching([$station->id]);
    $detalle->delete();

    $entrada = $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $station->id,
        'cantidad' => 1,
        'precio_unitario' => 100,
        'impuesto_porcentaje' => 0,
        'total' => 100,
        'estado' => 'ENVIADO',
        'numero_envio' => 1,
        'tiempo_servicio' => 1,
        'enviado_at' => now(),
    ]);
    $segundo = $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $station->id,
        'cantidad' => 1,
        'precio_unitario' => 100,
        'impuesto_porcentaje' => 0,
        'total' => 100,
        'estado' => 'ENVIADO',
        'numero_envio' => 1,
        'tiempo_servicio' => 2,
        'observaciones' => 'Sin cebolla',
        'enviado_at' => now(),
    ]);
    $tercero = $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $station->id,
        'cantidad' => 1,
        'precio_unitario' => 100,
        'impuesto_porcentaje' => 0,
        'total' => 100,
        'estado' => 'ENVIADO',
        'numero_envio' => 1,
        'tiempo_servicio' => 3,
        'enviado_at' => now(),
    ]);

    foreach ([$entrada, $segundo, $tercero] as $item) {
        OrderItemStationStatus::query()->create([
            'order_item_id' => $item->id,
            'preparation_station_id' => $station->id,
            'status' => 'NUEVO',
            'received_at' => now(),
        ]);
    }

    $response = $this->actingAs($admin)->get(route('cocina.estacion', [
        'current_team' => $admin->currentTeam,
        'station' => $station,
    ]));

    $response->assertOk()
        ->assertSee('ENTRADA')
        ->assertSee('PLATILLO FUERTE')
        ->assertSee('Sin cebolla');

    expect((int) $entrada->fresh()->tiempo_servicio)->toBe(1)
        ->and((int) $segundo->fresh()->tiempo_servicio)->toBe(2)
        ->and((int) $tercero->fresh()->tiempo_servicio)->toBe(3);
});

test('second cancellation attempt is controlled and does not duplicate state changes', function () {
    $admin = stabilityUser('usuario2@example.com');
    [$orden, $detalle] = stabilityTableOrder();

    $this->actingAs($admin)->post(route('admin.mesas-control.enviar-orden', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]))->assertRedirect();

    $first = $this->actingAs($admin)->post(route('admin.mesas-control.cancelar-orden', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]), ['motivo' => 'Cancelacion deliberada P5']);

    $second = $this->actingAs($admin)
        ->from(route('admin.mesas-control.index', ['current_team' => $admin->currentTeam]))
        ->post(route('admin.mesas-control.cancelar-orden', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]), ['motivo' => 'Segundo intento deliberado P5']);

    $first->assertRedirect(route('admin.mesas-control.index', ['current_team' => $admin->currentTeam]));
    $second->assertSessionHasErrors('orden');

    expect($orden->fresh()->estado)->toBe('CANCELADA')
        ->and($detalle->fresh()->estado)->toBe('CANCELADO')
        ->and((float) $orden->fresh()->total)->toBe(0.0)
        ->and($orden->fresh()->mesa?->estado)->toBe('DISPONIBLE');
});

test('admin order cancellation requires an explicit reason', function () {
    $admin = stabilityUser('usuario2@example.com');
    [$orden, $detalle] = stabilityTableOrder();

    $response = $this->actingAs($admin)
        ->from(route('admin.mesas-control.index', ['current_team' => $admin->currentTeam]))
        ->post(route('admin.mesas-control.cancelar-orden', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]), []);

    $response->assertSessionHasErrors('motivo');

    expect($orden->fresh()->estado)->not->toBe('CANCELADA')
        ->and($detalle->fresh()->estado)->not->toBe('CANCELADO');
});

test('repeated takeout confirmation sends each pending detail only once', function () {
    $admin = stabilityUser('usuario2@example.com');
    $producto = stabilityProduct();
    $orden = Orden::query()->create([
        'folio' => 'P5-LLEVAR-'.Str::upper(Str::random(8)),
        'mesa_id' => null,
        'mesero_id' => $admin->id,
        'cliente_nombre' => 'Cliente P5',
        'tipo_servicio' => 'SERVICIO_A_DOMICILIO',
        'numero_personas' => 1,
        'estado' => 'BORRADOR',
        'subtotal' => 100,
        'impuestos' => 0,
        'descuento' => 0,
        'propina' => 0,
        'total' => 100,
        'saldo_pendiente' => 100,
        'abierta_at' => now(),
        'creado_por_id' => $admin->id,
    ]);
    $detalle = $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $producto->estacion_preparacion_id,
        'cantidad' => 1,
        'precio_unitario' => 100,
        'impuesto_porcentaje' => 0,
        'total' => 100,
        'estado' => 'PENDIENTE',
    ]);
    OrdenEntrega::query()->create([
        'orden_id' => $orden->id,
        'calle' => 'Calle P5',
        'numero' => '123',
        'estado_entrega' => 'PENDIENTE',
    ]);

    $first = $this->actingAs($admin)->post(route('admin.ordenes-llevar.confirmar', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));
    $second = $this->actingAs($admin)->post(route('admin.ordenes-llevar.confirmar', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));

    $first->assertRedirect(route('admin.ordenes-llevar.index', ['current_team' => $admin->currentTeam]));
    $second->assertRedirect(route('admin.ordenes-llevar.index', ['current_team' => $admin->currentTeam]));

    expect($detalle->fresh()->estado)->toBe('ENVIADO')
        ->and((int) $detalle->fresh()->numero_envio)->toBe(1)
        ->and(OrderItemStationStatus::query()->where('order_item_id', $detalle->id)->count())->toBe(1)
        ->and($orden->fresh()->entrega?->confirmada_at)->not->toBeNull();
});


test('normal restaurant flow survives send prepare deliver print and charge exactly once', function () {
    $admin = stabilityUser('usuario2@example.com');
    $cajero = stabilityUser('usuario4@example.com');
    [$orden, $detalle, $producto] = stabilityTableOrder();
    $station = EstacionPreparacion::query()->findOrFail($producto->estacion_preparacion_id);

    $this->actingAs($admin)->post(route('admin.mesas-control.enviar-orden', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]))->assertRedirect();

    $this->actingAs($admin)->post(route('cocina.estacion.detalles.completar', [
        'current_team' => $admin->currentTeam,
        'station' => $station,
        'orden' => $orden,
        'detalle' => $detalle,
    ]))->assertRedirect();

    $this->actingAs($admin)->post(route('salida-cocina.detalles.entregar', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
        'detalle' => $detalle,
    ]))->assertRedirect();

    $this->actingAs($admin)->post(route('mesero.solicitar-cuenta', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]))->assertRedirect();

    $this->actingAs($admin)->get(route('admin.mesas-control.imprimir', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]))->assertOk();

    $caja = stabilityOpenCashRegister($cajero);
    $efectivo = MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail();
    $uuid = (string) Str::uuid();
    $payload = [
        'request_uuid' => $uuid,
        'pagos' => [[
            'metodo_pago_id' => $efectivo->id,
            'monto' => 100,
            'recibido' => 100,
        ]],
    ];

    $first = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', stabilityTerminalCookie($caja->terminalCaja))
        ->post(route('caja.registrar-pago', [
            'current_team' => $cajero->currentTeam,
            'orden' => $orden,
        ]), $payload);

    $second = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', stabilityTerminalCookie($caja->terminalCaja))
        ->post(route('caja.registrar-pago', [
            'current_team' => $cajero->currentTeam,
            'orden' => $orden,
        ]), $payload);

    $first->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));

    expect($detalle->fresh()->estado)->toBe('ENTREGADO')
        ->and($orden->fresh()->estado)->toBe('PAGADA')
        ->and((float) $orden->fresh()->saldo_pendiente)->toBe(0.0)
        ->and(Pago::query()->where('request_uuid', $uuid)->count())->toBe(1)
        ->and(Ticket::query()->where('orden_id', $orden->id)->whereNull('pago_id')->where('tipo', 'ORIGINAL')->count())->toBe(1)
        ->and(Ticket::query()->where('orden_id', $orden->id)->whereNotNull('pago_id')->where('tipo', 'ORIGINAL')->count())->toBe(1)
        ->and($orden->fresh()->mesa?->estado)->toBe('DISPONIBLE');
});

test('realtime outage never blocks an operational request path', function () {
    config()->set('restaurant_realtime.enabled', true);
    config()->set('broadcasting.default', 'reverb');
    config()->set('broadcasting.connections.reverb.options.host', '127.0.0.1');
    config()->set('broadcasting.connections.reverb.options.port', 1);
    Cache::forget('restaurant.realtime.temporarily_unavailable');

    $start = microtime(true);
    SafeRealtime::topic('stability-p5', 'reverb_offline_test');
    $elapsed = microtime(true) - $start;

    expect($elapsed)->toBeLessThan(2.0)
        ->and(Cache::get('restaurant.realtime.temporarily_unavailable'))->toBeTrue();
});

/** @return array{0: Orden, 1: \App\Models\OrdenDetalle, 2: Producto} */
function stabilityTableOrder(): array
{
    $admin = stabilityUser('usuario2@example.com');
    $mesero = stabilityUser('usuario5@example.com');
    $producto = stabilityProduct();
    $mesa = Mesa::query()->where('activa', true)->firstOrFail();
    $mesa->update([
        'estado' => 'OCUPADA',
        'mesero_id' => $mesero->id,
        'abierta_at' => now(),
    ]);

    $orden = Orden::query()->create([
        'folio' => 'P5-MESA-'.Str::upper(Str::random(8)),
        'mesa_id' => $mesa->id,
        'mesero_id' => $mesero->id,
        'tipo_servicio' => 'COMER_EN_RESTAURANTE',
        'numero_personas' => 2,
        'estado' => 'BORRADOR',
        'subtotal' => 100,
        'impuestos' => 0,
        'descuento' => 0,
        'propina' => 0,
        'total' => 100,
        'saldo_pendiente' => 100,
        'abierta_at' => now(),
        'creado_por_id' => $admin->id,
    ]);

    $detalle = $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $producto->estacion_preparacion_id,
        'cantidad' => 1,
        'precio_unitario' => 100,
        'impuesto_porcentaje' => 0,
        'descuento' => 0,
        'total' => 100,
        'estado' => 'PENDIENTE',
    ]);

    return [$orden, $detalle, $producto];
}

function stabilityProduct(): Producto
{
    $station = EstacionPreparacion::query()->where('codigo', 'ESTACION_1')->first()
        ?? EstacionPreparacion::query()->where('codigo', 'COCINA')->firstOrFail();
    $category = Categoria::query()->where('activa', true)->firstOrFail();

    $producto = Producto::query()->create([
        'categoria_id' => $category->id,
        'estacion_preparacion_id' => $station->id,
        'codigo_interno' => 'P5-'.Str::upper(Str::random(10)),
        'nombre' => 'Producto estabilidad P5',
        'precio' => 100,
        'impuesto_porcentaje' => 0,
        'disponible' => true,
        'activo' => true,
    ]);
    $producto->preparationStations()->sync([$station->id]);

    return $producto->fresh(['preparationStations']);
}

function stabilityAttachModifiers(Producto $producto): array
{
    $proteina = Modificador::query()->create([
        'nombre' => 'Proteina prueba',
        'tipo_seleccion' => 'UNICA',
        'obligatorio' => true,
        'min_selecciones' => 1,
        'max_selecciones' => 1,
        'activo' => true,
    ]);
    $extras = Modificador::query()->create([
        'nombre' => 'Extras prueba',
        'tipo_seleccion' => 'MULTIPLE',
        'obligatorio' => false,
        'min_selecciones' => 0,
        'max_selecciones' => 1,
        'activo' => true,
    ]);

    $opciones = [
        'pollo' => $proteina->opciones()->create([
            'nombre' => 'Pollo prueba',
            'precio_delta' => 0,
            'orden' => 1,
            'activo' => true,
        ]),
        'arrachera' => $proteina->opciones()->create([
            'nombre' => 'Arrachera prueba',
            'precio_delta' => 25,
            'orden' => 2,
            'activo' => true,
        ]),
        'extra_tocino' => $extras->opciones()->create([
            'nombre' => 'Tocino prueba',
            'precio_delta' => 20,
            'orden' => 1,
            'activo' => true,
        ]),
        'extra_queso' => $extras->opciones()->create([
            'nombre' => 'Queso prueba',
            'precio_delta' => 15,
            'orden' => 2,
            'activo' => true,
        ]),
    ];

    $producto->modificadores()->syncWithoutDetaching([
        $proteina->id => ['orden' => 1, 'activo' => true],
        $extras->id => ['orden' => 2, 'activo' => true],
    ]);

    return [$proteina, $extras, $opciones];
}


function stabilityOpenCashRegister(User $cajero): Caja
{
    $terminal = TerminalCaja::query()->create([
        'team_id' => $cajero->currentTeam->id,
        'codigo' => 'P5-CAJA-'.Str::upper(Str::random(6)),
        'nombre' => 'Caja estabilidad P5',
        'activa' => true,
    ]);
    $device = Dispositivo::query()->create([
        'codigo' => 'P5-DEV-'.Str::upper(Str::random(6)),
        'nombre' => 'Dispositivo estabilidad P5',
        'tipo' => 'CAJA',
        'estado' => 'EN_LINEA',
    ]);
    $caja = Caja::query()->create([
        'cajero_id' => $cajero->id,
        'dispositivo_id' => $device->id,
        'dispositivo_abierto_id' => $device->id,
        'terminal_caja_id' => $terminal->id,
        'terminal_abierta_id' => $terminal->id,
        'estado' => 'ABIERTA',
        'turno' => 'P5',
        'fondo_inicial' => 1000,
        'efectivo_esperado' => 1000,
        'abierta_at' => now(),
    ]);
    $terminal->update(['caja_abierta_id' => $caja->id]);

    return $caja->fresh('terminalCaja');
}

function stabilityTerminalCookie(TerminalCaja $terminal): string
{
    $id = (string) $terminal->id;

    return $id.'|'.hash_hmac('sha256', $id, (string) config('app.key'));
}

function stabilityUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}
