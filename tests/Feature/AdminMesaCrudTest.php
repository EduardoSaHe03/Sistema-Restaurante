<?php

use App\Models\Area;
use App\Models\Mesa;
use App\Models\Orden;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
});

test('admin can create a table from catalog crud', function () {
    $admin = adminUser();
    $area = Area::query()->where('nombre', 'Planta baja')->firstOrFail();

    $response = $this
        ->actingAs($admin)
        ->post(route('admin.crud.store', [
            'current_team' => $admin->currentTeam,
            'resource' => 'mesas',
        ]), [
            'area_id' => $area->id,
            'numero' => '99',
            'nombre' => 'Mesa privada',
            'capacidad' => 6,
            'estado' => 'DISPONIBLE',
            'mesero_id' => null,
            'activa' => '1',
        ]);

    $response->assertRedirect(route('admin.crud.index', [
        'current_team' => $admin->currentTeam,
        'resource' => 'mesas',
    ]));
    $response->assertSessionHasNoErrors();

    expect(Mesa::query()
        ->where('area_id', $area->id)
        ->where('numero', '99')
        ->where('nombre', 'Mesa privada')
        ->where('capacidad', 6)
        ->where('estado', 'DISPONIBLE')
        ->where('activa', true)
        ->exists())->toBeTrue();
});

test('admin can edit a table and keep number unique inside area', function () {
    $admin = adminUser();
    $area = Area::query()->where('nombre', 'Terraza')->firstOrFail();
    $mesa = Mesa::query()->where('numero', 'T1')->firstOrFail();

    $response = $this
        ->actingAs($admin)
        ->put(route('admin.crud.update', [
            'current_team' => $admin->currentTeam,
            'resource' => 'mesas',
            'id' => $mesa->id,
        ]), [
            'area_id' => $area->id,
            'numero' => 'T9',
            'nombre' => 'Terraza VIP',
            'capacidad' => 8,
            'estado' => 'RESERVADA',
            'mesero_id' => null,
            'activa' => '1',
        ]);

    $response->assertSessionHasNoErrors();

    expect($mesa->fresh())
        ->numero->toBe('T9')
        ->nombre->toBe('Terraza VIP')
        ->capacidad->toBe(8)
        ->estado->toBe('RESERVADA')
        ->activa->toBeTrue();
});

