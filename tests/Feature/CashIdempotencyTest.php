<?php

use App\Models\Caja;
use App\Models\Dispositivo;
use App\Models\EstacionPreparacion;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\MovimientoSistema;
use App\Models\MovimientoCaja;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\TerminalCaja;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('same payment request uuid is processed only once', function () {
    $cajero = cashUser('usuario4@example.com');
    cashOpenRegister($cajero);
    $orden = cashOrderWithOneDetail(100);
    $uuid = (string) Str::uuid();
    $payload = cashPaymentPayload($uuid, 60);

    $first = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), $payload);

    $second = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), $payload);

    $first->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertSessionHas('status', 'Pago ya registrado anteriormente. Cambio a entregar: $0.00');

    $pago = Pago::query()->where('request_uuid', $uuid)->firstOrFail();

    expect(Pago::query()->where('request_uuid', $uuid)->count())->toBe(1)
        ->and(MovimientoCaja::query()->where('pago_id', $pago->id)->where('tipo', 'VENTA')->count())->toBe(1)
        ->and(Ticket::query()->where('pago_id', $pago->id)->where('tipo', 'ORIGINAL')->count())->toBe(1)
        ->and((float) $orden->fresh()->saldo_pendiente)->toBe(40.0);
});

test('cash ticket autoprint is audited without duplicating the payment', function () {
    $cajero = cashUser('usuario4@example.com');
    cashOpenRegister($cajero);
    $orden = cashOrderWithOneDetail(100);
    $uuid = (string) Str::uuid();

    $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))
        ->post(route('caja.registrar-pago', [
            'current_team' => $cajero->currentTeam,
            'orden' => $orden,
        ]), cashPaymentPayload($uuid, 100))
        ->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));

    $pago = Pago::query()->where('request_uuid', $uuid)->firstOrFail();
    $ticket = Ticket::query()->where('pago_id', $pago->id)->where('tipo', 'ORIGINAL')->firstOrFail();

    $response = $this->actingAs($cajero)->get(route('caja.ticket', [
        'current_team' => $cajero->currentTeam,
        'ticket' => $ticket,
        'autoprint' => 1,
    ]));

    $response->assertOk();
    $response->assertSee('restaurant.printed.', false);
    $response->assertSee('caja-ticket-'.$ticket->id, false);

    expect(Pago::query()->where('request_uuid', $uuid)->count())->toBe(1)
        ->and(Ticket::query()->where('pago_id', $pago->id)->where('tipo', 'ORIGINAL')->count())->toBe(1)
        ->and(MovimientoSistema::query()
            ->where('accion', 'IMPRESION_SOLICITADA_NAVEGADOR')
            ->where('registro_tipo', Ticket::class)
            ->where('registro_id', $ticket->id)
            ->count())->toBe(1);
});

test('distinct payment request uuids create separate payments while balance remains', function () {
    $cajero = cashUser('usuario4@example.com');
    cashOpenRegister($cajero);
    $orden = cashOrderWithOneDetail(100);

    $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), cashPaymentPayload((string) Str::uuid(), 40));

    $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), cashPaymentPayload((string) Str::uuid(), 30));

    expect(Pago::query()->where('orden_id', $orden->id)->where('estado', 'REGISTRADO')->count())->toBe(2)
        ->and(MovimientoCaja::query()->where('orden_id', $orden->id)->where('tipo', 'VENTA')->count())->toBe(2)
        ->and((float) $orden->fresh()->saldo_pendiente)->toBe(30.0);
});

