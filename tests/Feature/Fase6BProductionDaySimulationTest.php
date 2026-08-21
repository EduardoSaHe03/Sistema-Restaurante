<?php

use App\Models\Area;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\EstacionPreparacion;
use App\Models\HistorialEstadoOrden;
use App\Models\InventarioConteo;
use App\Models\InventarioItem;
use App\Models\InventarioMovimiento;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\Modificador;
use App\Models\MovimientoCaja;
use App\Models\MovimientoSistema;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Role;
use App\Models\TerminalCaja;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('fase 6b simulates a complete restaurant day with reconciliation and logical restore', function () {
    config(['broadcasting.default' => 'null']);

    $admin = fase6bUser('ADMINISTRADOR', 'fase6b.admin@Restaurante Demo.test');
    $cajero = fase6bUser('CAJERO', 'fase6b.caja@Restaurante Demo.test');
    $cocina = fase6bUser('COCINA', 'fase6b.cocina@Restaurante Demo.test');
    $barra = fase6bUser('BARRA', 'fase6b.barra@Restaurante Demo.test');
    $meseros = collect(range(1, 4))->map(fn (int $i) => fase6bUser('MESERO', "fase6b.mesero{$i}@Restaurante Demo.test"))->values();
    $terminal = fase6bTerminal($cajero);
    $terminalCookie = fase6bTerminalCookie($terminal);

    fase6bEnsureTables(40);
    $productos = fase6bProducts();
    $stockInicial = (float) $productos['item_receta']->stock_actual;

    $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', $terminalCookie)
        ->post(route('caja.abrir', ['current_team' => $cajero->currentTeam]), [
            'fondo_inicial' => 2000,
            'turno' => 'FASE-6B-DIA-COMPLETO',
        ])
        ->assertRedirect();

    $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', $terminalCookie)
        ->post(route('caja.abrir', ['current_team' => $cajero->currentTeam]), [
            'fondo_inicial' => 9999,
            'turno' => 'FASE-6B-DUPLICADA',
        ])
        ->assertRedirect();

    $caja = Caja::query()->where('terminal_caja_id', $terminal->id)->where('estado', 'ABIERTA')->firstOrFail();
    expect(Caja::query()->where('terminal_caja_id', $terminal->id)->where('estado', 'ABIERTA')->count())->toBe(1)
        ->and((float) $caja->fondo_inicial)->toBe(2000.0);

    $mesas = Mesa::query()
        ->where('activa', true)
        ->where('estado', 'DISPONIBLE')
        ->whereNull('mesero_id')
        ->where('numero', 'like', 'F6B-%')
        ->orderBy('id')
        ->limit(24)
        ->get();
    $ordenesMesa = collect();

    foreach ($mesas->take(20)->values() as $index => $mesa) {
        $mesero = $meseros[$index % $meseros->count()];
        $this->actingAs($mesero)
            ->post(route('mesero.abrir-mesa', ['current_team' => $mesero->currentTeam, 'mesa' => $mesa]), [
                'numero_personas' => ($index % 4) + 1,
            ])
            ->assertRedirect();

        $orden = $mesa->fresh()->ordenes()->abiertas()->latest('id')->firstOrFail();
        $ordenesMesa->push($orden);

        fase6bAddProduct($this, $mesero, $orden, $productos['cocina'], ($index % 3) + 1, 'mesero');

        if ($index % 2 === 0) {
            fase6bAddProduct($this, $mesero, $orden, $productos['barra'], 1, 'mesero');
        }

        if ($index === 0) {
            fase6bAddProduct($this, $mesero, $orden, $productos['opciones'], 1, 'mesero', fase6bModifierPayload($productos['opciones']));
        }

        $this->actingAs($mesero)
            ->post(route('mesero.enviar-orden', ['current_team' => $mesero->currentTeam, 'orden' => $orden]))
            ->assertRedirect();

        if ($index === 1) {
            fase6bAddProduct($this, $mesero, $orden->fresh(), $productos['barra'], 1, 'mesero');
            $this->actingAs($mesero)
                ->post(route('mesero.enviar-orden', ['current_team' => $mesero->currentTeam, 'orden' => $orden]))
                ->assertRedirect();
            fase6bAddProduct($this, $mesero, $orden->fresh(), $productos['sin_receta'], 1, 'mesero');
            $this->actingAs($mesero)
                ->post(route('mesero.enviar-orden', ['current_team' => $mesero->currentTeam, 'orden' => $orden]))
                ->assertRedirect();
        }
    }

    $ordenNormal = $ordenesMesa[0]->fresh();
    $ordenRondas = $ordenesMesa[1]->fresh();
    expect($ordenRondas->detalles()->where('numero_envio', 1)->count())->toBeGreaterThan(0)
        ->and($ordenRondas->detalles()->where('numero_envio', 2)->count())->toBeGreaterThan(0)
        ->and($ordenRondas->detalles()->where('numero_envio', 3)->count())->toBeGreaterThan(0);

    $this->actingAs($cocina)->post(route('cocina.estacion.tomar', [
        'current_team' => $cocina->currentTeam,
        'station' => EstacionPreparacion::query()->where('codigo', 'COCINA')->firstOrFail(),
        'orden' => $ordenNormal,
    ]))->assertRedirect();
    $this->actingAs($cocina)->post(route('cocina.estacion.completar', [
        'current_team' => $cocina->currentTeam,
        'station' => EstacionPreparacion::query()->where('codigo', 'COCINA')->firstOrFail(),
        'orden' => $ordenNormal,
    ]))->assertRedirect();
    $this->actingAs($barra)->post(route('barra.tomar', ['current_team' => $barra->currentTeam, 'orden' => $ordenNormal]))->assertRedirect();
    $this->actingAs($barra)->post(route('barra.completar', ['current_team' => $barra->currentTeam, 'orden' => $ordenNormal]))->assertRedirect();

    $oldWaiterOrder = $ordenesMesa[3]->fresh();
    $totalAntesMesero = (float) $oldWaiterOrder->total;
    $this->actingAs($admin)->post(route('admin.mesas-control.guardar-cambio-mesero', [
        'current_team' => $admin->currentTeam,
        'orden' => $oldWaiterOrder,
    ]), [
        'mesero_id' => $meseros[1]->id,
    ])->assertRedirect();
    expect((float) $oldWaiterOrder->fresh()->total)->toBe($totalAntesMesero)
        ->and((int) $oldWaiterOrder->fresh()->mesero_id)->toBe((int) $meseros[1]->id);

    $moveOrder = $ordenesMesa[5]->fresh();
    $oldMesaId = $moveOrder->mesa_id;
    $targetMesa = $mesas->skip(20)->first();
    $this->actingAs($admin)->post(route('admin.mesas-control.guardar-cambio-mesa', [
        'current_team' => $admin->currentTeam,
        'orden' => $moveOrder,
    ]), [
        'mesa_id' => $targetMesa->id,
    ])->assertRedirect();
    expect($moveOrder->fresh()->mesa_id)->toBe($targetMesa->id)
        ->and(Mesa::query()->findOrFail($oldMesaId)->estado)->toBe('DISPONIBLE')
        ->and($targetMesa->fresh()->estado)->toBe('OCUPADA');

    $destino = $ordenesMesa[6]->fresh();
    $origen = $ordenesMesa[7]->fresh();
    $mergeExpectedTotal = round((float) $destino->total + (float) $origen->total, 2);
    $this->actingAs($admin)->post(route('admin.mesas-control.guardar-juntar-cuentas', [
        'current_team' => $admin->currentTeam,
        'orden' => $destino,
    ]), [
        'orden_origen_id' => $origen->id,
    ])->assertRedirect();
    expect((float) $destino->fresh()->total)->toBe($mergeExpectedTotal)
        ->and($origen->fresh()->estado)->toBe('CANCELADA');

    $this->actingAs($admin)->from(route('admin.mesas-control.index', ['current_team' => $admin->currentTeam]))
        ->post(route('admin.mesas-control.guardar-juntar-cuentas', [
            'current_team' => $admin->currentTeam,
            'orden' => $destino,
        ]), ['orden_origen_id' => $destino->id])
        ->assertSessionHasErrors('orden_origen_id');

    $discountOrder = $ordenesMesa[8]->fresh();
    $this->actingAs($admin)->post(route('admin.mesas-control.aplicar-descuento-orden', [
        'current_team' => $admin->currentTeam,
        'orden' => $discountOrder,
    ]), [
        'tipo_descuento' => 'porcentaje',
        'valor_descuento' => 10,
    ])->assertRedirect();
    expect((float) $discountOrder->fresh()->descuento)->toBeGreaterThan(0);

    $this->actingAs($admin)->from(route('admin.mesas-control.index', ['current_team' => $admin->currentTeam]))
        ->post(route('admin.mesas-control.aplicar-descuento-orden', [
            'current_team' => $admin->currentTeam,
            'orden' => $discountOrder,
        ]), [
            'tipo_descuento' => 'monto',
            'valor_descuento' => -1,
        ])
        ->assertSessionHasErrors('valor_descuento');

    $cancelPendingOrder = $ordenesMesa[9]->fresh();
    fase6bAddProduct($this, $admin, $cancelPendingOrder, $productos['sin_receta'], 1, 'admin');
    $pending = $cancelPendingOrder->fresh()->detalles()->where('estado', 'PENDIENTE')->latest('id')->firstOrFail();
    $this->actingAs($admin)->delete(route('admin.mesas-control.eliminar-detalle', [
        'current_team' => $admin->currentTeam,
        'orden' => $cancelPendingOrder,
        'detalle' => $pending,
    ]))->assertRedirect();
    expect(OrdenDetalle::query()->whereKey($pending->id)->exists())->toBeFalse();

    $cancelPreparedOrder = $ordenesMesa[10]->fresh();
    $sentDetail = $cancelPreparedOrder->detalles()->where('estado', '!=', 'CANCELADO')->firstOrFail();
    $this->actingAs($admin)->post(route('admin.mesas-control.cancelar-detalle', [
        'current_team' => $admin->currentTeam,
        'orden' => $cancelPreparedOrder,
        'detalle' => $sentDetail,
    ]), [
        'cantidad_cancelar' => 1,
        'motivo' => 'Fase 6B cancelacion preparada',
    ])->assertRedirect();
    expect($sentDetail->fresh()->estado)->toBeIn(['CANCELADO', 'ENVIADO', 'LISTO', 'PARCIALMENTE_CANCELADO']);

    $cancelOrder = $ordenesMesa[11]->fresh();
    $this->actingAs($admin)->post(route('admin.mesas-control.cancelar-orden', [
        'current_team' => $admin->currentTeam,
        'orden' => $cancelOrder,
    ]), ['motivo' => 'Fase 6B cancelacion orden'])->assertRedirect();
    expect($cancelOrder->fresh()->estado)->toBe('CANCELADA');

    $paidOrders = collect([$ordenNormal, $ordenRondas, $destino, $discountOrder])
        ->merge($ordenesMesa->slice(12, 6))
        ->unique('id')
        ->values();

    $cashPaid = 0.0;
    foreach ($paidOrders as $idx => $orden) {
        $orden = $orden->fresh();
        if ($orden->estado === 'CANCELADA') {
            continue;
        }

        $this->actingAs($admin)->get(route('admin.mesas-control.imprimir', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]))->assertOk();

        $this->actingAs($admin)
            ->from(route('admin.mesas-control.index', ['current_team' => $admin->currentTeam, 'orden' => $orden]))
            ->post(route('admin.mesas-control.agregar-producto', [
                'current_team' => $admin->currentTeam,
                'orden' => $orden,
            ]), [
                'producto_id' => $productos['sin_receta']->id,
                'cantidad' => 1,
            ])
            ->assertSessionHasErrors('orden');

        $saldo = round((float) $orden->fresh()->saldo_pendiente, 2);
        $metodo = $idx % 3 === 1
            ? MetodoPago::query()->where('codigo', 'TARJETA')->firstOrFail()
            : MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail();
        $cashPaid += $metodo->codigo === 'EFECTIVO' ? $saldo : 0.0;

        fase6bPay($this, $cajero, $terminalCookie, $orden->fresh(), $saldo, $metodo, $metodo->codigo === 'EFECTIVO' ? $saldo + 50 : $saldo);
    }

    $mixedOrder = $ordenesMesa[18]->fresh();
    $this->actingAs($admin)->get(route('admin.mesas-control.imprimir', [
        'current_team' => $admin->currentTeam,
        'orden' => $mixedOrder,
    ]))->assertOk();
    $mixedSaldo = round((float) $mixedOrder->fresh()->saldo_pendiente, 2);
    $cashPart = round(min(300, max(1, $mixedSaldo / 2)), 2);
    $cardPart = round($mixedSaldo - $cashPart, 2);
    fase6bPayMixed($this, $cajero, $terminalCookie, $mixedOrder->fresh(), $cashPart, $cardPart);
    $cashPaid += $cashPart;

    $quickOrders = collect();
    foreach (range(1, 10) as $i) {
        $mesero = $meseros[$i % $meseros->count()];
        $this->actingAs($mesero)
            ->withUnencryptedCookie('restaurante_demo_cash_terminal', $terminalCookie)
            ->post(route('mesero.servicio-rapido.crear', ['current_team' => $mesero->currentTeam]), [
                'cliente_nombre' => "Rapido F6B {$i}",
            ])->assertRedirect();
        $quick = Orden::query()->where('tipo_servicio', 'PARA_LLEVAR')->latest('id')->firstOrFail();
        $quickOrders->push($quick);
        fase6bAddProduct($this, $mesero, $quick, $i % 2 ? $productos['barra'] : $productos['cocina'], 1, 'mesero');
        $this->actingAs($mesero)
            ->withUnencryptedCookie('restaurante_demo_cash_terminal', $terminalCookie)
            ->post(route('mesero.servicio-rapido.cobrar-imprimir', [
                'current_team' => $mesero->currentTeam,
                'orden' => $quick,
            ]), [
                'metodo_pago_id' => MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail()->id,
                'recibido' => (int) ceil((float) $quick->fresh()->total + 20),
            ])->assertRedirect();
        $cashPaid += (float) $quick->fresh()->total;
    }

    while (Orden::query()->abiertas()->exists()) {
        $orden = Orden::query()->abiertas()->latest('id')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.mesas-control.cancelar-orden', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]), ['motivo' => 'Fase 6B cierre de escenario abierto'])->assertRedirect();
    }

    $snapshot = fase6bSnapshot();
    $snapshotPath = storage_path('patch_backups/fase6b-simulation-backup.json');
    if (! is_dir(dirname($snapshotPath))) {
        mkdir(dirname($snapshotPath), 0755, true);
    }
    file_put_contents($snapshotPath, json_encode($snapshot, JSON_PRETTY_PRINT));
    $restored = json_decode((string) file_get_contents($snapshotPath), true);
    expect($restored)->toEqual($snapshot);

    $expectedCash = round(2000 + $cashPaid, 2);
    $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', $terminalCookie)
        ->post(route('caja.cerrar', ['current_team' => $cajero->currentTeam, 'caja' => $caja]), [
            'efectivo_contado' => $expectedCash,
            'observaciones' => null,
        ])->assertRedirect();

    $paidTotal = round((float) Pago::query()->where('estado', 'REGISTRADO')->sum('total_pagado'), 2);
    $cashMovements = round((float) MovimientoCaja::query()
        ->where('tipo', 'VENTA')
        ->where('metodo_pago_id', MetodoPago::query()->where('codigo', 'EFECTIVO')->value('id'))
        ->sum('monto'), 2);
    $detailsTotal = round((float) OrdenDetalle::query()
        ->where('estado', '!=', 'CANCELADO')
        ->sum('total'), 2);
    $ordersSubtotal = round((float) Orden::query()->where('estado', 'PAGADA')->sum('subtotal'), 2);
    $stockEsperado = $stockInicial - (float) InventarioMovimiento::query()
        ->where('inventario_item_id', $productos['item_receta']->id)
        ->where('tipo', 'SALIDA_VENTA')
        ->sum(DB::raw('ABS(cantidad)'));

    expect(Orden::query()->count())->toBeGreaterThanOrEqual(30)
        ->and(Mesa::query()->count())->toBeGreaterThanOrEqual(33)
        ->and(OrdenDetalle::query()->count())->toBeGreaterThanOrEqual(30)
        ->and($paidTotal)->toBe(round((float) Orden::query()->where('estado', 'PAGADA')->sum('total'), 2))
        ->and($cashMovements)->toBe(round($cashPaid, 2))
        ->and($detailsTotal)->toBeGreaterThanOrEqual($ordersSubtotal)
        ->and((float) $productos['item_receta']->fresh()->stock_actual)->toBe(round($stockEsperado, 4))
        ->and(Orden::query()->where('estado', 'PAGADA')->where('saldo_pendiente', '>', 0.009)->count())->toBe(0)
        ->and(Pago::query()->whereNull('orden_id')->count())->toBe(0)
        ->and(Mesa::query()->where('estado', 'OCUPADA')->whereDoesntHave('ordenes', fn ($query) => $query->abiertas())->count())->toBe(0)
        ->and(Ticket::query()->whereNull('impreso_at')->count())->toBe(0)
        ->and(MovimientoSistema::query()->whereIn('accion', ['CAMBIAR_MESERO', 'JUNTAR_CUENTAS', 'PRIMERA_IMPRESION_CUENTA'])->count())->toBeGreaterThanOrEqual(3)
        ->and(HistorialEstadoOrden::query()->count())->toBeGreaterThanOrEqual(3)
        ->and($caja->fresh()->estado)->toBe('CERRADA')
        ->and((float) $caja->fresh()->efectivo_esperado)->toBe($expectedCash)
        ->and((float) $caja->fresh()->diferencia)->toBe(0.0)
        ->and(is_file($snapshotPath))->toBeTrue();
});

