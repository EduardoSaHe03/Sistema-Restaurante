<?php

use App\Models\Respaldo;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductionReadinessService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

function productionBackup(): Respaldo
{
    return Respaldo::query()->create([
        'tipo' => 'MANUAL',
        'estado' => 'COMPLETADO',
        'ruta' => 'storage/backups/test.sql',
        'tamano_bytes' => 1024,
        'incluye_base_datos' => true,
        'incluye_archivos' => true,
        'iniciado_at' => now()->subMinutes(10),
        'terminado_at' => now()->subMinutes(5),
        'metadata' => ['verification' => ['status' => 'PASSED']],
    ]);
}

function productionCatalogFixture(): array
{
    test()->seed(DatabaseSeeder::class);

    DB::table('configuracion_restaurante')->update([
        'nombre' => 'Restaurante Real',
        'direccion' => 'Av. Produccion 100',
        'telefono' => '555-123-4567',
        'updated_at' => now(),
    ]);

    $role = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();
    $user = User::query()->create([
        'name' => 'Admin Demo',
        'email' => 'usuario16@example.com',
        'password' => Hash::make('Example-Test-12345!'),
        'role_id' => $role->id,
    ]);

    $mesaId = DB::table('mesas')->value('id');
    $productoId = DB::table('productos')->value('id');
    $estacionId = DB::table('productos')->where('id', $productoId)->value('estacion_preparacion_id');
    $metodoPagoId = DB::table('metodos_pago')->value('id');

    return compact('user', 'mesaId', 'productoId', 'estacionId', 'metodoPagoId');
}