test('same mixed payment request uuid creates one payment with multiple details and movements only once', function () {
    $cajero = cashUser('usuario4@example.com');
    cashOpenRegister($cajero);
    $orden = cashOrderWithOneDetail(100);
    $uuid = (string) Str::uuid();
    $payload = cashMixedPaymentPayload($uuid, 40, 60);

    $first = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), $payload);

    $second = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), $payload);

    $first->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertSessionHas('status', 'Pago ya registrado anteriormente. Cambio a entregar: $0.00');

    $pago = Pago::query()->where('request_uuid', $uuid)->firstOrFail();

    expect(Pago::query()->where('request_uuid', $uuid)->count())->toBe(1)
        ->and((float) $pago->total_pagado)->toBe(100.0)
        ->and($pago->detalles()->count())->toBe(2)
        ->and((float) $pago->detalles()->sum('monto'))->toBe(100.0)
        ->and(MovimientoCaja::query()->where('pago_id', $pago->id)->where('tipo', 'VENTA')->count())->toBe(2)
        ->and((float) MovimientoCaja::query()->where('pago_id', $pago->id)->where('tipo', 'VENTA')->sum('monto'))->toBe(100.0)
        ->and(Ticket::query()->where('pago_id', $pago->id)->where('tipo', 'ORIGINAL')->count())->toBe(1)
        ->and($orden->fresh()->estado)->toBe('PAGADA')
        ->and((float) $orden->fresh()->saldo_pendiente)->toBe(0.0);
});

test('cash payments keep cent precision across mixed methods and change', function () {
    $cajero = cashUser('usuario4@example.com');
    cashOpenRegister($cajero);
    $orden = cashOrderWithOneDetail(99.99);
    $uuid = (string) Str::uuid();
    $efectivo = MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail();
    $tarjeta = MetodoPago::query()->where('codigo', 'TARJETA')->firstOrFail();

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))
        ->post(route('caja.registrar-pago', [
            'current_team' => $cajero->currentTeam,
            'orden' => $orden,
        ]), [
            'request_uuid' => $uuid,
            'dispositivo_codigo' => 'CAJA-TEST',
            'dispositivo_nombre' => 'Caja Test',
            'pagos' => [
                [
                    'metodo_pago_id' => $efectivo->id,
                    'monto' => '33.33',
                    'recibido' => '50.00',
                ],
                [
                    'metodo_pago_id' => $tarjeta->id,
                    'monto' => '66.66',
                    'recibido' => '66.66',
                    'referencia' => 'AUTH-CENTAVOS',
                ],
            ],
        ]);

    $response->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));

    $pago = Pago::query()->where('request_uuid', $uuid)->with('detalles')->firstOrFail();

    expect((string) $pago->total_pagado)->toBe('99.99')
        ->and((float) $pago->detalles->sum('monto'))->toBe(99.99)
        ->and((float) $orden->fresh()->saldo_pendiente)->toBe(0.0)
        ->and($orden->fresh()->estado)->toBe('PAGADA')
        ->and((float) data_get(Ticket::query()->where('pago_id', $pago->id)->firstOrFail()->contenido, 'totales.cambio'))->toBe(16.67);
});

test('distinct mixed payment request uuids create separate payments while balance remains', function () {
    $cajero = cashUser('usuario4@example.com');
    cashOpenRegister($cajero);
    $orden = cashOrderWithOneDetail(200);

    $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), cashMixedPaymentPayload((string) Str::uuid(), 30, 40));

    $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), cashMixedPaymentPayload((string) Str::uuid(), 50, 60));

    expect(Pago::query()->where('orden_id', $orden->id)->where('estado', 'REGISTRADO')->count())->toBe(2)
        ->and(Pago::query()->where('orden_id', $orden->id)->withCount('detalles')->get()->pluck('detalles_count')->all())->toBe([2, 2])
        ->and(MovimientoCaja::query()->where('orden_id', $orden->id)->where('tipo', 'VENTA')->count())->toBe(4)
        ->and((float) Pago::query()->where('orden_id', $orden->id)->sum('total_pagado'))->toBe(180.0)
        ->and($orden->fresh()->estado)->toBe('CUENTA_SOLICITADA')
        ->and((float) $orden->fresh()->saldo_pendiente)->toBe(20.0);
});