test('inventory csv exports neutralize formula-like user controlled cells', function () {
    $admin = fase6bUser('ADMINISTRADOR', 'fase6b.csv@Restaurante Demo.test');
    $item = InventarioItem::query()->create([
        'codigo' => 'CSV-F6B',
        'nombre' => '=SUMA(1,1)',
        'categoria' => '@Categoria',
        'unidad_medida' => '+unidad',
        'stock_actual' => 10,
        'stock_minimo' => 0,
        'costo_unitario' => 2,
        'activo' => true,
    ]);
    $conteo = InventarioConteo::query()->create([
        'user_id' => $admin->id,
        'folio' => 'CNT-F6B-CSV',
        'estado' => 'APLICADO',
        'contado_at' => now(),
        'notas' => 'CSV injection test',
    ]);
    $conteo->detalles()->create([
        'inventario_item_id' => $item->id,
        'stock_sistema' => 10,
        'stock_fisico' => 9,
        'diferencia' => -1,
        'costo_unitario' => 2,
        'importe_diferencia' => -2,
        'notas' => '-nota',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.inventario.conteos.descargar', [
        'current_team' => $admin->currentTeam,
        'conteo' => $conteo,
        'formato' => 'csv',
    ]));

    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain("'=SUMA(1,1)")
        ->and($csv)->toContain("'@Categoria")
        ->and($csv)->toContain("'+unidad")
        ->and($csv)->toContain("'-nota");
});

