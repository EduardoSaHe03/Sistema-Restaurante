<?php

use App\Models\EstacionPreparacion;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('sensitive permissions are assigned to operational roles without giving refunds to cashier', function () {
    $supervisor = Role::query()->where('codigo', 'SUPERVISOR')->firstOrFail();
    $cashier = Role::query()->where('codigo', 'CAJERO')->firstOrFail();

    expect($supervisor->tienePermiso('PAGOS.CANCELAR'))->toBeTrue()
        ->and($supervisor->tienePermiso('PAGOS.DEVOLVER'))->toBeTrue()
        ->and($supervisor->tienePermiso('CAJA.MOVIMIENTOS_AUTORIZAR'))->toBeTrue()
        ->and($cashier->tienePermiso('TICKETS.REIMPRIMIR'))->toBeTrue()
        ->and($cashier->tienePermiso('PAGOS.DEVOLVER'))->toBeFalse();
});

test('deactivating a product preserves old order details and product history', function () {
    $admin = User::query()->where('email', 'usuario2@example.com')->firstOrFail();
    $product = Producto::query()->where('activo', true)->firstOrFail();
    $order = Orden::query()->create([
        'folio' => 'HIST-'.fake()->unique()->numberBetween(1000, 9999),
        'tipo_servicio' => 'COMER_EN_RESTAURANTE',
        'estado' => 'PAGADA',
        'subtotal' => 100,
        'impuestos' => 0,
        'total' => 100,
        'saldo_pendiente' => 0,
        'cerrada_at' => now(),
    ]);
    $stationId = $product->estacion_preparacion_id
        ?: $product->preparationStations()->value('estaciones_preparacion.id')
        ?: EstacionPreparacion::query()->value('id');

    expect($stationId)->not->toBeNull();

    $detail = OrdenDetalle::query()->create([
        'orden_id' => $order->id,
        'producto_id' => $product->id,
        'estacion_preparacion_id' => $stationId,
        'cantidad' => 1,
        'precio_unitario' => 100,
        'impuesto_porcentaje' => 0,
        'total' => 100,
        'estado' => 'ENTREGADO',
    ]);

    $response = $this->actingAs($admin)->delete(route('admin.crud.destroy', [
        'current_team' => $admin->currentTeam,
        'resource' => 'productos',
        'id' => $product->id,
    ]));

    $response->assertRedirect();
    expect(Producto::query()->whereKey($product->id)->exists())->toBeTrue()
        ->and($product->fresh()->activo)->toBeFalse()
        ->and($product->fresh()->disponible)->toBeFalse()
        ->and($detail->fresh()->producto_id)->toBe($product->id)
        ->and($detail->fresh()->producto?->nombre)->toBe($product->nombre);
});

test('deactivating a user preserves the user row and disables employee access', function () {
    $admin = User::query()->where('email', 'usuario2@example.com')->firstOrFail();
    $waiter = User::query()->where('email', 'usuario5@example.com')->firstOrFail();

    $response = $this->actingAs($admin)->delete(route('admin.crud.destroy', [
        'current_team' => $admin->currentTeam,
        'resource' => 'usuarios',
        'id' => $waiter->id,
    ]));

    $response->assertRedirect();
    expect(User::query()->whereKey($waiter->id)->exists())->toBeTrue()
        ->and($waiter->fresh()->empleadoActivo())->toBeFalse();
});

test('private local storage is not exposed through the public storage route', function () {
    Storage::disk('local')->put('security-audit/private-receipt.txt', 'venta-total=999999');

    $response = $this->get('/storage/security-audit/private-receipt.txt');

    expect($response->getStatusCode())->toBeIn([403, 404]);
});

test('security check fails if the private local disk is configured as publicly served', function () {
    config(['filesystems.disks.local.serve' => true]);

    $this->artisan('restaurante:security-check')
        ->assertFailed()
        ->expectsOutputToContain('disco privado local expuesto por HTTP');
});

test('product image uploads reject executable client extensions', function () {
    $admin = User::query()->where('email', 'usuario2@example.com')->firstOrFail();

    $response = $this->actingAs($admin)->post(route('admin.crud.store', [
        'current_team' => $admin->currentTeam,
        'resource' => 'productos',
    ]), [
        'codigo_interno' => 'IMG-SEC',
        'nombre' => 'Imagen segura auditoria',
        'categoria_id' => Producto::query()->value('categoria_id'),
        'preparation_station_ids' => [EstacionPreparacion::query()
            ->where('activa', true)
            ->whereIn('codigo', ['ESTACION_1', 'ESTACION_2'])
            ->value('id')],
        'precio' => 99,
        'costo_aproximado' => 40,
        'impuesto_porcentaje' => 0,
        'disponible' => true,
        'activo' => true,
        'imagen_path' => UploadedFile::fake()->image('avatar.php', 80, 80),
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors('imagen_path');

    expect(Producto::query()->where('codigo_interno', 'IMG-SEC')->exists())->toBeFalse();
});

test('product image uploads fail with validation when the public image directory is not writable', function () {
    $admin = User::query()->where('email', 'usuario2@example.com')->firstOrFail();

    $response = $this->actingAs($admin)->post(route('admin.crud.store', [
        'current_team' => $admin->currentTeam,
        'resource' => 'productos',
    ]), [
        'codigo_interno' => 'IMG-SAFE',
        'nombre' => 'avatar original name',
        'categoria_id' => Producto::query()->value('categoria_id'),
        'preparation_station_ids' => [EstacionPreparacion::query()
            ->where('activa', true)
            ->whereIn('codigo', ['ESTACION_1', 'ESTACION_2'])
            ->value('id')],
        'precio' => 99,
        'costo_aproximado' => 40,
        'impuesto_porcentaje' => 0,
        'disponible' => true,
        'activo' => true,
        'imagen_path' => UploadedFile::fake()->image('avatar.jpg', 80, 80),
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors('imagen_path');

    expect(Producto::query()->where('codigo_interno', 'IMG-SAFE')->exists())->toBeFalse();
});
