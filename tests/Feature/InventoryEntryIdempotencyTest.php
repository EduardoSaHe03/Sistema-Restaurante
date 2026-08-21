<?php

use App\Enums\TeamRole;
use App\Models\InventarioCategoria;
use App\Models\InventarioCompra;
use App\Models\InventarioConteo;
use App\Models\InventarioDocumento;
use App\Models\InventarioItem;
use App\Models\InventarioLote;
use App\Models\InventarioMovimiento;
use App\Models\InventarioUbicacion;
use App\Models\InventarioUnidad;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);

    seedInventoryEntryCatalogs();
});

test('compra manual repetida con el mismo request uuid aumenta stock una sola vez', function () {
    $admin = inventoryEntryAdmin();
    $item = inventoryEntryItem('COMPRA-MANUAL', 10, 5);
    $uuid = (string) Str::uuid();
    $payload = inventoryEntryPurchasePayload($item, $uuid, 10, 15);

    $first = $this->actingAs($admin)->post(route('admin.inventario.compras.store', [
        'current_team' => $admin->currentTeam,
    ]), $payload);
    $second = $this->actingAs($admin)->post(route('admin.inventario.compras.store', [
        'current_team' => $admin->currentTeam,
    ]), $payload);

    $first->assertSessionHasNoErrors();
    $second->assertSessionHasNoErrors();

    expect((float) $item->fresh()->stock_actual)->toBe(20.0)
        ->and((float) $item->fresh()->costo_unitario)->toBe(10.0)
        ->and(InventarioCompra::query()->where('request_uuid', $uuid)->count())->toBe(1)
        ->and(InventarioMovimiento::query()->where('inventario_item_id', $item->id)->where('tipo', 'ENTRADA_COMPRA')->count())->toBe(1)
        ->and(InventarioLote::query()->where('inventario_item_id', $item->id)->count())->toBe(1);
});

test('compra manual repetida con el mismo request uuid y contenido distinto devuelve conflicto controlado', function () {
    $admin = inventoryEntryAdmin();
    $item = inventoryEntryItem('COMPRA-CONTENIDO-DIFERENTE', 10, 5);
    $uuid = (string) Str::uuid();

    $this->actingAs($admin)->post(route('admin.inventario.compras.store', [
        'current_team' => $admin->currentTeam,
    ]), inventoryEntryPurchasePayload($item, $uuid, 10, 15))->assertSessionHasNoErrors();

    $response = $this->actingAs($admin)->post(route('admin.inventario.compras.store', [
        'current_team' => $admin->currentTeam,
    ]), inventoryEntryPurchasePayload($item, $uuid, 7, 30));

    $response->assertSessionHasErrors('request_uuid');

    expect((float) $item->fresh()->stock_actual)->toBe(20.0)
        ->and(InventarioCompra::query()->where('request_uuid', $uuid)->count())->toBe(1)
        ->and(InventarioMovimiento::query()->where('inventario_item_id', $item->id)->where('tipo', 'ENTRADA_COMPRA')->count())->toBe(1);
});

test('mismo request uuid en otro team no filtra ni bloquea la compra de ese team', function () {
    $admin = inventoryEntryAdmin();
    $otroAdmin = inventoryEntryAdminOnNewTeam();
    $uuid = (string) Str::uuid();
    $itemPrimerTeam = inventoryEntryItem('COMPRA-TEAM-A', 10, 5);
    $itemSegundoTeam = inventoryEntryItem('COMPRA-TEAM-B', 4, 2);

    $this->actingAs($admin)->post(route('admin.inventario.compras.store', [
        'current_team' => $admin->currentTeam,
    ]), inventoryEntryPurchasePayload($itemPrimerTeam, $uuid, 10, 15))->assertSessionHasNoErrors();

    $this->actingAs($otroAdmin)->post(route('admin.inventario.compras.store', [
        'current_team' => $otroAdmin->currentTeam,
    ]), inventoryEntryPurchasePayload($itemSegundoTeam, $uuid, 3, 8))->assertSessionHasNoErrors();

    expect((float) $itemPrimerTeam->fresh()->stock_actual)->toBe(20.0)
        ->and((float) $itemSegundoTeam->fresh()->stock_actual)->toBe(7.0)
        ->and(InventarioCompra::query()->where('request_uuid', $uuid)->count())->toBe(2)
        ->and(InventarioCompra::query()->where('request_uuid', $uuid)->pluck('team_id')->unique()->count())->toBe(2);
});