function fase6bUser(string $roleCode, string $email): User
{
    $role = Role::query()->where('codigo', $roleCode)->firstOrFail();

    return User::factory()->create([
        'name' => "Fase 6B {$roleCode}",
        'email' => $email,
        'username' => Str::before($email, '@'),
        'role_id' => $role->id,
    ])->fresh(['currentTeam', 'role']);
}

function fase6bTerminal(User $user): TerminalCaja
{
    return TerminalCaja::query()->create([
        'team_id' => $user->currentTeam->id,
        'codigo' => 'F6B-CAJA-01',
        'nombre' => 'Fase 6B Caja 01',
        'activa' => true,
    ]);
}

function fase6bTerminalCookie(TerminalCaja $terminal): string
{
    $id = (string) $terminal->id;

    return $id.'|'.hash_hmac('sha256', $id, (string) config('app.key'));
}

function fase6bEnsureTables(int $minimum): void
{
    $area = Area::query()->firstOrCreate(['nombre' => 'Fase 6B Salon'], [
        'descripcion' => 'Area aislada para simulacion 6B',
        'orden' => 600,
        'activa' => true,
    ]);

    for ($i = Mesa::query()->count() + 1; $i <= $minimum; $i++) {
        Mesa::query()->create([
            'area_id' => $area->id,
            'numero' => "F6B-{$i}",
            'nombre' => "Mesa F6B {$i}",
            'capacidad' => 4,
            'estado' => 'DISPONIBLE',
            'activa' => true,
        ]);
    }
}

