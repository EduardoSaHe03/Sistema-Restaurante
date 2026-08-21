<?php

use App\Models\TeamInvitation;
use App\Models\User;
use App\Support\PrincipalRestaurantTeam;
use Livewire\Livewire;

test('team invitation route is hidden', function () {
    $owner = User::factory()->create();
    $team = PrincipalRestaurantTeam::resolve();

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
    ]);

    $this->actingAs($owner)
        ->get(route('invitations.accept', $invitation))
        ->assertNotFound();
});

test('team invitation components are blocked or inert', function () {
    $owner = User::factory()->create();
    $team = PrincipalRestaurantTeam::resolve();

    $this->actingAs($owner);

    Livewire::test('pages::teams.invite-member-modal', ['team' => $team])
        ->assertNotFound();

    Livewire::test('pages::teams.cancel-invitation-modal', ['team' => $team])
        ->assertNotFound();

    Livewire::test('pages::teams.pending-invitations-modal')
        ->assertDontSeeHtml('data-test="pending-invitations-modal"');
});

test('login and register pages ignore invitation query strings', function () {
    $user = User::factory()->create();
    $team = PrincipalRestaurantTeam::resolve();

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'usuario19@example.com',
        'invited_by' => $user->id,
    ]);

    $this->get(route('login', ['invitation' => $invitation->code]))
        ->assertOk()
        ->assertDontSee('data-test="team-invitation-alert"', false);

    if (\Illuminate\Support\Facades\Route::has('register')) {
        $this->get(route('register', ['invitation' => $invitation->code]))
            ->assertOk()
            ->assertDontSee('data-test="team-invitation-alert"', false);
    }
});