test('confirmar dos veces el mismo documento de compra aplica una sola entrada y reutiliza la compra', function () {
    $admin = inventoryEntryAdmin();
    $item = inventoryEntryItem('COMPRA-DOC', 10, 5);
    $documento = inventoryEntryDocument('COMPRA');
    $payload = inventoryEntryDocumentPurchasePayload($item, 10, 15);

    $first = $this->actingAs($admin)->post(route('admin.inventario.compras.documentos.confirmar', [
        'current_team' => $admin->currentTeam,
        'documento' => $documento,
    ]), $payload);
    $second = $this->actingAs($admin)->post(route('admin.inventario.compras.documentos.confirmar', [
        'current_team' => $admin->currentTeam,
        'documento' => $documento,
    ]), $payload);

    $first->assertRedirect(route('admin.inventario.compras', ['current_team' => $admin->currentTeam]));
    $second->assertRedirect(route('admin.inventario.compras', ['current_team' => $admin->currentTeam]));

    expect((float) $item->fresh()->stock_actual)->toBe(20.0)
        ->and((float) $item->fresh()->costo_unitario)->toBe(10.0)
        ->and(InventarioCompra::query()->count())->toBe(1)
        ->and(InventarioMovimiento::query()->where('inventario_item_id', $item->id)->where('tipo', 'ENTRADA_COMPRA')->count())->toBe(1)
        ->and(InventarioLote::query()->where('inventario_item_id', $item->id)->count())->toBe(1)
        ->and($documento->fresh()->estado)->toBe('CONFIRMADO');
});

test('dos usuarios confirmando el mismo documento de compra producen una sola aplicacion', function () {
    $admin = inventoryEntryAdmin();
    $otroAdmin = inventoryEntrySecondAdmin();
    $item = inventoryEntryItem('COMPRA-DOS-USUARIOS', 8, 4);
    $documento = inventoryEntryDocument('COMPRA');
    $payload = inventoryEntryDocumentPurchasePayload($item, 4, 12);

    $this->actingAs($admin)->post(route('admin.inventario.compras.documentos.confirmar', [
        'current_team' => $admin->currentTeam,
        'documento' => $documento,
    ]), $payload)->assertSessionHasNoErrors();

    $this->actingAs($otroAdmin)->post(route('admin.inventario.compras.documentos.confirmar', [
        'current_team' => $otroAdmin->currentTeam,
        'documento' => $documento,
    ]), $payload)->assertSessionHasNoErrors();

    expect((float) $item->fresh()->stock_actual)->toBe(12.0)
        ->and(InventarioCompra::query()->count())->toBe(1)
        ->and(InventarioMovimiento::query()->where('inventario_item_id', $item->id)->where('tipo', 'ENTRADA_COMPRA')->count())->toBe(1);
});

test('fallo en segundo detalle de compra revierte la entrada del primero', function () {
    $admin = inventoryEntryAdmin();
    $primerItem = inventoryEntryItem('COMPRA-ROLLBACK-A', 5, 2);
    $segundoItem = inventoryEntryItem('COMPRA-ROLLBACK-B', 3, 1);
    $documento = inventoryEntryDocument('COMPRA');

    $response = $this->actingAs($admin)->from(route('admin.inventario.compras.documentos.show', [
        'current_team' => $admin->currentTeam,
        'documento' => $documento,
    ]))->post(route('admin.inventario.compras.documentos.confirmar', [
        'current_team' => $admin->currentTeam,
        'documento' => $documento,
    ]), inventoryEntryInvalidSecondPurchasePayload($primerItem, $segundoItem));

    $response->assertSessionHasErrors('unidad_medida');

    expect((float) $primerItem->fresh()->stock_actual)->toBe(5.0)
        ->and((float) $segundoItem->fresh()->stock_actual)->toBe(3.0)
        ->and(InventarioCompra::query()->count())->toBe(0)
        ->and(InventarioMovimiento::query()->whereIn('inventario_item_id', [$primerItem->id, $segundoItem->id])->count())->toBe(0)
        ->and(InventarioLote::query()->whereIn('inventario_item_id', [$primerItem->id, $segundoItem->id])->count())->toBe(0)
        ->and($documento->fresh()->estado)->toBe('REVISION');
});