test('second cashier cannot charge an order already paid by another cashier', function () {
    $cajero = cashUser('usuario4@example.com');
    $supervisor = cashUser('usuario3@example.com');
    cashOpenRegister($cajero);
    cashOpenRegister($supervisor, 'CAJA-SUPERVISOR');
    $orden = cashOrderWithOneDetail(100);

    $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.registrar-pago', [
        'current_team' => $cajero->currentTeam,
        'orden' => $orden,
    ]), cashPaymentPayload((string) Str::uuid(), 100));

    $second = $this->actingAs($supervisor)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($supervisor, 'CAJA-SUPERVISOR'))->from(route('caja.cobrar', [
        'current_team' => $supervisor->currentTeam,
        'orden' => $orden,
    ]))->post(route('caja.registrar-pago', [
        'current_team' => $supervisor->currentTeam,
        'orden' => $orden,
    ]), cashPaymentPayload((string) Str::uuid(), 100, 'CAJA-SUPERVISOR'));

    $second->assertRedirect(route('caja.cobrar', [
        'current_team' => $supervisor->currentTeam,
        'orden' => $orden,
    ]));
    $second->assertSessionHasErrors('orden');

    expect(Pago::query()->where('orden_id', $orden->id)->where('estado', 'REGISTRADO')->count())->toBe(1)
        ->and($orden->fresh()->estado)->toBe('PAGADA')
        ->and((float) $orden->fresh()->saldo_pendiente)->toBe(0.0);
});

test('same refund request uuid creates one refund movement and one cancellation ticket', function () {
    $cajero = cashUser('usuario4@example.com');
    $supervisor = cashUser('usuario3@example.com');
    $caja = cashOpenRegister($cajero);
    $pago = cashRegisteredPayment($cajero, $caja, 100);
    $uuid = (string) Str::uuid();
    $payload = cashRefundPayload($uuid, 35, $supervisor);

    $first = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.pagos.devolucion', [
        'current_team' => $cajero->currentTeam,
        'pago' => $pago,
    ]), $payload);

    $second = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.pagos.devolucion', [
        'current_team' => $cajero->currentTeam,
        'pago' => $pago,
    ]), $payload);

    $first->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertSessionHas('status', 'Devolucion ya registrada anteriormente.');

    expect(MovimientoCaja::query()->where('request_uuid', $uuid)->where('tipo', 'DEVOLUCION')->count())->toBe(1)
        ->and(MovimientoCaja::query()->where('pago_id', $pago->id)->where('tipo', 'DEVOLUCION')->count())->toBe(1)
        ->and(Ticket::query()->where('pago_id', $pago->id)->where('tipo', 'CANCELACION')->count())->toBe(1);
});

test('refund cannot exceed remaining refundable amount', function () {
    $cajero = cashUser('usuario4@example.com');
    $supervisor = cashUser('usuario3@example.com');
    $caja = cashOpenRegister($cajero);
    $pago = cashRegisteredPayment($cajero, $caja, 100);

    MovimientoCaja::query()->create([
        'request_uuid' => (string) Str::uuid(),
        'caja_id' => $caja->id,
        'pago_id' => $pago->id,
        'orden_id' => $pago->orden_id,
        'user_id' => $cajero->id,
        'tipo' => 'DEVOLUCION',
        'monto' => 80,
        'concepto' => 'Devolucion previa',
    ]);

    $response = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->from(route('caja.index', [
        'current_team' => $cajero->currentTeam,
    ]))->post(route('caja.pagos.devolucion', [
        'current_team' => $cajero->currentTeam,
        'pago' => $pago,
    ]), cashRefundPayload((string) Str::uuid(), 30, $supervisor));

    $response->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $response->assertSessionHasErrors('monto');

    expect(MovimientoCaja::query()->where('pago_id', $pago->id)->where('tipo', 'DEVOLUCION')->count())->toBe(1);
});

