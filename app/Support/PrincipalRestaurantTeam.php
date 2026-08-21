<?php

namespace App\Support;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PrincipalRestaurantTeam
{
    public const DEFAULT_NAME = 'Restaurante Restaurante Demo';

    public static function resolve(): Team
    {
        return DB::transaction(function (): Team {
            $team = Team::query()
                ->where('is_personal', false)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($team) {
                return $team;
            }

            $team = Team::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($team) {
                if ($team->is_personal) {
                    $team->forceFill([
                        'name' => self::DEFAULT_NAME,
                        'is_personal' => false,
                    ])->save();
                }

                return $team;
            }

            return Team::query()->create([
                'name' => self::DEFAULT_NAME,
                'is_personal' => false,
            ]);
        });
    }

    public static function ensureMembership(User $user, ?TeamRole $role = null): Team
    {
        return DB::transaction(function () use ($user, $role): Team {
            $team = self::resolve();
            $role ??= $user->tieneRol('ADMINISTRADOR') ? TeamRole::Owner : TeamRole::Member;

            $team->members()->syncWithoutDetaching([
                $user->id => ['role' => $role->value],
            ]);

            if ((int) $user->current_team_id !== (int) $team->id) {
                $user->forceFill(['current_team_id' => $team->id])->save();
            }

            $user->setRelation('currentTeam', $team);

            return $team;
        });
    }
}