test('documento confirmado no puede abrirse como borrador para edicion', function () {
    $admin = inventoryEntryAdmin();
    $documento = inventoryEntryDocument('COMPRA', ['estado' => 'CONFIRMADO']);

    $this->actingAs($admin)->get(route('admin.inventario.compras.documentos.show', [
        'current_team' => $admin->currentTeam,
        'documento' => $documento,
    ]))->assertForbidden();
});

test('formularios manuales de compra y conteo muestran captura simplificada', function () {
    $admin = inventoryEntryAdmin();
    inventoryEntryItem('FORMULARIO-MANUAL', 10, 3);

    $this->actingAs($admin)->get(route('admin.inventario.compras', [
        'current_team' => $admin->currentTeam,
        'modo' => 'manual',
    ]))
        ->assertOk()
        ->assertSee('Buscar o seleccionar insumo')
        ->assertSee('Cantidad')
        ->assertSee('Unidad')
        ->assertSee('Guardar compra')
        ->assertSee('Indicar contenido por pieza?')
        ->assertSee('Contenido de cada pieza')
        ->assertSee('Unidad del contenido')
        ->assertSeeHtml('name="request_uuid"')
        ->assertSeeHtml('data-piece-panel hidden')
        ->assertSeeHtml('data-piece-content disabled')
        ->assertSeeHtml('data-content-unit disabled');

    $this->actingAs($admin)->get(route('admin.inventario.conteos', [
        'current_team' => $admin->currentTeam,
    ]))
        ->assertOk()
        ->assertSee('Buscar o seleccionar insumo')
        ->assertSee('Cantidad encontrada')
        ->assertSee('Unidad')
        ->assertSee('Guardar conteo')
        ->assertSee('El inventario se ajustara a la cantidad fisica encontrada cuando el conteo sea autorizado.')
        ->assertSee('Indicar contenido por pieza?')
        ->assertSee('Contenido de cada pieza')
        ->assertSee('Unidad del contenido')
        ->assertSeeHtml('name="request_uuid"')
        ->assertSeeHtml('data-piece-panel hidden')
        ->assertSeeHtml('data-piece-content disabled')
        ->assertSeeHtml('data-content-unit disabled');
});

test('captura manual por piezas no exige contenido y conserva request uuid en errores', function () {
    $admin = inventoryEntryAdmin();
    $item = inventoryEntryItem('PIEZAS-SIN-CONTENIDO', 10, 3);
    $uuidCompra = (string) Str::uuid();
    $uuidConteo = (string) Str::uuid();

    $this->actingAs($admin)->post(route('admin.inventario.compras.store', [
        'current_team' => $admin->currentTeam,
    ]), [
        'request_uuid' => $uuidCompra,
        'comprado_at' => now()->toDateString(),
        'detalles' => [[
            'inventario_item_id' => $item->id,
            'cantidad' => 2,
            'unidad_capturada' => 'piezas',
            'contenido_por_pieza' => null,
            'unidad_contenido' => null,
        ]],
    ])->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.inventario.conteos.store', [
        'current_team' => $admin->currentTeam,
    ]), [
        'request_uuid' => $uuidConteo,
        'detalles' => [[
            'inventario_item_id' => $item->id,
            'stock_fisico' => 12,
            'unidad_capturada' => 'piezas',
            'contenido_por_pieza' => null,
            'unidad_contenido' => null,
        ]],
    ])->assertSessionHasNoErrors();

    $invalid = $this->actingAs($admin)->from(route('admin.inventario.compras', [
        'current_team' => $admin->currentTeam,
    ]))->post(route('admin.inventario.compras.store', [
        'current_team' => $admin->currentTeam,
    ]), [
        'request_uuid' => (string) Str::uuid(),
        'comprado_at' => now()->toDateString(),
        'detalles' => [[
            'inventario_item_id' => null,
            'cantidad' => 0,
            'unidad_capturada' => 'piezas',
        ]],
    ]);

    $invalid->assertSessionHasErrors('detalles')
        ->assertSessionHasInput('request_uuid');
});

