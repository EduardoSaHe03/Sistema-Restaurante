<?php

use App\Models\Caja;
use App\Models\Dispositivo;
use App\Models\MovimientoCaja;
use App\Models\Role;
use App\Models\TerminalCaja;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('admin dashboard shows quick access cards and closed register turn controls', function () {
    $admin = dashboardAdminUser();
    $terminal = dashboardCashTerminal($admin, 'CAJA-DASHBOARD');

    $response = $this->actingAs($admin)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', dashboardTerminalCookie($terminal))
        ->get(route('admin.index', ['current_team' => $admin->currentTeam]));

    $response->assertOk()
        ->assertSee('Comedor')
        ->assertSee(route('admin.mesas-control.index', ['current_team' => $admin->currentTeam]), false)
        ->assertSee('Inventario')
        ->assertSee(route('admin.inventario.index', ['current_team' => $admin->currentTeam]), false)
        ->assertSee('Servicio rapido')
        ->assertSee(route('admin.servicio-rapido', ['current_team' => $admin->currentTeam]), false)
        ->assertSee('Servicio a domicilio')
        ->assertSee(route('admin.ordenes-llevar.index', ['current_team' => $admin->currentTeam]), false)
        ->assertSee('Abrir turno')
        ->assertSee(route('caja.abrir', ['current_team' => $admin->currentTeam]), false)
        ->assertDontSee('Turno abierto')
        ->assertDontSee('ui-kicker text-emerald-700">Ventas', false)
        ->assertDontSee('Costo estimado del dia')
        ->assertDontSee('Margen estimado');
});

test('sales reports require explicit reports permission', function () {
    $user = dashboardRestrictedUser();

    $this->actingAs($user)
        ->get(route('admin.reportes.ventas', ['current_team' => $user->currentTeam]))
        ->assertForbidden();
});

test('admin dashboard shows open register turn state from the paired cash terminal', function () {
    $admin = dashboardAdminUser();
    $terminal = dashboardCashTerminal($admin, 'CAJA-DASHBOARD-ABIERTA');
    $caja = dashboardOpenCaja($admin, $terminal, 850, 'VESPERTINO');

    $response = $this->actingAs($admin)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', dashboardTerminalCookie($terminal))
        ->get(route('admin.index', ['current_team' => $admin->currentTeam]));

    $response->assertOk()
        ->assertSee('Turno abierto')
        ->assertSee('Caja Dashboard CAJA-DASHBOARD-ABIERTA')
        ->assertSee($admin->name)
        ->assertSee('$850.00')
        ->assertSee(route('caja.cerrar', ['current_team' => $admin->currentTeam, 'caja' => $caja]), false);
});

test('opening and closing turn from dashboard posts to the existing cash register endpoints', function () {
    $admin = dashboardAdminUser();
    $terminal = dashboardCashTerminal($admin, 'CAJA-DASHBOARD-FLUJO');

    $open = $this->actingAs($admin)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', dashboardTerminalCookie($terminal))
        ->from(route('admin.index', ['current_team' => $admin->currentTeam]))
        ->post(route('caja.abrir', ['current_team' => $admin->currentTeam]), [
            'fondo_inicial' => 700,
            'turno' => 'Dashboard',
        ]);

    $open->assertRedirect(route('caja.index', ['current_team' => $admin->currentTeam]));

    $caja = Caja::query()->where('terminal_caja_id', $terminal->id)->firstOrFail();

    expect($caja->estado)->toBe('ABIERTA')
        ->and((float) $caja->fondo_inicial)->toBe(700.0)
        ->and($terminal->fresh()->caja_abierta_id)->toBe($caja->id)
        ->and(MovimientoCaja::query()->where('caja_id', $caja->id)->where('tipo', 'APERTURA')->exists())->toBeTrue();

    $close = $this->actingAs($admin)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', dashboardTerminalCookie($terminal))
        ->from(route('admin.index', ['current_team' => $admin->currentTeam]))
        ->post(route('caja.cerrar', ['current_team' => $admin->currentTeam, 'caja' => $caja]), [
            'efectivo_contado' => 700,
            'observaciones' => 'Cierre desde dashboard',
        ]);

    $close->assertRedirect(route('caja.corte.ticket', [
        'current_team' => $admin->currentTeam,
        'caja' => $caja,
        'autoprint' => 1,
        'cerrada' => 1,
    ]));

    $caja->refresh();

    expect($caja->estado)->toBe('CERRADA')
        ->and((float) $caja->efectivo_esperado)->toBe(700.0)
        ->and((float) $caja->efectivo_contado)->toBe(700.0)
        ->and((float) $caja->diferencia)->toBe(0.0)
        ->and($terminal->fresh()->caja_abierta_id)->toBeNull()
        ->and(MovimientoCaja::query()->where('caja_id', $caja->id)->where('tipo', 'CORTE')->exists())->toBeTrue();
});

function dashboardAdminUser(): User
{
    $admin = User::query()->where('email', 'usuario2@example.com')->firstOrFail();
    $role = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();
    $admin->update(['role_id' => $role->id]);

    return $admin->fresh(['currentTeam', 'role']);
}

function dashboardRestrictedUser(): User
{
    $user = User::query()->where('email', 'usuario4@example.com')->firstOrFail();
    $role = Role::query()->where('codigo', 'CAJERO')->firstOrFail();
    $user->update(['role_id' => $role->id]);

    return $user->fresh(['currentTeam', 'role']);
}

function dashboardCashTerminal(User $user, string $code): TerminalCaja
{
    return TerminalCaja::query()->firstOrCreate(
        [
            'team_id' => $user->currentTeam->id,
            'codigo' => $code,
        ],
        [
            'nombre' => 'Caja Dashboard '.$code,
            'activa' => true,
        ],
    );
}

function dashboardTerminalCookie(TerminalCaja $terminal): string
{
    $id = (string) $terminal->id;

    return $id.'|'.hash_hmac('sha256', $id, (string) config('app.key'));
}

function dashboardOpenCaja(User $user, TerminalCaja $terminal, float $fondo, string $turno): Caja
{
    $dispositivo = Dispositivo::query()->firstOrCreate(
        ['codigo' => $terminal->codigo],
        [
            'nombre' => $terminal->nombre,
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
        'turno' => $turno,
        'fondo_inicial' => $fondo,
        'efectivo_esperado' => $fondo,
        'abierta_at' => now(),
    ]);

    $terminal->update(['caja_abierta_id' => $caja->id]);

    return $caja;
}
