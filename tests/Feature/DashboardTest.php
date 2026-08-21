<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));

    $this->followingRedirects()
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Acceso al restaurante');
});

test('authenticated users with a role are redirected to their dashboard', function () {
    $this->seed(RoleSeeder::class);

    $role = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $role->id,
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertRedirect(route('admin.index'));
});