test('conteo manual con request uuid repetido y autorizacion doble aplica ajustes una sola vez', function () {
    $admin = inventoryEntryAdmin();
    $item = inventoryEntryItem('CONTEO-MANUAL', 10, 3);
    $uuid = (string) Str::uuid();

    $this->actingAs($admin)->post(route('admin.inventario.conteos.store', [
        'current_team' => $admin->currentTeam,
    ]), inventoryEntryCountPayload($item, $uuid, 15))->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.inventario.conteos.store', [
        'current_team' => $admin->currentTeam,
    ]), inventoryEntryCountPayload($item, $uuid, 15))->assertSessionHasNoErrors();

    $conteo = InventarioConteo::query()->where('request_uuid', $uuid)->firstOrFail();

    $this->actingAs($admin)->post(route('admin.inventario.conteos.autorizar', [
        'current_team' => $admin->currentTeam,
        'conteo' => $conteo,
    ]))->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.inventario.conteos.autorizar', [
        'current_team' => $admin->currentTeam,
        'conteo' => $conteo,
    ]))->assertSessionHasNoErrors();

    expect((float) $item->fresh()->stock_actual)->toBe(15.0)
        ->and(InventarioConteo::query()->where('request_uuid', $uuid)->count())->toBe(1)
        ->and($conteo->fresh()->estado)->toBe('APLICADO')
        ->and(InventarioMovimiento::query()->where('inventario_item_id', $item->id)->where('inventario_conteo_id', $conteo->id)->count())->toBe(1);
});

test('confirmar dos veces documento de conteo no duplica diferencias ni movimientos', function () {
    $admin = inventoryEntryAdmin();
    $item = inventoryEntryItem('CONTEO-DOC', 10, 3);
    $documento = inventoryEntryDocument('CONTEO');
    $payload = inventoryEntryDocumentCountPayload($item, 15);

    expect((float) $item->fresh()->stock_actual)->toBe(10.0)
        ->and(InventarioMovimiento::query()->where('inventario_item_id', $item->id)->count())->toBe(0);

    $this->actingAs($admin)->post(route('admin.inventario.conteos.documentos.confirmar', [
        'current_team' => $admin->currentTeam,
        'documento' => $documento,
    ]), $payload)->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.inventario.conteos.documentos.confirmar', [
        'current_team' => $admin->currentTeam,
        'documento' => $documento,
    ]), $payload)->assertSessionHasNoErrors();

    $conteo = InventarioConteo::query()->firstOrFail();
    $detalle = $conteo->detalles()->firstOrFail();
    $movimiento = InventarioMovimiento::query()
        ->where('inventario_item_id', $item->id)
        ->where('tipo', 'AJUSTE_POSITIVO')
        ->firstOrFail();
    $metadata = $detalle->metadata;

    expect((float) $item->fresh()->stock_actual)->toBe(15.0)
        ->and((float) $item->fresh()->costo_unitario)->toBe(3.0)
        ->and(InventarioConteo::query()->count())->toBe(1)
        ->and((int) $documento->fresh()->metadata['inventario_conteo_id'])->toBe($conteo->id)
        ->and((float) $detalle->stock_sistema)->toBe(10.0)
        ->and((float) $detalle->stock_fisico)->toBe(15.0)
        ->and((float) $detalle->diferencia)->toBe(5.0)
        ->and((float) $metadata['stock_anterior'])->toBe(10.0)
        ->and((float) $metadata['cantidad_capturada'])->toBe(15.0)
        ->and($metadata['unidad_capturada'])->toBe('piezas')
        ->and((float) $metadata['cantidad_convertida'])->toBe(15.0)
        ->and($metadata['unidad_base'])->toBe('piezas')
        ->and((float) $metadata['diferencia'])->toBe(5.0)
        ->and($metadata['tipo_diferencia'])->toBe('sobrante')
        ->and(InventarioMovimiento::query()->where('inventario_item_id', $item->id)->where('tipo', 'AJUSTE_POSITIVO')->count())->toBe(1)
        ->and((float) $movimiento->cantidad)->toBe(5.0)
        ->and((float) $movimiento->stock_antes)->toBe(10.0)
        ->and((float) $movimiento->stock_despues)->toBe(15.0)
        ->and($documento->fresh()->estado)->toBe('CONFIRMADO');
});

function seedInventoryEntryCatalogs(): void
{
    foreach ([
        ['codigo' => 'piezas', 'nombre' => 'Pieza', 'abreviatura' => 'pz', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => true],
        ['codigo' => 'cajas', 'nombre' => 'Caja', 'abreviatura' => 'caja', 'dimension' => 'CONTEO', 'factor_base' => 1, 'es_base' => false],
    ] as $unidad) {
        InventarioUnidad::query()->updateOrCreate(['codigo' => $unidad['codigo']], $unidad + ['activa' => true]);
    }

    InventarioCategoria::query()->updateOrCreate(['nombre' => 'GENERAL'], ['activa' => true]);
    InventarioUbicacion::query()->updateOrCreate(['nombre' => 'Almacen principal'], ['tipo' => 'ALMACEN', 'activa' => true]);
}