test('same manual cash movement request uuid is processed only once', function () {
    $cajero = cashUser('usuario4@example.com');
    cashOpenRegister($cajero);
    $uuid = (string) Str::uuid();
    $payload = [
        'request_uuid' => $uuid,
        'dispositivo_codigo' => 'CAJA-TEST',
        'dispositivo_nombre' => 'Caja Test',
        'tipo' => 'ENTRADA',
        'monto' => 50,
        'concepto' => 'Cambio inicial extra',
    ];

    $first = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.movimiento', [
        'current_team' => $cajero->currentTeam,
    ]), $payload);

    $second = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->post(route('caja.movimiento', [
        'current_team' => $cajero->currentTeam,
    ]), $payload);

    $first->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $second->assertSessionHas('status', 'Movimiento ya registrado anteriormente.');

    expect(MovimientoCaja::query()->where('request_uuid', $uuid)->count())->toBe(1)
        ->and((float) Caja::query()->where('cajero_id', $cajero->id)->firstOrFail()->fresh()->efectivo_esperado)->toBe(1050.0);
});

test('cash operations require a valid request uuid', function () {
    $cajero = cashUser('usuario4@example.com');
    cashOpenRegister($cajero);

    $missing = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->from(route('caja.index', [
        'current_team' => $cajero->currentTeam,
    ]))->post(route('caja.movimiento', [
        'current_team' => $cajero->currentTeam,
    ]), [
        'dispositivo_codigo' => 'CAJA-TEST',
        'dispositivo_nombre' => 'Caja Test',
        'tipo' => 'ENTRADA',
        'monto' => 10,
        'concepto' => 'Sin UUID',
    ]);

    $invalid = $this->actingAs($cajero)->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))->from(route('caja.index', [
        'current_team' => $cajero->currentTeam,
    ]))->post(route('caja.movimiento', [
        'current_team' => $cajero->currentTeam,
    ]), [
        'request_uuid' => 'no-es-uuid',
        'dispositivo_codigo' => 'CAJA-TEST',
        'dispositivo_nombre' => 'Caja Test',
        'tipo' => 'ENTRADA',
        'monto' => 10,
        'concepto' => 'UUID invalida',
    ]);

    $missing->assertSessionHasErrors('request_uuid');
    $invalid->assertSessionHasErrors('request_uuid');
    expect(MovimientoCaja::query()->whereIn('concepto', ['Sin UUID', 'UUID invalida'])->count())->toBe(0);
});

test('database unique indexes reject duplicated operation uuids', function () {
    $cajero = cashUser('usuario4@example.com');
    $caja = cashOpenRegister($cajero);
    $orden = cashOrderWithOneDetail(100);
    $uuidPago = (string) Str::uuid();
    $uuidMovimiento = (string) Str::uuid();

    Pago::query()->create(cashPaymentRecord($orden, $caja, $cajero, $uuidPago, 'PAG-UNIQUE-001', 10));
    MovimientoCaja::query()->create(cashMovementRecord($caja, $cajero, $uuidMovimiento));

    expect(fn () => Pago::query()->create(cashPaymentRecord($orden, $caja, $cajero, $uuidPago, 'PAG-UNIQUE-002', 10)))
        ->toThrow(QueryException::class)
        ->and(fn () => MovimientoCaja::query()->create(cashMovementRecord($caja, $cajero, $uuidMovimiento)))
        ->toThrow(QueryException::class);
});

test('cash register cannot close while current turn has unpaid accounts', function () {
    $cajero = cashUser('usuario4@example.com');
    $caja = cashOpenRegister($cajero);
    $orden = cashOrderWithOneDetail(120);
    $turnoOrden = $caja->abierta_at->copy()->addMinute();

    $orden->forceFill([
        'abierta_at' => $turnoOrden,
        'created_at' => $turnoOrden,
        'updated_at' => $turnoOrden,
    ])->save();

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))
        ->from(route('caja.index', ['current_team' => $cajero->currentTeam]))
        ->post(route('caja.cerrar', ['current_team' => $cajero->currentTeam, 'caja' => $caja]), [
            'efectivo_contado' => 1000,
            'observaciones' => null,
        ]);

    $response
        ->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]))
        ->assertSessionHasErrors('caja');

    expect($caja->fresh()->estado)->toBe('ABIERTA')
        ->and(MovimientoCaja::query()->where('caja_id', $caja->id)->where('tipo', 'CORTE')->exists())->toBeFalse();
});