test('admin cannot create duplicate table number in the same area', function () {
    $admin = adminUser();
    $area = Area::query()->where('nombre', 'Planta baja')->firstOrFail();

    $response = $this
        ->actingAs($admin)
        ->from(route('admin.crud.create', [
            'current_team' => $admin->currentTeam,
            'resource' => 'mesas',
        ]))
        ->post(route('admin.crud.store', [
            'current_team' => $admin->currentTeam,
            'resource' => 'mesas',
        ]), [
            'area_id' => $area->id,
            'numero' => '1',
            'nombre' => 'Duplicada',
            'capacidad' => 4,
            'estado' => 'DISPONIBLE',
            'mesero_id' => null,
            'activa' => '1',
        ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors(['numero']);
});

test('admin deletion deactivates table without history loss', function () {
    $admin = adminUser();
    $mesa = Mesa::query()->where('estado', 'DISPONIBLE')->where('activa', true)->firstOrFail();

    $response = $this
        ->actingAs($admin)
        ->delete(route('admin.crud.destroy', [
            'current_team' => $admin->currentTeam,
            'resource' => 'mesas',
            'id' => $mesa->id,
        ]));

    $response->assertRedirect(route('admin.crud.index', [
        'current_team' => $admin->currentTeam,
        'resource' => 'mesas',
    ]));

    expect($mesa->fresh())
        ->activa->toBeFalse()
        ->estado->toBe('FUERA_DE_SERVICIO')
        ->mesero_id->toBeNull();
});

test('admin cannot deactivate a table with an open account', function () {
    $admin = adminUser();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $mesero = User::factory()->create([
        'role_id' => $meseroRole->id,
    ]);
    $mesa = Mesa::query()->where('estado', 'DISPONIBLE')->where('activa', true)->firstOrFail();

    Orden::query()->create([
        'folio' => 'ORD-CRUD-MESA',
        'mesa_id' => $mesa->id,
        'mesero_id' => $mesero->id,
        'numero_personas' => 2,
        'estado' => 'BORRADOR',
        'subtotal' => 0,
        'impuestos' => 0,
        'total' => 0,
        'saldo_pendiente' => 0,
        'abierta_at' => now(),
    ]);

    $response = $this
        ->actingAs($admin)
        ->delete(route('admin.crud.destroy', [
            'current_team' => $admin->currentTeam,
            'resource' => 'mesas',
            'id' => $mesa->id,
        ]));

    $response->assertRedirect(route('admin.crud.index', [
        'current_team' => $admin->currentTeam,
        'resource' => 'mesas',
    ]));
    $response->assertSessionHas('error');

    expect($mesa->fresh()->activa)->toBeTrue();
});

test('admin cannot deactivate a table with an open account from edit form', function () {
    $admin = adminUser();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $mesero = User::factory()->create([
        'role_id' => $meseroRole->id,
    ]);
    $mesa = Mesa::query()->where('estado', 'DISPONIBLE')->where('activa', true)->firstOrFail();

    Orden::query()->create([
        'folio' => 'ORD-CRUD-MESA-EDIT',
        'mesa_id' => $mesa->id,
        'mesero_id' => $mesero->id,
        'numero_personas' => 2,
        'estado' => 'BORRADOR',
        'subtotal' => 0,
        'impuestos' => 0,
        'total' => 0,
        'saldo_pendiente' => 0,
        'abierta_at' => now(),
    ]);

    $response = $this
        ->actingAs($admin)
        ->from(route('admin.crud.edit', [
            'current_team' => $admin->currentTeam,
            'resource' => 'mesas',
            'id' => $mesa->id,
        ]))
        ->put(route('admin.crud.update', [
            'current_team' => $admin->currentTeam,
            'resource' => 'mesas',
            'id' => $mesa->id,
        ]), [
            'area_id' => $mesa->area_id,
            'numero' => $mesa->numero,
            'nombre' => $mesa->nombre,
            'capacidad' => $mesa->capacidad,
            'estado' => 'DISPONIBLE',
            'mesero_id' => null,
        ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors(['activa']);

    expect($mesa->fresh()->activa)->toBeTrue();
});

test('admin product capture opens as a full page instead of workspace modal', function () {
    $admin = adminUser();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $mesero = User::factory()->create([
        'role_id' => $meseroRole->id,
    ]);
    $mesa = Mesa::query()->where('estado', 'DISPONIBLE')->where('activa', true)->firstOrFail();

    $orden = Orden::query()->create([
        'folio' => 'ORD-PRODUCTOS-MODAL',
        'mesa_id' => $mesa->id,
        'mesero_id' => $mesero->id,
        'numero_personas' => 2,
        'estado' => 'BORRADOR',
        'subtotal' => 0,
        'impuestos' => 0,
        'total' => 0,
        'saldo_pendiente' => 0,
        'abierta_at' => now(),
    ]);

    $response = $this
        ->actingAs($admin)
        ->get(route('admin.mesas-control.productos', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]));

    $response
        ->assertOk()
        ->assertSee('data-modal-fragment="productos"', false)
        ->assertSee('Volver a cuenta')
        ->assertSee('Agregar a Mesa')
        ->assertSee('<html', false)
        ->assertDontSee('data-workspace-async-form', false);
});

test('admin table product links do not open the workspace modal', function () {
    $admin = adminUser();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $mesero = User::factory()->create([
        'role_id' => $meseroRole->id,
    ]);
    $mesa = Mesa::query()->where('estado', 'DISPONIBLE')->where('activa', true)->firstOrFail();

    $orden = Orden::query()->create([
        'folio' => 'ORD-PRODUCTOS-FULL-PAGE-LINK',
        'mesa_id' => $mesa->id,
        'mesero_id' => $mesero->id,
        'numero_personas' => 2,
        'estado' => 'BORRADOR',
        'subtotal' => 0,
        'impuestos' => 0,
        'total' => 0,
        'saldo_pendiente' => 0,
        'abierta_at' => now(),
    ]);

    $response = $this
        ->actingAs($admin)
        ->get(route('admin.mesas-control.index', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]));

    $productUrl = route('admin.mesas-control.productos', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]);

    $response
        ->assertOk()
        ->assertSee('href="'.$productUrl.'"', false)
        ->assertDontSee('href="'.$productUrl.'?modal=1"', false)
        ->assertDontSee('data-modal-title="Capturar productos', false);
});

test('admin product capture mutations stay on the product capture page', function () {
    $admin = adminUser();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $mesero = User::factory()->create([
        'role_id' => $meseroRole->id,
    ]);
    $mesa = Mesa::query()->where('estado', 'DISPONIBLE')->where('activa', true)->firstOrFail();
    $producto = Producto::query()->disponibles()->firstOrFail();

    $orden = Orden::query()->create([
        'folio' => 'ORD-PRODUCTOS-MODAL-MUTATE',
        'mesa_id' => $mesa->id,
        'mesero_id' => $mesero->id,
        'numero_personas' => 2,
        'estado' => 'BORRADOR',
        'subtotal' => 0,
        'impuestos' => 0,
        'total' => 0,
        'saldo_pendiente' => 0,
        'abierta_at' => now(),
    ]);

    $addResponse = $this
        ->actingAs($admin)
        ->post(route('admin.mesas-control.agregar-producto', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]), [
            'producto_id' => $producto->id,
            'cantidad' => 1,
        ]);

    $addResponse->assertRedirect(route('admin.mesas-control.productos', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));

    $detalle = $orden->fresh()->detalles()->firstOrFail();

    $updateResponse = $this
        ->actingAs($admin)
        ->patch(route('admin.mesas-control.actualizar-detalle', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
            'detalle' => $detalle,
        ]), [
            'accion' => 'incrementar',
        ]);

    $updateResponse->assertRedirect(route('admin.mesas-control.productos', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));

    $deleteResponse = $this
        ->actingAs($admin)
        ->delete(route('admin.mesas-control.eliminar-detalle', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
            'detalle' => $detalle,
        ]));

    $deleteResponse->assertRedirect(route('admin.mesas-control.productos', [
        'current_team' => $admin->currentTeam,
        'orden' => $orden,
    ]));
});