function insertOperationalFixture(array $fixture): void
{
    $cajaId = DB::table('cajas')->insertGetId([
        'cajero_id' => $fixture['user']->id,
        'estado' => 'ABIERTA',
        'fondo_inicial' => 100,
        'efectivo_esperado' => 100,
        'abierta_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $ordenId = DB::table('ordenes')->insertGetId([
        'folio' => 'ORD-PROD-001',
        'mesa_id' => $fixture['mesaId'],
        'mesero_id' => $fixture['user']->id,
        'estado' => 'ENVIADA',
        'subtotal' => 100,
        'impuestos' => 0,
        'total' => 100,
        'saldo_pendiente' => 100,
        'abierta_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $detalleId = DB::table('orden_detalles')->insertGetId([
        'orden_id' => $ordenId,
        'producto_id' => $fixture['productoId'],
        'estacion_preparacion_id' => $fixture['estacionId'],
        'cantidad' => 1,
        'precio_unitario' => 100,
        'total' => 100,
        'estado' => 'ENVIADO',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('order_item_station_statuses')->insert([
        'order_item_id' => $detalleId,
        'preparation_station_id' => $fixture['estacionId'],
        'status' => 'NUEVO',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $pagoId = DB::table('pagos')->insertGetId([
        'orden_id' => $ordenId,
        'caja_id' => $cajaId,
        'cajero_id' => $fixture['user']->id,
        'folio' => 'PAGO-PROD-001',
        'estado' => 'REGISTRADO',
        'subtotal' => 100,
        'total_pagado' => 100,
        'pagado_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('pago_detalles')->insert([
        'pago_id' => $pagoId,
        'metodo_pago_id' => $fixture['metodoPagoId'],
        'monto' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('movimientos_caja')->insert([
        'caja_id' => $cajaId,
        'pago_id' => $pagoId,
        'orden_id' => $ordenId,
        'user_id' => $fixture['user']->id,
        'metodo_pago_id' => $fixture['metodoPagoId'],
        'tipo' => 'VENTA',
        'monto' => 100,
        'concepto' => 'Venta prueba',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('sessions')->insert([
        'id' => 'session-produccion',
        'user_id' => $fixture['user']->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => 'payload',
        'last_activity' => time(),
    ]);

    DB::table('password_reset_tokens')->insert([
        'email' => 'usuario16@example.com',
        'token' => 'token',
        'created_at' => now(),
    ]);
}

test('production audit is read only and reports not ready for demo configuration', function () {
    $this->seed(DatabaseSeeder::class);

    $before = DB::table('configuracion_restaurante')->first();

    $this->artisan('restaurante:auditar-produccion')
        ->assertSuccessful()
        ->expectsOutputToContain('ESTADO PRODUCCION: NO LISTO');

    $after = DB::table('configuracion_restaurante')->first();

    expect($after->nombre)->toBe($before->nombre)
        ->and(DB::table('restaurant_system_meta')->count())->toBe(0);
});

test('production prepare defaults to dry run without deleting operational data', function () {
    $fixture = productionCatalogFixture();
    insertOperationalFixture($fixture);

    $this->artisan('restaurante:preparar-produccion')
        ->assertSuccessful()
        ->expectsOutputToContain('DRY-RUN');

    expect(DB::table('ordenes')->count())->toBe(1)
        ->and(DB::table('cajas')->count())->toBe(1)
        ->and(DB::table('restaurant_system_meta')->count())->toBe(0);
});

test('production prepare execute requires recent verified backup', function () {
    $fixture = productionCatalogFixture();
    insertOperationalFixture($fixture);

    $this->artisan('restaurante:preparar-produccion --execute --confirm="PREPARAR PRODUCCION"')
        ->expectsConfirmation('Esta accion limpiara datos operativos de arranque. Ya tienes respaldo reciente y verificado?', 'yes')
        ->assertFailed()
        ->expectsOutputToContain('No existe un respaldo COMPLETADO reciente');
});

test('production prepare execute cleans operations once and preserves base data', function () {
    $fixture = productionCatalogFixture();
    insertOperationalFixture($fixture);
    $backup = productionBackup();

    $preserved = [
        'users' => DB::table('users')->count(),
        'roles' => DB::table('roles')->count(),
        'permisos' => DB::table('permisos')->count(),
        'categorias' => DB::table('categorias')->count(),
        'productos' => DB::table('productos')->count(),
        'mesas' => DB::table('mesas')->count(),
        'inventario_items' => DB::table('inventario_items')->count(),
        'proveedores_restaurante' => DB::table('proveedores_restaurante')->count(),
    ];

    $this->artisan('restaurante:preparar-produccion --execute --confirm="PREPARAR PRODUCCION" --backup-id='.$backup->id)
        ->expectsConfirmation('Esta accion limpiara datos operativos de arranque. Ya tienes respaldo reciente y verificado?', 'yes')
        ->assertSuccessful()
        ->expectsOutputToContain('Preparacion de produccion completada.');

    foreach ($preserved as $table => $count) {
        expect(DB::table($table)->count())->toBe($count);
    }

    foreach (['ordenes', 'orden_detalles', 'pagos', 'pago_detalles', 'cajas', 'movimientos_caja', 'sessions', 'password_reset_tokens'] as $table) {
        expect(DB::table($table)->count())->toBe(0);
    }

    expect(app(ProductionReadinessService::class)->preparedAt())->not->toBeNull();

    $this->artisan('restaurante:preparar-produccion --execute --confirm="PREPARAR PRODUCCION" --backup-id='.$backup->id)
        ->expectsConfirmation('Esta accion limpiara datos operativos de arranque. Ya tienes respaldo reciente y verificado?', 'yes')
        ->assertFailed()
        ->expectsOutputToContain('La base ya fue preparada');
});

test('production verifier detects problems and passes after clean preparation markers', function () {
    $fixture = productionCatalogFixture();
    insertOperationalFixture($fixture);

    $this->artisan('restaurante:verificar-produccion')
        ->assertFailed()
        ->expectsOutputToContain('PRODUCCION NO LISTA');

    productionBackup();
    app(ProductionReadinessService::class)->prepare();

    $this->artisan('restaurante:verificar-produccion')
        ->assertSuccessful()
        ->expectsOutputToContain('OK PRODUCCION LISTA');
});

test('production seeders do not create demo users or disable custom catalog data', function () {
    $this->seed(DatabaseSeeder::class);

    $categoryId = DB::table('categorias')->insertGetId([
        'estacion_preparacion_id' => DB::table('estaciones_preparacion')->value('id'),
        'nombre' => 'Categoria Propia',
        'orden' => 999,
        'activa' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $productId = DB::table('productos')->insertGetId([
        'categoria_id' => $categoryId,
        'estacion_preparacion_id' => DB::table('estaciones_preparacion')->value('id'),
        'codigo_interno' => 'PRODUCTO_PROPIO',
        'nombre' => 'Producto Propio',
        'precio' => 42,
        'disponible' => true,
        'activo' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->seed(RestaurantSeeder::class);

    expect(DB::table('users')->where('email', 'usuario2@example.com')->exists())->toBeFalse()
        ->and(DB::table('categorias')->where('id', $categoryId)->value('activa'))->toBe(1)
        ->and(DB::table('productos')->where('id', $productId)->value('activo'))->toBe(1);
});

test('demo seeder is explicit and uses known demo accounts only when requested', function () {
    $this->seed(DatabaseSeeder::class);

    expect(DB::table('users')->where('email', 'usuario2@example.com')->exists())->toBeFalse();

    $this->seed(DemoSeeder::class);

    expect(DB::table('users')->where('email', 'usuario2@example.com')->exists())->toBeTrue();
});

test('initial administrator command validates password and assigns principal team', function () {
    $this->seed(DatabaseSeeder::class);

    $this->artisan('restaurante:crear-administrador --name="Admin Demo" --email=usuario17@example.com --password=password')
        ->assertFailed();

    $this->artisan('restaurante:crear-administrador --name="Admin Demo" --email=usuario17@example.com --username=admindemo --password="Example-Test-12345!"')
        ->assertSuccessful()
        ->expectsOutputToContain('Administrador creado.');

    $user = User::query()->where('email', 'usuario17@example.com')->firstOrFail();

    expect($user->current_team_id)->not->toBeNull()
        ->and($user->role->codigo)->toBe('ADMINISTRADOR')
        ->and(Hash::check('password', $user->password))->toBeFalse();
});