test('cash register cannot close while table accounts have no printed ticket', function () {
    $cajero = cashUser('usuario4@example.com');
    $caja = cashOpenRegister($cajero);
    $orden = cashTableOrderWithOneDetail(180);
    $turnoOrden = $caja->abierta_at->copy()->addMinute();

    $orden->forceFill([
        'abierta_at' => $turnoOrden,
        'enviada_at' => $turnoOrden,
        'cuenta_solicitada_at' => $turnoOrden,
        'created_at' => $turnoOrden,
        'updated_at' => $turnoOrden,
    ])->save();

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', cashTerminalCookie($cajero))
        ->from(route('caja.index', ['current_team' => $cajero->currentTeam]))
        ->post(route('caja.cerrar', ['current_team' => $cajero->currentTeam, 'caja' => $caja]), [
            'efectivo_contado' => 1000,
            'observaciones' => null,
        ]);

    $response
        ->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]))
        ->assertSessionHasErrors(['caja' => 'No puedes cerrar caja: hay 1 cuenta(s) del turno sin ticket impreso. Imprime el ticket antes de cerrar caja: '.$orden->fresh()->referenciaOperacion().'.']);

    expect($caja->fresh()->estado)->toBe('ABIERTA')
        ->and(MovimientoCaja::query()->where('caja_id', $caja->id)->where('tipo', 'CORTE')->exists())->toBeFalse();
});

function cashUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function cashOpenRegister(User $user, string $deviceCode = 'CAJA-TEST'): Caja
{
    $terminal = cashTerminal($user, $deviceCode);
    $dispositivo = Dispositivo::query()->firstOrCreate(
        ['codigo' => $deviceCode],
        [
            'nombre' => 'Caja Test '.$deviceCode,
            'tipo' => 'CAJA',
            'estado' => 'EN_LINEA',
        ],
    );

    $caja = Caja::query()->create([
        'cajero_id' => $user->id,
        'dispositivo_id' => $dispositivo->id,
        'dispositivo_abierto_id' => $dispositivo->id,
        'terminal_caja_id' => $terminal->id,
        'terminal_abierta_id' => $terminal->id,
        'estado' => 'ABIERTA',
        'turno' => 'TEST',
        'fondo_inicial' => 1000,
        'efectivo_esperado' => 1000,
        'abierta_at' => now(),
    ]);

    $terminal->update(['caja_abierta_id' => $caja->id]);

    return $caja;
}

function cashTerminal(User $user, string $code = 'CAJA-TEST'): TerminalCaja
{
    return TerminalCaja::query()->firstOrCreate(
        [
            'team_id' => $user->currentTeam->id,
            'codigo' => $code,
        ],
        [
            'nombre' => 'Caja Test '.$code,
            'activa' => true,
        ],
    );
}

function cashTerminalCookie(User $user, string $code = 'CAJA-TEST'): string
{
    $terminal = cashTerminal($user, $code);
    $id = (string) $terminal->id;

    return $id.'|'.hash_hmac('sha256', $id, (string) config('app.key'));
}

function cashOrderWithOneDetail(float $total): Orden
{
    $mesero = cashUser('usuario5@example.com');
    $producto = Producto::query()->where('codigo_interno', 'HAMB_ESPECIAL')->firstOrFail();
    $estacion = EstacionPreparacion::query()->where('codigo', 'COCINA')->firstOrFail();

    $orden = Orden::query()->create([
        'folio' => 'ORD-CASH-'.Str::upper(Str::random(8)),
        'mesa_id' => null,
        'mesero_id' => $mesero->id,
        'tipo_servicio' => 'PARA_LLEVAR',
        'numero_personas' => 2,
        'estado' => 'CUENTA_SOLICITADA',
        'subtotal' => $total,
        'impuestos' => 0,
        'descuento' => 0,
        'propina' => 0,
        'total' => $total,
        'saldo_pendiente' => $total,
        'abierta_at' => now(),
        'enviada_at' => now(),
        'cuenta_solicitada_at' => now(),
    ]);

    $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $estacion->id,
        'cantidad' => 1,
        'precio_unitario' => $total,
        'impuesto_porcentaje' => 0,
        'descuento' => 0,
        'total' => $total,
        'estado' => 'ENTREGADO',
        'enviado_at' => now(),
    ]);

    return $orden;
}