function fase6bProducts(): array
{
    $cocina = EstacionPreparacion::query()->where('codigo', 'COCINA')->firstOrFail();
    $barra = EstacionPreparacion::query()->where('codigo', 'BARRA')->firstOrFail();
    $categoria = Categoria::query()->firstOrCreate(['nombre' => 'Fase 6B'], [
        'estacion_preparacion_id' => $cocina->id,
        'orden' => 600,
        'activa' => true,
    ]);

    $item = InventarioItem::query()->create([
        'codigo' => 'F6B-RECETA',
        'nombre' => 'Insumo receta F6B',
        'categoria' => 'TESTING',
        'unidad_medida' => 'piezas',
        'stock_actual' => 500,
        'stock_minimo' => 0,
        'costo_unitario' => 5,
        'activo' => true,
    ]);

    $productoCocina = Producto::query()->create([
        'categoria_id' => $categoria->id,
        'estacion_preparacion_id' => $cocina->id,
        'codigo_interno' => 'F6B-COCINA',
        'nombre' => 'Plato cocina F6B',
        'precio' => 120,
        'impuesto_porcentaje' => 0,
        'tiempo_preparacion_minutos' => 10,
        'disponible' => true,
        'activo' => true,
    ]);
    $productoCocina->recetas()->create([
        'inventario_item_id' => $item->id,
        'cantidad' => 2,
        'unidad_medida' => 'piezas',
        'merma_porcentaje' => 0,
        'activo' => true,
    ]);

    $productoBarra = Producto::query()->create([
        'categoria_id' => $categoria->id,
        'estacion_preparacion_id' => $barra->id,
        'codigo_interno' => 'F6B-BARRA',
        'nombre' => 'Bebida barra F6B',
        'precio' => 55,
        'impuesto_porcentaje' => 0,
        'tiempo_preparacion_minutos' => 4,
        'disponible' => true,
        'activo' => true,
    ]);

    $productoSinReceta = Producto::query()->create([
        'categoria_id' => $categoria->id,
        'estacion_preparacion_id' => $cocina->id,
        'codigo_interno' => 'F6B-SIN-RECETA',
        'nombre' => 'Producto sin receta F6B',
        'precio' => 35,
        'impuesto_porcentaje' => 0,
        'tiempo_preparacion_minutos' => 5,
        'disponible' => true,
        'activo' => true,
    ]);

    $productoOpciones = Producto::query()->create([
        'categoria_id' => $categoria->id,
        'estacion_preparacion_id' => $cocina->id,
        'codigo_interno' => 'F6B-OPCIONES',
        'nombre' => 'Producto opciones F6B',
        'precio' => 100,
        'impuesto_porcentaje' => 0,
        'tiempo_preparacion_minutos' => 8,
        'disponible' => true,
        'activo' => true,
    ]);
    $modificador = Modificador::query()->create([
        'nombre' => 'Proteina F6B',
        'tipo_seleccion' => 'UNICA',
        'obligatorio' => true,
        'min_selecciones' => 1,
        'max_selecciones' => 1,
        'activo' => true,
    ]);
    $opcion = $modificador->opciones()->create([
        'nombre' => 'Arrachera F6B',
        'precio_delta' => 25,
        'orden' => 1,
        'activo' => true,
    ]);
    $productoOpciones->modificadores()->sync([$modificador->id => ['orden' => 1, 'activo' => true]]);
    $productoOpciones->setRelation('fase6b_opcion', $opcion);

    $productoInactivo = Producto::query()->create([
        'categoria_id' => $categoria->id,
        'estacion_preparacion_id' => $cocina->id,
        'codigo_interno' => 'F6B-INACTIVO',
        'nombre' => 'Producto inactivo F6B',
        'precio' => 10,
        'impuesto_porcentaje' => 0,
        'tiempo_preparacion_minutos' => 1,
        'disponible' => false,
        'activo' => false,
    ]);

    return [
        'cocina' => $productoCocina->fresh(['modificadores.opciones']),
        'barra' => $productoBarra->fresh(['modificadores.opciones']),
        'sin_receta' => $productoSinReceta->fresh(['modificadores.opciones']),
        'opciones' => $productoOpciones->fresh(['modificadores.opciones']),
        'inactivo' => $productoInactivo,
        'item_receta' => $item,
    ];
}

