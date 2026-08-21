<?php

use App\Models\User;
use App\Support\PrincipalRestaurantTeam;
use Livewire\Livewire;

test('team member editing components are blocked', function () {
    $user = User::factory()->create();
    $team = PrincipalRestaurantTeam::resolve();

    $this->actingAs($user);

    Livewire::test('pages::teams.remove-member-modal', ['team' => $team])
        ->assertNotFound();
});

test('users cannot switch away from the principal restaurant', function () {
    $user = User::factory()->create();
    $principal = PrincipalRestaurantTeam::resolve();
    $other = \App\Models\Team::factory()->create(['name' => 'Restaurante duplicado']);

    $other->members()->attach($user, ['role' => 'member']);

    expect($user->switchTeam($other))->toBeFalse()
        ->and($user->fresh()->current_team_id)->toBe($principal->id);
});
