<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RestaurantTeamAuditService
{
    /**
     * @return array<string, mixed>
     */
    public function audit(): array
    {
        $principal = $this->principalTeamCandidate();
        $principalId = $principal?->id ? (int) $principal->id : null;
        $teamIdTables = $this->tablesWithColumn('team_id');

        return [
            'principal_team' => $principal ? [
                'id' => (int) $principal->id,
                'name' => (string) $principal->name,
                'slug' => (string) $principal->slug,
                'is_personal' => (bool) $principal->is_personal,
            ] : null,
            'teams_total' => $this->tableCount('teams'),
            'teams_operativos' => Schema::hasTable('teams')
                ? DB::table('teams')->whereNull('deleted_at')->count()
                : 0,
            'usuarios_total' => $this->tableCount('users'),
            'usuarios_fuera_team_principal' => $principalId ? $this->usersOutsidePrincipalTeam($principalId) : 0,
            'usuarios_current_team_diferente' => $principalId && Schema::hasColumn('users', 'current_team_id')
                ? DB::table('users')->where(function ($query) use ($principalId) {
                    $query->whereNull('current_team_id')->orWhere('current_team_id', '<>', $principalId);
                })->count()
                : 0,
            'membresias_total' => $this->tableCount('team_members'),
            'terminales_total' => $this->tableCount('terminales_caja'),
            'terminales_activas' => Schema::hasTable('terminales_caja')
                ? DB::table('terminales_caja')->where('activa', true)->count()
                : 0,
            'terminales_duplicadas' => $this->duplicatedTerminals(),
            'tablas_team_id' => $teamIdTables->values()->all(),
            'registros_por_reasignar' => $principalId
                ? $this->recordsToReassignByTable($teamIdTables, $principalId)
                : [],
            'invitaciones_pendientes' => Schema::hasTable('team_invitations')
                ? DB::table('team_invitations')->whereNull('accepted_at')->count()
                : 0,
            'anomalias' => $this->anomalies($principalId),
        ];
    }

    /**
     * @return array{ok: bool, errors: array<int, string>, audit: array<string, mixed>}
     */
    public function verify(): array
    {
        $audit = $this->audit();
        $errors = [];
        $principalId = data_get($audit, 'principal_team.id');

        if (! $principalId) {
            $errors[] = 'No existe Team principal operativo.';
        }

        if (($audit['teams_operativos'] ?? 0) !== 1) {
            $errors[] = 'Debe existir exactamente un Team operativo.';
        }

        if (($audit['usuarios_current_team_diferente'] ?? 0) > 0) {
            $errors[] = 'Hay usuarios con current_team_id nulo o distinto al Team principal.';
        }

        if (($audit['usuarios_fuera_team_principal'] ?? 0) > 0) {
            $errors[] = 'Hay usuarios sin membresia en el Team principal.';
        }

        foreach ($audit['registros_por_reasignar'] ?? [] as $table => $count) {
            if ((int) $count > 0) {
                $errors[] = "La tabla {$table} tiene {$count} registros fuera del Team principal.";
            }
        }

        foreach ($audit['terminales_duplicadas'] ?? [] as $duplicate) {
            if ((int) ($duplicate['activas'] ?? 0) > 1) {
                $errors[] = "Hay terminales activas duplicadas para codigo {$duplicate['codigo']}.";
            }
        }

        if (($audit['invitaciones_pendientes'] ?? 0) > 0) {
            $errors[] = 'Existen invitaciones de Team pendientes.';
        }

        foreach ($audit['anomalias'] ?? [] as $anomaly) {
            $errors[] = $anomaly;
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'audit' => $audit,
        ];
    }

    public function principalTeamCandidate(): ?object
    {
        if (! Schema::hasTable('teams')) {
            return null;
        }

        return DB::table('teams')
            ->whereNull('deleted_at')
            ->where('is_personal', false)
            ->orderBy('id')
            ->first()
            ?? DB::table('teams')
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->first();
    }

    /**
     * @return Collection<int, string>
     */
    public function tablesWithColumn(string $column): Collection
    {
        return collect($this->tableNames())
            ->filter(fn (string $table) => Schema::hasColumn($table, $column))
            ->values();
    }

    /**
     * @return array<int, string>
     */
    private function tableNames(): array
    {
        try {
            return collect(Schema::getTables())
                ->map(fn (array $table) => (string) ($table['name'] ?? $table['table'] ?? reset($table)))
                ->filter()
                ->values()
                ->all();
        } catch (\Throwable) {
            return collect([
                'team_members',
                'team_invitations',
                'terminales_caja',
                'inventario_compras',
                'inventario_conteos',
            ])->filter(fn (string $table) => Schema::hasTable($table))->values()->all();
        }
    }

    private function tableCount(string $table): int
    {
        return Schema::hasTable($table) ? DB::table($table)->count() : 0;
    }

    private function usersOutsidePrincipalTeam(int $principalTeamId): int
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('team_members')) {
            return 0;
        }

        return DB::table('users')
            ->leftJoin('team_members', function ($join) use ($principalTeamId) {
                $join->on('team_members.user_id', '=', 'users.id')
                    ->where('team_members.team_id', '=', $principalTeamId);
            })
            ->whereNull('team_members.id')
            ->count();
    }

    /**
     * @return array<int, array{codigo: string, total: int, activas: int, ids: array<int, int>}>
     */
    private function duplicatedTerminals(): array
    {
        if (! Schema::hasTable('terminales_caja')) {
            return [];
        }

        return DB::table('terminales_caja')
            ->selectRaw('UPPER(TRIM(codigo)) as codigo_normalizado, COUNT(*) as total, SUM(CASE WHEN activa = 1 THEN 1 ELSE 0 END) as activas')
            ->groupBy('codigo_normalizado')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->map(function ($row): array {
                $ids = DB::table('terminales_caja')
                    ->whereRaw('UPPER(TRIM(codigo)) = ?', [$row->codigo_normalizado])
                    ->orderBy('id')
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                return [
                    'codigo' => (string) $row->codigo_normalizado,
                    'total' => (int) $row->total,
                    'activas' => (int) $row->activas,
                    'ids' => $ids,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, string>  $tables
     * @return array<string, int>
     */
    private function recordsToReassignByTable(Collection $tables, int $principalTeamId): array
    {
        return $tables
            ->mapWithKeys(function (string $table) use ($principalTeamId): array {
                $count = DB::table($table)
                    ->where(function ($query) use ($principalTeamId) {
                        $query->whereNull('team_id')->orWhere('team_id', '<>', $principalTeamId);
                    })
                    ->count();

                return [$table => (int) $count];
            })
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function anomalies(?int $principalTeamId): array
    {
        $anomalies = [];

        if ($principalTeamId && Schema::hasTable('users') && Schema::hasColumn('users', 'current_team_id')) {
            $deletedTeamUserCount = DB::table('users')
                ->join('teams', 'teams.id', '=', 'users.current_team_id')
                ->whereNotNull('teams.deleted_at')
                ->count();

            if ($deletedTeamUserCount > 0) {
                $anomalies[] = "Hay {$deletedTeamUserCount} usuarios apuntando a Teams eliminados.";
            }
        }

        if (Schema::hasTable('terminales_caja') && Schema::hasColumn('terminales_caja', 'caja_abierta_id')) {
            $inactiveOpenTerminals = DB::table('terminales_caja')
                ->where('activa', false)
                ->whereNotNull('caja_abierta_id')
                ->count();

            if ($inactiveOpenTerminals > 0) {
                $anomalies[] = "Hay {$inactiveOpenTerminals} terminales inactivas con caja_abierta_id.";
            }
        }

        return $anomalies;
    }
}
