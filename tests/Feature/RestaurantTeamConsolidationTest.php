<?php

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Support\PrincipalRestaurantTeam;
use Illuminate\Support\Facades\DB;

test('audit command reports team consolidation state without writing data', function () {
    $user = User::factory()->create();
    $beforeTeams = Team::query()->count();
    $beforeCurrentTeam = $user->fresh()->current_team_id;

    $this->artisan('restaurante:auditar-team')
        ->assertSuccessful()
        ->expectsOutputToContain('AUDITORIA RESTAURANTE UNICO');

    expect(Team::query()->count())->toBe($beforeTeams)
        ->and($user->fresh()->current_team_id)->toBe($beforeCurrentTeam);
});

test('verify command returns ok when data is consolidated', function () {
    User::factory()->create();

    $this->artisan('restaurante:verificar-team')
        ->assertSuccessful()
        ->expectsOutputToContain('OK');
});

test('verify command detects users outside principal team', function () {
    $user = User::factory()->create();
    $principal = PrincipalRestaurantTeam::resolve();

    DB::table('team_members')
        ->where('team_id', $principal->id)
        ->where('user_id', $user->id)
        ->delete();

    $this->artisan('restaurante:verificar-team')
        ->assertFailed()
        ->expectsOutputToContain('Hay usuarios sin membresia en el Team principal.');
});

test('consolidation migration collapses teams and duplicate terminals while preserving cash history', function () {
    $admin = User::factory()->create();
    $principal = PrincipalRestaurantTeam::resolve();
    $extraTeam = Team::factory()->create(['name' => 'Team duplicado']);
    $otherUser = User::factory()->create();

    $extraTeam->members()->attach($otherUser, ['role' => 'member']);
    $otherUser->forceFill(['current_team_id' => $extraTeam->id])->save();

    $canonicalTerminalId = DB::table('terminales_caja')->insertGetId([
        'team_id' => $principal->id,
        'codigo' => 'CAJA-PRINCIPAL',
        'nombre' => 'Caja principal',
        'activa' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $duplicateTerminalId = DB::table('terminales_caja')->insertGetId([
        'team_id' => $extraTeam->id,
        'codigo' => 'CAJA-PRINCIPAL',
        'nombre' => 'Caja principal duplicada',
        'activa' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $historicalCajaId = DB::table('cajas')->insertGetId([
        'cajero_id' => $admin->id,
        'terminal_caja_id' => $duplicateTerminalId,
        'terminal_abierta_id' => $duplicateTerminalId,
        'estado' => 'CERRADA',
        'fondo_inicial' => 100,
        'efectivo_esperado' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('terminales_caja')
        ->where('id', $duplicateTerminalId)
        ->update(['caja_abierta_id' => $historicalCajaId]);

    DB::table('inventario_compras')->insert([
        'team_id' => $extraTeam->id,
        'folio' => 'COMPRA-TEAM-DUP',
        'estado' => 'REGISTRADA',
        'total' => 0,
        'request_uuid' => '00000000-0000-4000-8000-000000000001',
        'comprado_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('inventario_conteos')->insert([
        'team_id' => $extraTeam->id,
        'folio' => 'CONTEO-TEAM-DUP',
        'estado' => 'APLICADO',
        'request_uuid' => '00000000-0000-4000-8000-000000000002',
        'contado_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    TeamInvitation::factory()->create([
        'team_id' => $extraTeam->id,
        'invited_by' => $admin->id,
        'accepted_at' => null,
    ]);

    (require database_path('migrations/2026_08_12_000001_consolidate_single_restaurant_team.php'))->up();

    expect(Team::query()->whereNull('deleted_at')->count())->toBe(1)
        ->and($otherUser->fresh()->current_team_id)->toBe($principal->id)
        ->and($otherUser->fresh()->belongsToTeam($principal))->toBeTrue();

    $this->assertDatabaseHas('cajas', [
        'id' => $historicalCajaId,
        'terminal_caja_id' => $canonicalTerminalId,
    ]);

    $this->assertDatabaseHas('terminales_caja', [
        'id' => $duplicateTerminalId,
        'team_id' => $principal->id,
        'activa' => false,
        'caja_abierta_id' => null,
    ]);

    expect(DB::table('terminales_caja')->where('codigo', 'CAJA-PRINCIPAL')->where('activa', true)->count())->toBe(1)
        ->and(DB::table('inventario_compras')->where('team_id', '<>', $principal->id)->count())->toBe(0)
        ->and(DB::table('inventario_conteos')->where('team_id', '<>', $principal->id)->count())->toBe(0)
        ->and(DB::table('team_invitations')->whereNull('accepted_at')->count())->toBe(0)
        ->and(DB::table('team_members')->where('team_id', '<>', $principal->id)->count())->toBe(0);

    $this->artisan('restaurante:verificar-team')->assertSuccessful();
});
