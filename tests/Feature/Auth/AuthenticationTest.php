<?php

use App\Models\User;
use App\Models\Role;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('team.dashboard', [
            'current_team' => $user->currentTeam,
        ], absolute: false));

    $this->assertAuthenticated();
});

test('passkey login response redirects to the current team dashboard', function () {
    $user = User::factory()->create();

    $request = Request::create(route('login', absolute: false), 'GET', server: [
        'HTTP_ACCEPT' => 'application/json',
    ]);
    $request->setLaravelSession($this->app['session.store']);
    $request->setUserResolver(fn () => $user);

    $jsonResponse = app(PasskeyLoginResponse::class)->toResponse($request);

    expect($jsonResponse->getData()->redirect)->toBe(route('team.dashboard', [
        'current_team' => $user->currentTeam,
    ]));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('guest visiting protected route is redirected to login once', function () {
    $response = $this->get(route('dashboard'));

    $response
        ->assertRedirect(route('login'))
        ->assertStatus(302);

    $this->followingRedirects()
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Acceso al restaurante');
});

test('unauthenticated json request receives json 401', function () {
    $this->getJson(route('dashboard'))
        ->assertUnauthorized()
        ->assertJson([
            'message' => 'No autenticado.',
        ]);
});

test('authenticated user can refresh dashboard without losing session', function () {
    $this->seed(RoleSeeder::class);

    $role = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $role->id,
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.index', [
                'current_team' => $user->currentTeam,
            ], absolute: false));

        $this->assertAuthenticatedAs($user);
    }
});

test('unauthorized role receives controlled forbidden response', function () {
    $this->seed(RoleSeeder::class);

    $role = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $role->id,
    ]);

    $this->actingAs($user)
        ->get(route('admin.index', [
            'current_team' => $user->currentTeam,
        ]))
        ->assertForbidden()
        ->assertSee('Acceso no autorizado');
});

test('invalid login keeps validation errors and old input without redirect loop', function () {
    $user = User::factory()->create();

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrorsIn('email')
        ->assertSessionHasInput('email', $user->email);

    $this->assertGuest();
});

test('team dashboard route uses current team url defaults', function () {
    $this->seed(RoleSeeder::class);

    $role = Role::query()->where('codigo', 'ADMINISTRADOR')->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $role->id,
    ]);

    $this->actingAs($user)
        ->get(route('team.dashboard', [
            'current_team' => $user->currentTeam,
        ]))
        ->assertRedirect(route('admin.index', [
            'current_team' => $user->currentTeam,
        ], absolute: false));
});

test('csrf mismatch shows controlled session expired response without redirect', function () {
    Route::post('/__tests/session-expired', function () {
        throw new TokenMismatchException;
    })->name('tests.session-expired');

    $response = $this->post('/__tests/session-expired');

    $response
        ->assertStatus(419)
        ->assertSee('Sesion vencida');

    expect($response->headers->has('Location'))->toBeFalse();
});


test('waiters authenticate using only their four digit pin', function () {
    $this->seed(RoleSeeder::class);

    $role = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $waiter = User::factory()->create([
        'role_id' => $role->id,
        'password' => '2468',
    ]);

    $this->post(route('login.store'), [
        'auth_mode' => 'mesero',
        'login' => 'mesero-pin',
        'password' => '2468',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($waiter);
});

test('duplicate waiter pins are rejected instead of opening the wrong account', function () {
    $this->seed(RoleSeeder::class);

    $role = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    User::factory()->create([
        'role_id' => $role->id,
        'password' => '1357',
    ]);
    User::factory()->create([
        'role_id' => $role->id,
        'password' => '1357',
    ]);

    $this->post(route('login.store'), [
        'auth_mode' => 'mesero',
        'login' => 'mesero-pin',
        'password' => '1357',
    ])->assertSessionHasErrors();

    $this->assertGuest();
});

test('waiters cannot use passkey login response', function () {
    $this->seed(RoleSeeder::class);

    $role = Role::query()->where('codigo', 'MESERO')->firstOrFail();
    $waiter = User::factory()->create([
        'role_id' => $role->id,
    ]);

    $this->actingAs($waiter);

    $request = Request::create(route('login', absolute: false), 'GET', server: [
        'HTTP_ACCEPT' => 'application/json',
    ]);
    $request->setLaravelSession($this->app['session.store']);
    $request->setUserResolver(fn () => $waiter);

    app(PasskeyLoginResponse::class)->toResponse($request);
})->throws(\Symfony\Component\HttpKernel\Exception\HttpException::class);

test('operational roles keep normal password authentication', function (string $roleCode) {
    $this->seed(RoleSeeder::class);

    $role = Role::query()->where('codigo', $roleCode)->firstOrFail();
    $user = User::factory()->create([
        'role_id' => $role->id,
        'password' => 'password',
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);

    Auth::logout();
})->with(['ADMINISTRADOR', 'SUPERVISOR', 'CAJERO', 'COCINA', 'BARRA']);
