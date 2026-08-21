<?php

use App\Actions\Teams\CreateTeam;
use App\Models\Team;
use App\Models\User;
use App\Support\PrincipalRestaurantTeam;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

test('settings team routes are hidden in production mode', function () {
    $user = User::factory()->create();
    $team = PrincipalRestaurantTeam::ensureMembership($user);

    $this->actingAs($user)
        ->get(route('teams.index'))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('teams.edit', $team))
        ->assertNotFound();
});

test('team creation is blocked outside the principal restaurant initializer', function () {
    $user = User::factory()->create();

    app(CreateTeam::class)->handle($user, 'Restaurante temporal', isPersonal: true);

    expect(Team::query()->whereNull('deleted_at')->count())->toBe(1);

    expect(fn () => app(CreateTeam::class)->handle($user, 'Otro restaurante'))
        ->toThrow(AuthorizationException::class);
});

test('team switcher only renders the current restaurant and no creation control', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('team-switcher')
        ->assertSeeHtml('data-test="team-switcher-current"')
        ->assertDontSeeHtml('data-test="team-switcher-new-team"')
        ->assertDontSeeHtml('data-test="team-switcher-item"');
});

test('new users are assigned to the single principal restaurant', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    $principal = PrincipalRestaurantTeam::resolve();

    expect($first->fresh()->current_team_id)->toBe($principal->id)
        ->and($second->fresh()->current_team_id)->toBe($principal->id)
        ->and(Team::query()->whereNull('deleted_at')->count())->toBe(1)
        ->and($first->fresh()->belongsToTeam($principal))->toBeTrue()
        ->and($second->fresh()->belongsToTeam($principal))->toBeTrue();
});

test('direct team management components are not renderable', function () {
    $user = User::factory()->create();
    $team = PrincipalRestaurantTeam::resolve();

    $this->actingAs($user);

    Livewire::test('pages::teams.index')->assertNotFound();
    Livewire::test('pages::teams.edit', ['team' => $team])->assertNotFound();
    Livewire::test('pages::teams.delete-team-modal', ['team' => $team])->assertNotFound();
});

test('guests are still redirected to login before team route hiding is evaluated', function () {
    $this->get(route('teams.index'))
        ->assertRedirect(route('login'));
});