function cashTableOrderWithOneDetail(float $total): Orden
{
    $orden = cashOrderWithOneDetail($total);
    $mesa = Mesa::query()->where('activa', true)->firstOrFail();

    $orden->forceFill([
        'mesa_id' => $mesa->id,
        'tipo_servicio' => 'COMEDOR',
    ])->save();

    $mesa->update([
        'estado' => 'OCUPADA',
        'mesero_id' => $orden->mesero_id,
    ]);

    return $orden->fresh();
}

function cashPaymentPayload(string $uuid, float $monto, string $dispositivo = 'CAJA-TEST'): array
{
    $efectivo = MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail();

    return [
        'request_uuid' => $uuid,
        'dispositivo_codigo' => $dispositivo,
        'dispositivo_nombre' => 'Caja Test',
        'pagos' => [
            [
                'metodo_pago_id' => $efectivo->id,
                'monto' => $monto,
                'recibido' => $monto,
            ],
        ],
    ];
}

function cashMixedPaymentPayload(string $uuid, float $efectivoMonto, float $tarjetaMonto): array
{
    $efectivo = MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail();
    $tarjeta = MetodoPago::query()->where('codigo', 'TARJETA')->firstOrFail();

    return [
        'request_uuid' => $uuid,
        'dispositivo_codigo' => 'CAJA-TEST',
        'dispositivo_nombre' => 'Caja Test',
        'pagos' => [
            [
                'metodo_pago_id' => $efectivo->id,
                'monto' => $efectivoMonto,
                'recibido' => $efectivoMonto,
            ],
            [
                'metodo_pago_id' => $tarjeta->id,
                'monto' => $tarjetaMonto,
                'recibido' => $tarjetaMonto,
                'referencia' => 'AUTH-MIXTO',
            ],
        ],
    ];
}

function cashRefundPayload(string $uuid, float $monto, User $supervisor): array
{
    return [
        'request_uuid' => $uuid,
        'dispositivo_codigo' => 'CAJA-TEST',
        'dispositivo_nombre' => 'Caja Test',
        'monto' => $monto,
        'motivo' => 'Prueba de devolucion',
        'supervisor_email' => $supervisor->email,
        'supervisor_pin' => 'password',
    ];
}

function cashRegisteredPayment(User $cajero, Caja $caja, float $total): Pago
{
    $orden = cashOrderWithOneDetail($total);

    $pago = Pago::query()->create(cashPaymentRecord($orden, $caja, $cajero, (string) Str::uuid(), 'PAG-CASH-'.Str::upper(Str::random(8)), $total));

    $pago->detalles()->create([
        'metodo_pago_id' => MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail()->id,
        'monto' => $total,
        'recibido' => $total,
        'cambio' => 0,
    ]);

    return $pago;
}

function cashPaymentRecord(Orden $orden, Caja $caja, User $cajero, string $uuid, string $folio, float $total): array
{
    return [
        'orden_id' => $orden->id,
        'caja_id' => $caja->id,
        'cajero_id' => $cajero->id,
        'folio' => $folio,
        'request_uuid' => $uuid,
        'estado' => 'REGISTRADO',
        'subtotal' => $total,
        'descuento' => 0,
        'propina' => 0,
        'total_pagado' => $total,
        'cambio' => 0,
        'pagado_at' => now(),
    ];
}

function cashMovementRecord(Caja $caja, User $user, string $uuid): array
{
    return [
        'request_uuid' => $uuid,
        'caja_id' => $caja->id,
        'user_id' => $user->id,
        'tipo' => 'ENTRADA',
        'monto' => 10,
        'concepto' => 'Movimiento unico',
    ];
}
