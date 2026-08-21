<?php

use App\Models\Caja;
use App\Models\Dispositivo;
use App\Models\MovimientoCaja;
use App\Models\MovimientoSistema;
use App\Models\TerminalCaja;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RestaurantSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RestaurantSeeder::class);
    $this->seed(DemoSeeder::class);
});

test('paired browser can open one register for the physical terminal', function () {
    $cajero = registerDeviceUser('usuario4@example.com');
    $terminal = registerCashTerminal($cajero, 'CAJA-PRINCIPAL');

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', registerTerminalCookie($terminal))
        ->post(route('caja.abrir', [
            'current_team' => $cajero->currentTeam,
        ]), registerOpenPayload(500));

    $response->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $response->assertSessionHasNoErrors();

    $caja = Caja::query()->where('terminal_caja_id', $terminal->id)->firstOrFail();

    expect($caja->estado)->toBe('ABIERTA')
        ->and((int) $caja->terminal_abierta_id)->toBe($terminal->id)
        ->and((int) $terminal->fresh()->caja_abierta_id)->toBe($caja->id)
        ->and((float) $caja->fondo_inicial)->toBe(500.0);
});

test('second browser paired to the same terminal sees the same open register', function () {
    $cajero = registerDeviceUser('usuario4@example.com');
    $terminal = registerCashTerminal($cajero, 'CAJA-PRINCIPAL');
    registerOpenCaja($cajero, $terminal, 900, 'VESPERTINO');

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', registerTerminalCookie($terminal))
        ->get(route('caja.index', ['current_team' => $cajero->currentTeam]));

    $response->assertOk();
    $response->assertSee('Abierta');
    $response->assertSee('Caja Test CAJA-PRINCIPAL');
    $response->assertSee('Caja Principal');
    $response->assertSee('VESPERTINO');
    $response->assertSee('$900.00');
    $response->assertDontSee('Abrir caja');
});

test('second browser paired to the same terminal cannot create another register', function () {
    $cajero = registerDeviceUser('usuario4@example.com');
    $terminal = registerCashTerminal($cajero, 'CAJA-PRINCIPAL');
    $caja = registerOpenCaja($cajero, $terminal, 1200);

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', registerTerminalCookie($terminal))
        ->post(route('caja.abrir', [
            'current_team' => $cajero->currentTeam,
        ]), registerOpenPayload(300));

    $response->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $response->assertSessionHas('status', 'Esta terminal ya tenia una caja abierta. Se recupero la caja existente.');

    expect(Caja::query()->where('terminal_caja_id', $terminal->id)->where('estado', 'ABIERTA')->count())->toBe(1)
        ->and($terminal->fresh()->caja_abierta_id)->toBe($caja->id);
});

test('database guard prevents duplicate open registers for the same terminal', function () {
    $cajero = registerDeviceUser('usuario4@example.com');
    $terminal = registerCashTerminal($cajero, 'CAJA-CONCURRENTE');
    registerOpenCaja($cajero, $terminal, 1000);

    expect(fn () => registerOpenCaja($cajero, $terminal, 500))
        ->toThrow(QueryException::class);

    expect(Caja::query()->where('terminal_caja_id', $terminal->id)->where('estado', 'ABIERTA')->count())->toBe(1);
});

test('different physical terminals can open independent registers', function () {
    $cajero = registerDeviceUser('usuario4@example.com');
    $principal = registerCashTerminal($cajero, 'CAJA-PRINCIPAL');
    $barra = registerCashTerminal($cajero, 'CAJA-BARRA');
    registerOpenCaja($cajero, $principal, 1000);

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', registerTerminalCookie($barra))
        ->post(route('caja.abrir', [
            'current_team' => $cajero->currentTeam,
        ]), registerOpenPayload(700));

    $response->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));

    expect(Caja::query()->where('estado', 'ABIERTA')->count())->toBe(2)
        ->and($barra->fresh()->cajaAbierta()->exists())->toBeTrue();
});

test('browser without pairing cannot open a register or create random devices', function () {
    $cajero = registerDeviceUser('usuario4@example.com');

    $response = $this->actingAs($cajero)
        ->from(route('caja.index', ['current_team' => $cajero->currentTeam]))
        ->post(route('caja.abrir', [
            'current_team' => $cajero->currentTeam,
        ]), registerOpenPayload(500) + [
            'dispositivo_codigo' => 'CAJA-ALEATORIA',
        ]);

    $response->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));
    $response->assertSessionHasErrors('terminal');

    expect(Caja::query()->count())->toBe(0)
        ->and(Dispositivo::query()->where('codigo', 'CAJA-ALEATORIA')->exists())->toBeFalse();
});

test('manipulated form or local storage device code does not change the paired terminal', function () {
    $cajero = registerDeviceUser('usuario4@example.com');
    $terminal = registerCashTerminal($cajero, 'CAJA-PRINCIPAL');

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', registerTerminalCookie($terminal))
        ->post(route('caja.abrir', [
            'current_team' => $cajero->currentTeam,
        ]), registerOpenPayload(500) + [
            'dispositivo_codigo' => 'CAJA-FALSA',
            'dispositivo_nombre' => 'Caja Falsa',
        ]);

    $response->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));

    expect(Caja::query()->where('terminal_caja_id', $terminal->id)->count())->toBe(1)
        ->and(Dispositivo::query()->where('codigo', 'CAJA-PRINCIPAL')->exists())->toBeTrue()
        ->and(Dispositivo::query()->where('codigo', 'CAJA-FALSA')->exists())->toBeFalse();
});

