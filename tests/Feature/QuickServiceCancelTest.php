<?php

use App\Models\Categoria;
use App\Models\EstacionPreparacion;
use App\Models\Orden;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use App\Services\PreparationStationService;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
});

test('mesero can cancel an open quick service order', function () {
    $mesero = User::factory()->create([
        'role_id' => Role::query()->where('codigo', 'MESERO')->firstOrFail()->id,
    ]);
    $station = EstacionPreparacion::query()->where('codigo', 'ESTACION_1')->firstOrFail();
    $categoria = Categoria::query()->firstOrFail();
    $producto = Producto::query()->create([
        'categoria_id' => $categoria->id,
        'estacion_preparacion_id' => $station->id,
        'codigo_interno' => 'SR-CANCEL-TEST',
        'nombre' => 'Producto cancelacion rapida',
        'precio' => 120,
        'impuesto_porcentaje' => 0,
        'disponible' => true,
        'activo' => true,
    ]);
    $producto->preparationStations()->sync([$station->id]);
    $orden = Orden::query()->create([
        'folio' => 'SR-CANCEL-'.fake()->unique()->numberBetween(1000, 9999),
        'mesa_id' => null,
        'mesero_id' => $mesero->id,
        'cliente_nombre' => 'Cliente prueba',
        'tipo_servicio' => 'PARA_LLEVAR',
        'numero_personas' => 1,
        'estado' => 'ENVIADA',
        'subtotal' => 120,
        'impuestos' => 0,
        'total' => 120,
        'saldo_pendiente' => 120,
        'abierta_at' => now(),
        'enviada_at' => now(),
        'creado_por_id' => $mesero->id,
    ]);
    $detalle = $orden->detalles()->create([
        'producto_id' => $producto->id,
        'estacion_preparacion_id' => $station->id,
        'cantidad' => 1,
        'precio_unitario' => 120,
        'impuesto_porcentaje' => 0,
        'total' => 120,
        'estado' => 'ENVIADO',
        'enviado_at' => now(),
        'numero_envio' => 1,
    ]);

    app(PreparationStationService::class)->crearEstadosParaDetalles([$detalle]);

    $response = $this
        ->actingAs($mesero)
        ->post(route('mesero.servicio-rapido.cancelar', [
            'current_team' => $mesero->currentTeam,
            'orden' => $orden,
        ]), [
            'motivo_cancelacion' => 'Cliente cancelo pedido',
        ]);

    $response->assertRedirect(route('mesero.servicio-rapido', ['current_team' => $mesero->currentTeam]));
    $response->assertSessionHasNoErrors();

    expect($orden->fresh()->estado)->toBe('CANCELADA')
        ->and($orden->fresh()->total)->toEqual('0.00')
        ->and($detalle->fresh()->estado)->toBe('CANCELADO')
        ->and(Orden::query()->abiertas()->whereKey($orden->id)->exists())->toBeFalse();
});
