<?php

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Support\PrincipalRestaurantTeam;
use Illuminate\Auth\Access\AuthorizationException;

class CreateTeam
{
    /**
     * Create a new team and add the user as owner.
     */
    public function handle(User $user, string $name, bool $isPersonal = false): Team
    {
        if (! $isPersonal) {
            throw new AuthorizationException('El sistema opera con un solo restaurante. No se pueden crear equipos adicionales.');
        }

        return PrincipalRestaurantTeam::ensureMembership($user, TeamRole::Member);
    }
}