function fase6bModifierPayload(Producto $producto): array
{
    $producto->load('modificadores.opciones');
    $modificador = $producto->modificadores->first();
    $opcion = $modificador->opciones->first();

    return [
        'modificadores' => [
            $modificador->id => [$opcion->id],
        ],
    ];
}

function fase6bAddProduct($test, User $user, Orden $orden, Producto $producto, int $cantidad, string $surface, array $extra = []): void
{
    $route = $surface === 'admin' ? 'admin.mesas-control.agregar-producto' : 'mesero.agregar-producto';
    $payload = array_merge([
        'producto_id' => $producto->id,
        'cantidad' => $cantidad,
        'observaciones' => 'Fase 6B',
    ], $extra);

    $test->actingAs($user)
        ->post(route($route, ['current_team' => $user->currentTeam, 'orden' => $orden]), $payload)
        ->assertRedirect();
}

function fase6bPay($test, User $cajero, string $terminalCookie, Orden $orden, float $monto, MetodoPago $metodo, float $recibido): void
{
    $payload = [
        'request_uuid' => (string) Str::uuid(),
        'pagos' => [[
            'metodo_pago_id' => $metodo->id,
            'monto' => number_format($monto, 2, '.', ''),
            'recibido' => number_format($recibido, 2, '.', ''),
            'referencia' => $metodo->requiere_referencia ? 'F6B-AUTH' : null,
        ]],
    ];

    $test->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', $terminalCookie)
        ->post(route('caja.registrar-pago', ['current_team' => $cajero->currentTeam, 'orden' => $orden]), $payload)
        ->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));

    $test->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', $terminalCookie)
        ->post(route('caja.registrar-pago', ['current_team' => $cajero->currentTeam, 'orden' => $orden]), $payload)
        ->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
}