test('invalid terminal cookie does not grant access', function () {
    $cajero = registerDeviceUser('usuario4@example.com');

    $index = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', '999|firma-invalida')
        ->get(route('caja.index', ['current_team' => $cajero->currentTeam]));

    $index->assertOk();
    $index->assertSee('Este navegador no esta vinculado a una terminal de caja.');

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', '999|firma-invalida')
        ->from(route('caja.index', ['current_team' => $cajero->currentTeam]))
        ->post(route('caja.abrir', [
            'current_team' => $cajero->currentTeam,
        ]), registerOpenPayload(500));

    $response->assertSessionHasErrors('terminal');
    expect(Caja::query()->count())->toBe(0);
});

test('only administrators can pair a browser with a cash terminal', function () {
    $supervisor = registerDeviceUser('usuario3@example.com');
    $admin = registerDeviceUser('usuario2@example.com');
    $terminal = registerCashTerminal($admin, 'CAJA-PRINCIPAL');

    $this->actingAs($supervisor)->post(route('caja.terminales.vincular', [
        'current_team' => $supervisor->currentTeam,
    ]), [
        'terminal_caja_id' => $terminal->id,
        'admin_password' => 'password',
    ])->assertForbidden();

    $response = $this->actingAs($admin)->post(route('caja.terminales.vincular', [
        'current_team' => $admin->currentTeam,
    ]), [
        'terminal_caja_id' => $terminal->id,
        'admin_password' => 'password',
    ]);

    $response->assertRedirect(route('caja.index', ['current_team' => $admin->currentTeam]));
    $response->assertCookie('restaurante_demo_cash_terminal');

    expect(MovimientoSistema::query()->where('accion', 'VINCULAR_TERMINAL_CAJA')->count())->toBe(1);
});

test('closing a register clears the terminal open register reference', function () {
    $cajero = registerDeviceUser('usuario4@example.com');
    $admin = registerDeviceUser('usuario2@example.com');
    $terminal = registerCashTerminal($cajero, 'CAJA-PRINCIPAL');
    $caja = registerOpenCaja($cajero, $terminal, 1000);

    $response = $this->actingAs($admin)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', registerTerminalCookie($terminal))
        ->post(route('caja.cerrar', [
            'current_team' => $admin->currentTeam,
            'caja' => $caja,
        ]), [
            'efectivo_contado' => 1000,
            'observaciones' => 'Recuperacion administrativa',
        ]);

    $response->assertRedirect(route('caja.corte.ticket', [
        'current_team' => $admin->currentTeam,
        'caja' => $caja,
        'autoprint' => 1,
        'cerrada' => 1,
    ]));

    expect($caja->fresh()->estado)->toBe('CERRADA')
        ->and($caja->fresh()->terminal_abierta_id)->toBeNull()
        ->and($terminal->fresh()->caja_abierta_id)->toBeNull()
        ->and(MovimientoCaja::query()->where('caja_id', $caja->id)->where('tipo', 'CORTE')->value('concepto'))->toBe('Cierre administrativo de caja');
});

test('new register can be opened after closing the previous one for the same terminal', function () {
    $cajero = registerDeviceUser('usuario4@example.com');
    $admin = registerDeviceUser('usuario2@example.com');
    $terminal = registerCashTerminal($cajero, 'CAJA-REAPERTURA');
    $caja = registerOpenCaja($cajero, $terminal, 1000);

    $this->actingAs($admin)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', registerTerminalCookie($terminal))
        ->post(route('caja.cerrar', [
            'current_team' => $admin->currentTeam,
            'caja' => $caja,
        ]), [
            'efectivo_contado' => 1000,
            'observaciones' => 'Cierre para reapertura',
        ])->assertRedirect(route('caja.corte.ticket', [
            'current_team' => $admin->currentTeam,
            'caja' => $caja,
            'autoprint' => 1,
            'cerrada' => 1,
        ]));

    $response = $this->actingAs($cajero)
        ->withUnencryptedCookie('restaurante_demo_cash_terminal', registerTerminalCookie($terminal))
        ->post(route('caja.abrir', [
            'current_team' => $cajero->currentTeam,
        ]), registerOpenPayload(600));

    $response->assertRedirect(route('caja.index', ['current_team' => $cajero->currentTeam]));

    expect(Caja::query()->where('terminal_caja_id', $terminal->id)->where('estado', 'ABIERTA')->count())->toBe(1)
        ->and(Caja::query()->where('terminal_caja_id', $terminal->id)->count())->toBe(2);
});

function registerDeviceUser(string $email): User
{
    return User::query()->where('email', $email)->firstOrFail();
}

function registerCashTerminal(User $user, string $code): TerminalCaja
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

function registerTerminalCookie(TerminalCaja $terminal): string
{
    $id = (string) $terminal->id;

    return $id.'|'.hash_hmac('sha256', $id, (string) config('app.key'));
}

function registerOpenPayload(float $fondo): array
{
    return [
        'fondo_inicial' => $fondo,
        'turno' => 'TEST',
    ];
}

function registerOpenCaja(User $user, TerminalCaja $terminal, float $fondo, string $turno = 'TEST'): Caja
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