function inventoryEntryAdmin(string $email = 'usuario2@example.com'): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function inventoryEntrySecondAdmin(): User
{
    $admin = inventoryEntryAdmin();
    $team = $admin->currentTeam;

    $user = User::query()->create([
        'name' => 'Segundo administrador',
        'email' => 'segundo-usuario2@example.com',
        'password' => 'password',
        'role_id' => $admin->role_id,
        'current_team_id' => $team->id,
    ]);

    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    return $user->fresh('currentTeam');
}

function inventoryEntryAdminOnNewTeam(): User
{
    $admin = inventoryEntryAdmin();
    $team = Team::factory()->create(['name' => 'Otro Restaurante Inventario']);
    $user = User::query()->create([
        'name' => 'Administrador otro team',
        'email' => 'usuario13@example.com',
        'password' => 'password',
        'role_id' => $admin->role_id,
        'current_team_id' => $team->id,
    ]);

    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);

    return $user->fresh('currentTeam');
}

function inventoryEntryItem(string $codigo, float $stock, float $costo): InventarioItem
{
    $unidad = InventarioUnidad::query()->where('codigo', 'piezas')->firstOrFail();
    $categoria = InventarioCategoria::query()->firstOrFail();
    $ubicacion = InventarioUbicacion::query()->first();

    return InventarioItem::query()->create([
        'codigo' => $codigo.'-'.Str::upper(Str::random(5)),
        'nombre' => 'Insumo '.$codigo,
        'inventario_categoria_id' => $categoria->id,
        'categoria' => $categoria->nombre,
        'unidad_base_id' => $unidad->id,
        'unidad_compra_preferida_id' => $unidad->id,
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

function inventoryEntryDocument(string $tipo, array $overrides = []): InventarioDocumento
{
    $admin = inventoryEntryAdmin();

    return InventarioDocumento::query()->create($overrides + [
        'user_id' => $admin->id,
        'tipo' => $tipo,
        'estado' => 'REVISION',
        'nombre_original' => strtolower($tipo).'-test.jpg',
        'ruta_archivo' => 'inventario-documentos/test/'.Str::uuid().'.jpg',
        'mime_type' => 'image/jpeg',
        'tamano' => 100,
        'hash_archivo' => Str::random(64),
        'metadata' => [],
    ]);
}

function inventoryEntryPurchasePayload(InventarioItem $item, string $uuid, float $cantidad, float $costo): array
{
    return inventoryEntryDocumentPurchasePayload($item, $cantidad, $costo) + [
        'request_uuid' => $uuid,
    ];
}

function inventoryEntryDocumentPurchasePayload(InventarioItem $item, float $cantidad, float $costo): array
{
    return [
        'comprado_at' => now()->toDateString(),
        'detalles' => [
            [
                'inventario_item_id' => $item->id,
                'cantidad' => $cantidad,
                'costo_unitario' => $costo,
                'unidad_compra' => 'piezas',
                'cantidad_presentacion' => 1,
                'unidad_presentacion' => 'piezas',
            ],
        ],
    ];
}

function inventoryEntryInvalidSecondPurchasePayload(InventarioItem $primerItem, InventarioItem $segundoItem): array
{
    return [
        'comprado_at' => now()->toDateString(),
        'detalles' => [
            [
                'inventario_item_id' => $primerItem->id,
                'cantidad' => 2,
                'costo_unitario' => 4,
                'cantidad_presentacion' => 1,
                'unidad_presentacion' => 'piezas',
            ],
            [
                'inventario_item_id' => $segundoItem->id,
                'cantidad' => 2,
                'costo_unitario' => 4,
                'cantidad_presentacion' => 1,
                'unidad_presentacion' => 'metros',
            ],
        ],
    ];
}

function inventoryEntryCountPayload(InventarioItem $item, string $uuid, float $stockFisico): array
{
    return [
        'request_uuid' => $uuid,
        'detalles' => [
            [
                'inventario_item_id' => $item->id,
                'stock_fisico' => $stockFisico,
                'notas' => 'Conteo test',
            ],
        ],
    ];
}

function inventoryEntryDocumentCountPayload(InventarioItem $item, float $stockFisico): array
{
    return [
        'detalles' => [
            [
                'inventario_item_id' => $item->id,
                'stock_fisico' => $stockFisico,
                'notas' => 'Conteo desde documento test',
            ],
        ],
    ];
}
