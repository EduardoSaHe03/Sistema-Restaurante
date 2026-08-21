<?php

namespace App\Services;

use App\Models\Respaldo;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ProductionReadinessService
{
    public const MARKER_KEY = 'production_prepared_at';

    public function __construct(private readonly InventoryReadinessService $inventoryReadiness)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function audit(): array
    {
        $counts = $this->counts();
        $findings = $this->findings($counts);

        return [
            'generated_at' => now(),
            'environment' => [
                'app_env' => App::environment(),
                'app_debug' => (bool) config('app.debug'),
                'db_connection' => config('database.default'),
            ],
            'restaurant' => $this->restaurantConfiguration(),
            'counts' => $counts,
            'cleanup_plan' => $this->cleanupPlan($counts),
            'findings' => $findings,
            'production_ready' => $findings === [],
            'prepared_at' => $this->preparedAt(),
            'recent_backup' => $this->recentVerifiedBackup(),
            'subsystems' => [
                'pos_caja' => $findings === [] ? 'OK' : 'INCOMPLETO',
                'inventario_automatico' => $this->inventoryReadiness->verify()['operation_ready'] ? 'OK' : 'INCOMPLETO',
            ],
        ];
    }

    /**
     * @return array{ok: bool, errors: array<int, string>, audit: array<string, mixed>}
     */
    public function verify(): array
    {
        $audit = $this->audit();
        $errors = $audit['findings'];

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'audit' => $audit,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dryRun(): array
    {
        $counts = $this->counts();

        return [
            'execute' => false,
            'already_prepared' => $this->preparedAt() !== null,
            'cleanup_plan' => $this->cleanupPlan($counts),
            'counts' => $counts,
            'recent_backup' => $this->recentVerifiedBackup(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function prepare(int|string|null $backupId = null, bool $force = false): array
    {
        $this->ensureMetaTableExists();

        if (! $force && $this->preparedAt() !== null) {
            throw new \RuntimeException('La base ya fue preparada para produccion. Usa --force solo con respaldo y autorizacion explicita.');
        }

        $backup = $this->recentVerifiedBackup($backupId);

        if (! $backup) {
            throw new \RuntimeException('No existe un respaldo COMPLETADO reciente y verificado. Ejecuta restaurante:backup antes de preparar produccion.');
        }

        $before = $this->counts();
        $deleted = [];

        DB::transaction(function () use (&$deleted, $backup): void {
            Schema::disableForeignKeyConstraints();

            foreach ($this->resetTables() as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $deleted[$table] = DB::table($table)->count();
                DB::table($table)->delete();
            }

            $this->resetOperationalColumns();
            $this->putMeta(self::MARKER_KEY, now()->toISOString());
            $this->putMeta('production_prepared_summary', [
                'backup_id' => $backup->id,
                'prepared_at' => now()->toISOString(),
                'deleted' => $deleted,
            ]);

            Schema::enableForeignKeyConstraints();
        });

        return [
            'execute' => true,
            'backup_id' => $backup->id,
            'before' => $before,
            'after' => $this->counts(),
            'deleted' => $deleted,
            'prepared_at' => $this->preparedAt(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function counts(): array
    {
        $tables = [
            'usuarios' => 'users',
            'roles' => 'roles',
            'permisos' => 'permisos',
            'teams' => 'teams',
            'terminales' => 'terminales_caja',
            'categorias' => 'categorias',
            'productos' => 'productos',
            'modificadores' => 'modificadores',
            'insumos' => 'inventario_items',
            'proveedores' => 'proveedores_restaurante',
            'mesas' => 'mesas',
            'ordenes' => 'ordenes',
            'orden_detalles' => 'orden_detalles',
            'pagos' => 'pagos',
            'pago_detalles' => 'pago_detalles',
            'cajas' => 'cajas',
            'movimientos_caja' => 'movimientos_caja',
            'tickets' => 'tickets',
            'notificaciones' => 'notificaciones',
            'inventario_compras' => 'inventario_compras',
            'inventario_conteos' => 'inventario_conteos',
            'inventario_mermas' => 'inventario_mermas',
            'inventario_movimientos' => 'inventario_movimientos',
            'dispositivos' => 'dispositivos',
            'sesiones' => 'sessions',
            'tokens_password' => 'password_reset_tokens',
            'jobs' => 'jobs',
            'failed_jobs' => 'failed_jobs',
            'respaldos' => 'respaldos',
        ];

        $counts = [];

        foreach ($tables as $label => $table) {
            $counts[$label] = Schema::hasTable($table) ? DB::table($table)->count() : 0;
        }

        $counts['cajas_abiertas'] = Schema::hasTable('cajas')
            ? DB::table('cajas')->where('estado', 'ABIERTA')->count()
            : 0;
        $counts['terminales_con_caja_abierta'] = Schema::hasTable('terminales_caja') && Schema::hasColumn('terminales_caja', 'caja_abierta_id')
            ? DB::table('terminales_caja')->whereNotNull('caja_abierta_id')->count()
            : 0;

        return $counts;
    }

    /**
     * @return array<int, string>
     */
    public function resetTables(): array
    {
        return [
            'notificaciones',
            'tickets',
            'pago_detalles',
            'movimientos_caja',
            'pagos',
            'orden_entregas',
            'order_item_station_statuses',
            'orden_detalle_modificadores',
            'historial_estados_productos',
            'historial_estados_ordenes',
            'inventario_documento_lineas',
            'inventario_documentos',
            'inventario_movimientos',
            'inventario_conteo_detalles',
            'inventario_conteos',
            'inventario_compra_detalles',
            'inventario_compras',
            'inventario_mermas',
            'orden_detalles',
            'ordenes',
            'cajas',
            'team_invitations',
            'sessions',
            'password_reset_tokens',
            'jobs',
            'job_batches',
            'failed_jobs',
            'cache',
            'cache_locks',
        ];
    }

    public function preparedAt(): ?string
    {
        if (! Schema::hasTable('restaurant_system_meta')) {
            return null;
        }

        $value = DB::table('restaurant_system_meta')->where('key', self::MARKER_KEY)->value('value');

        return $value ? trim((string) $value, '"') : null;
    }

    public function ensureMetaTableExists(): void
    {
        if (! Schema::hasTable('restaurant_system_meta')) {
            throw new \RuntimeException('Falta ejecutar la migracion de restaurant_system_meta.');
        }
    }

    private function resetOperationalColumns(): void
    {
        if (Schema::hasTable('terminales_caja') && Schema::hasColumn('terminales_caja', 'caja_abierta_id')) {
            DB::table('terminales_caja')->update([
                'caja_abierta_id' => null,
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('mesas')) {
            DB::table('mesas')->update([
                'estado' => 'DISPONIBLE',
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('dispositivos')) {
            DB::table('dispositivos')->update([
                'estado' => 'SIN_CONEXION',
                'ultimo_ping_at' => null,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function restaurantConfiguration(): ?array
    {
        if (! Schema::hasTable('configuracion_restaurante')) {
            return null;
        }

        $config = DB::table('configuracion_restaurante')->first();

        return $config ? [
            'nombre' => $config->nombre ?? null,
            'direccion' => $config->direccion ?? null,
            'telefono' => $config->telefono ?? null,
            'moneda' => $config->moneda ?? null,
            'folio_ticket_siguiente' => $config->folio_ticket_siguiente ?? null,
        ] : null;
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<int, string>
     */
    private function findings(array $counts): array
    {
        $findings = [];

        if ((bool) config('app.debug')) {
            $findings[] = 'APP_DEBUG esta activo.';
        }

        $config = $this->restaurantConfiguration();
        if (! $config) {
            $findings[] = 'No existe configuracion_restaurante.';
        } else {
            foreach (['Direccion pendiente', '000-000-0000'] as $demoValue) {
                if (in_array($demoValue, $config, true)) {
                    $findings[] = "Configuracion demo pendiente: {$demoValue}.";
                }
            }
        }

        foreach ($this->operationalCountLabels() as $label) {
            if (($counts[$label] ?? 0) > 0) {
                $findings[] = "Hay datos operativos en {$label}: {$counts[$label]}.";
            }
        }

        if (($counts['cajas_abiertas'] ?? 0) > 0) {
            $findings[] = "Hay cajas abiertas: {$counts['cajas_abiertas']}.";
        }

        if (($counts['terminales_con_caja_abierta'] ?? 0) > 0) {
            $findings[] = "Hay terminales asociadas a caja abierta: {$counts['terminales_con_caja_abierta']}.";
        }

        foreach ($this->demoUsers() as $email) {
            if (Schema::hasTable('users') && DB::table('users')->where('email', $email)->exists()) {
                $findings[] = "Usuario demo presente: {$email}.";
            }
        }

        foreach ($this->usersWithPasswordProblems() as $problem) {
            $findings[] = $problem;
        }

        if ($this->preparedAt() === null) {
            $findings[] = 'No existe marcador production_prepared_at.';
        }

        return array_values(array_unique($findings));
    }

    /**
     * @return array<int, string>
     */
    private function operationalCountLabels(): array
    {
        return [
            'ordenes',
            'orden_detalles',
            'pagos',
            'pago_detalles',
            'cajas',
            'movimientos_caja',
            'tickets',
            'notificaciones',
            'inventario_compras',
            'inventario_conteos',
            'inventario_mermas',
            'inventario_movimientos',
            'sesiones',
            'tokens_password',
            'jobs',
            'failed_jobs',
        ];
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<string, array<int, string>>
     */
    private function cleanupPlan(array $counts): array
    {
        $reset = [];

        foreach ($this->operationalCountLabels() as $label) {
            if (($counts[$label] ?? 0) > 0) {
                $reset[] = "{$label}: {$counts[$label]}";
            }
        }

        return [
            'conservar' => [
                'usuarios, roles, permisos y membresias del restaurante principal',
                'categorias, productos, modificadores, mesas y estaciones',
                'insumos, recetas, proveedores y configuracion base',
                'historial de respaldos y movimientos_sistema',
            ],
            'limpiar' => $reset,
            'reconfigurar_manualmente' => [
                'configuracion_restaurante real',
                'impresoras y rutas de ticket/cocina/barra',
                'terminales/dispositivos fisicos definitivos',
                'credenciales reales de usuarios',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function demoUsers(): array
    {
        return [
            'usuario2@example.com',
            'usuario3@example.com',
            'usuario4@example.com',
            'usuario5@example.com',
            'usuario6@example.com',
            'usuario7@example.com',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function usersWithPasswordProblems(): array
    {
        if (! Schema::hasTable('users')) {
            return [];
        }

        return User::query()
            ->select(['email', 'password'])
            ->get()
            ->flatMap(function (User $user): array {
                try {
                    if (Hash::check('password', $user->password) || Hash::check('1234', $user->password)) {
                        return ["Usuario con password semilla conocido: {$user->email}."];
                    }
                } catch (\RuntimeException) {
                    return ["Usuario con hash de password no bcrypt: {$user->email}."];
                }

                return [];
            })
            ->values()
            ->all();
    }

    private function recentVerifiedBackup(int|string|null $backupId = null): ?Respaldo
    {
        if (! Schema::hasTable('respaldos')) {
            return null;
        }

        $query = Respaldo::query()
            ->where('estado', 'COMPLETADO')
            ->where('incluye_base_datos', true)
            ->whereNotNull('terminado_at')
            ->where('terminado_at', '>=', Carbon::now()->subHours((int) config('restaurant_backup.max_age_hours', 36)));

        if ($backupId) {
            $query->whereKey($backupId);
        }

        return $query
            ->orderByDesc('terminado_at')
            ->get()
            ->first(function (Respaldo $backup): bool {
                $status = data_get($backup->metadata, 'verification.status');

                return $status === 'PASSED' || $status === null;
            });
    }

    /**
     * @param  mixed  $value
     */
    private function putMeta(string $key, $value): void
    {
        DB::table('restaurant_system_meta')->updateOrInsert(
            ['key' => $key],
            [
                'value' => json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}