function fase6bPayMixed($test, User $cajero, string $terminalCookie, Orden $orden, float $cashPart, float $cardPart): void
{
    $efectivo = MetodoPago::query()->where('codigo', 'EFECTIVO')->firstOrFail();
    $tarjeta = MetodoPago::query()->where('codigo', 'TARJETA')->firstOrFail();

    $test->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', $terminalCookie)
        ->post(route('caja.registrar-pago', ['current_team' => $cajero->currentTeam, 'orden' => $orden]), [
            'request_uuid' => (string) Str::uuid(),
            'pagos' => [
                [
                    'metodo_pago_id' => $efectivo->id,
                    'monto' => number_format($cashPart, 2, '.', ''),
                    'recibido' => number_format($cashPart, 2, '.', ''),
                ],
                [
                    'metodo_pago_id' => $tarjeta->id,
                    'monto' => number_format($cardPart, 2, '.', ''),
                    'recibido' => number_format($cardPart, 2, '.', ''),
                    'referencia' => 'F6B-MIXTA',
                ],
            ],
        ])->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
}

function fase6bSnapshot(): array
{
    return [
        'orders' => [
            'count' => Orden::query()->count(),
            'paid_total' => round((float) Orden::query()->where('estado', 'PAGADA')->sum('total'), 2),
            'open_count' => Orden::query()->abiertas()->count(),
        ],
        'details' => [
            'count' => OrdenDetalle::query()->count(),
            'active_total' => round((float) OrdenDetalle::query()->where('estado', '!=', 'CANCELADO')->sum('total'), 2),
        ],
        'payments' => [
            'count' => Pago::query()->where('estado', 'REGISTRADO')->count(),
            'total' => round((float) Pago::query()->where('estado', 'REGISTRADO')->sum('total_pagado'), 2),
        ],
        'cash' => [
            'movements' => MovimientoCaja::query()->count(),
            'sales' => round((float) MovimientoCaja::query()->where('tipo', 'VENTA')->sum('monto'), 2),
        ],
        'inventory' => [
            'movements' => InventarioMovimiento::query()->count(),
        ],
        'audit' => [
            'movements' => MovimientoSistema::query()->count(),
        ],
    ];
}
