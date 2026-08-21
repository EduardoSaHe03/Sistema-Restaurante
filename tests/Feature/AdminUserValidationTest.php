<?php

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Support\PrincipalRestaurantTeam;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

test('admin can create a mesero with a four digit pin', function () {
    $this->seed(RoleSeeder::class);

    $adminRole = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $admin = User::factory()->create([
        'role_id' => $adminRole->id,
    ]);

    $response = $this
        ->actingAs($admin)
        ->post(route('admin.crud.store', [
            'current_team' => $admin->currentTeam,
            'resource' => 'usuarios',
        ]), [
            'name' => 'Mesero PIN',
            'email' => 'usuario9@example.com',
            'password' => '1234',
            'role_id' => $meseroRole->id,
            'telefono' => null,
            'turno' => 'VESPERTINO',
            'activo' => '1',
        ]);

    $response->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'usuario9@example.com')->firstOrFail();

    expect($user->role_id)->toBe($meseroRole->id)
        ->and(Hash::check('1234', $user->password))->toBeTrue()
        ->and($user->current_team_id)->toBe(PrincipalRestaurantTeam::resolve()->id)
        ->and($user->fresh()->teams()->count())->toBe(1)
        ->and(Team::query()->where('is_personal', true)->count())->toBe(0);
});

test('admin cannot create a mesero with non numeric pin', function () {
    $this->seed(RoleSeeder::class);

    $adminRole = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $admin = User::factory()->create([
        'role_id' => $adminRole->id,
    ]);

    $response = $this
        ->actingAs($admin)
        ->from(route('admin.crud.create', [
            'current_team' => $admin->currentTeam,
            'resource' => 'usuarios',
        ]))
        ->post(route('admin.crud.store', [
            'current_team' => $admin->currentTeam,
            'resource' => 'usuarios',
        ]), [
            'name' => 'Mesero Letras',
            'email' => 'usuario10@example.com',
            'password' => '12a4',
            'role_id' => $meseroRole->id,
            'telefono' => null,
            'turno' => 'VESPERTINO',
            'activo' => '1',
        ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors(['password']);

    expect(User::query()->where('email', 'usuario10@example.com')->exists())->toBeFalse();
});

test('admin cannot assign the same pin to two waiters', function () {
    $this->seed(RoleSeeder::class);

    $adminRole = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();
    $meseroRole = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $admin = User::factory()->create([
        'role_id' => $adminRole->id,
    ]);
    User::factory()->create([
        'role_id' => $meseroRole->id,
        'password' => '4321',
    ]);

    $response = $this
        ->actingAs($admin)
        ->from(route('admin.crud.create', [
            'current_team' => $admin->currentTeam,
            'resource' => 'usuarios',
        ]))
        ->post(route('admin.crud.store', [
            'current_team' => $admin->currentTeam,
            'resource' => 'usuarios',
        ]), [
            'name' => 'Mesero PIN Repetido',
            'email' => 'usuario11@example.com',
            'password' => '4321',
            'role_id' => $meseroRole->id,
            'telefono' => null,
            'turno' => 'VESPERTINO',
            'activo' => '1',
        ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors(['password']);

    expect(User::query()->where('email', 'usuario11@example.com')->exists())->toBeFalse();
});