test('admin cannot add unavailable products to a table order by direct request', function () {
    $admin = adminUser();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $mesero = User::factory()->create([
        'role_id' => $meseroRole->id,
    ]);
    $mesa = Mesa::query()->where('estado', 'DISPONIBLE')->where('activa', true)->firstOrFail();
    $producto = Producto::query()->disponibles()->firstOrFail();
    $producto->forceFill(['disponible' => false])->save();

    $orden = Orden::query()->create([
        'folio' => 'ORD-PRODUCTO-NO-DISPONIBLE',
        'mesa_id' => $mesa->id,
        'mesero_id' => $mesero->id,
        'numero_personas' => 2,
        'estado' => 'BORRADOR',
        'subtotal' => 0,
        'impuestos' => 0,
        'total' => 0,
        'saldo_pendiente' => 0,
        'abierta_at' => now(),
    ]);

    $response = $this
        ->actingAs($admin)
        ->post(route('admin.mesas-control.agregar-producto', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]), [
            'producto_id' => $producto->id,
            'cantidad' => 1,
        ]);

    $response->assertStatus(422);

    expect($orden->fresh()->detalles()->exists())->toBeFalse();
});

test('admin table account cannot open cash modal before printing account', function () {
    $admin = adminUser();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $mesero = User::factory()->create([
        'role_id' => $meseroRole->id,
    ]);
    $mesa = Mesa::query()->where('estado', 'DISPONIBLE')->where('activa', true)->firstOrFail();

    $orden = Orden::query()->create([
        'folio' => 'ORD-COBRO-SIN-IMPRESION',
        'mesa_id' => $mesa->id,
        'mesero_id' => $mesero->id,
        'numero_personas' => 2,
        'estado' => 'CUENTA_SOLICITADA',
        'subtotal' => 100,
        'impuestos' => 0,
        'total' => 100,
        'saldo_pendiente' => 100,
        'abierta_at' => now(),
        'cuenta_solicitada_at' => now(),
        'cuenta_bloqueada' => false,
        'ticket_impresiones_count' => 0,
    ]);

    $response = $this
        ->actingAs($admin)
        ->get(route('admin.mesas-control.index', [
            'current_team' => $admin->currentTeam,
            'orden' => $orden,
        ]));

    $response
        ->assertOk()
        ->assertSee('data-requires-printed="true"', false)
        ->assertSee('Mesa no impresa. Por favor, antes de cobrarla imprimela.', false);
});

function adminUser(): User
{
    $adminRole = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();

    return User::factory()->create([
        'role_id' => $adminRole->id,
    ])->fresh('currentTeam');
}
