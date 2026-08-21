<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Categoria;
use App\Models\ConfiguracionRestaurante;
use App\Models\Caja;
use App\Models\Dispositivo;
use App\Models\Empleado;
use App\Models\EstacionPreparacion;
use App\Models\InventarioItem;
use App\Models\InventarioMovimiento;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\MovimientoSistema;
use App\Models\Modificador;
use App\Models\ModificadorOpcion;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\OrderItemStationStatus;
use App\Models\Pago;
use App\Models\Permiso;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use App\Services\RestaurantBackupService;
use App\Services\SystemHealthService;
use App\Support\CashTerminalResolver;
use App\Support\PrincipalRestaurantTeam;
use App\Support\SafeRealtime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminCrudController extends Controller
{
    public function dashboard(Request $request, CashTerminalResolver $terminalResolver): View
    {
        $inicioDia = now()->startOfDay();
        $finDia = now()->endOfDay();
        $limiteComanda = now()->subMinutes(15);
        $puedeVerReportes = $request->user()?->tienePermiso('REPORTES.VER') ?? false;

        $ventasNetas = $puedeVerReportes ? (float) Pago::query()
            ->where('estado', 'REGISTRADO')
            ->whereBetween('pagado_at', [$inicioDia, $finDia])
            ->sum('total_pagado') : 0.0;
        $costoEstimadoDia = $puedeVerReportes ? (float) InventarioMovimiento::query()
            ->where('tipo', 'SALIDA_VENTA')
            ->whereBetween('movido_at', [$inicioDia, $finDia])
            ->sum('importe') : 0.0;
        $diferenciasCaja = Caja::query()
            ->where('estado', 'CERRADA')
            ->whereBetween('cerrada_at', [$inicioDia, $finDia])
            ->whereNotNull('diferencia')
            ->whereRaw('ABS(diferencia) >= 0.01');
        $terminalCaja = $terminalResolver->terminalCaja($request);
        $cajaAbierta = $terminalCaja ? $terminalResolver->cajaAbiertaPorTerminal($terminalCaja) : null;
        $stationPanels = EstacionPreparacion::query()
            ->where('activa', true)
            ->whereIn('codigo', ['ESTACION_1', 'ESTACION_2'])
            ->withCount('productosPreparacion')
            ->with(['productosPreparacion' => fn ($query) => $query->orderBy('nombre')])
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get()
            ->map(function (EstacionPreparacion $station) {
                $visibleStationIds = $this->visibleStationIdsForDashboard($station);
                $pending = OrderItemStationStatus::query()
                    ->whereIn('preparation_station_id', $visibleStationIds)
                    ->whereIn('status', ['NUEVO', 'EN_PREPARACION'])
                    ->whereHas('ordenDetalle', fn ($query) => $query->where('estado', '!=', 'CANCELADO'))
                    ->count();

                return [
                    'id' => $station->id,
                    'codigo' => $station->codigo,
                    'nombre' => $station->nombre,
                    'descripcion' => $station->descripcion,
                    'color' => $station->color ?: '#2563A6',
                    'productos' => (int) $station->productos_preparacion_count,
                    'pendientes' => $pending,
                    'route' => 'cocina.estacion',
                    'route_params' => ['station' => $station->id],
                    'rol' => strtoupper((string) $station->codigo) === 'ESTACION_2' ? 'COCINA o ADMINISTRADOR (solo visual)' : 'COCINA o ADMINISTRADOR',
                    'tipo' => strtoupper((string) $station->codigo) === 'ESTACION_2' ? 'Pantalla secundaria solo visual' : 'Pantalla principal de control',
                    'productos_lista' => $station->productosPreparacion->pluck('nombre')->take(8)->implode(', '),
                ];
            })
            ->values();

        return view('admin.dashboard', [
            'cards' => [
                ['label' => 'Usuarios', 'value' => User::query()->count(), 'resource' => 'usuarios'],
                ['label' => 'Roles', 'value' => Role::query()->count(), 'resource' => 'roles'],
                ['label' => 'Mesas', 'value' => Mesa::query()->count(), 'resource' => 'mesas'],
                ['label' => 'Productos', 'value' => Producto::query()->count(), 'resource' => 'productos'],
                ['label' => 'Estaciones fijas', 'value' => EstacionPreparacion::query()->whereIn('codigo', ['ESTACION_1', 'ESTACION_2'])->count(), 'resource' => 'estaciones'],
                ['label' => 'Metodos de pago', 'value' => MetodoPago::query()->count(), 'resource' => 'metodos-pago'],
            ],
            'actionMetrics' => [
                [
                    'label' => 'Comandas retrasadas',
                    'value' => OrdenDetalle::query()
                        ->whereIn('estado', ['ENVIADO', 'ACEPTADO', 'PREPARANDO'])
                        ->where('enviado_at', '<=', $limiteComanda)
                        ->count(),
                    'detail' => 'Mas de 15 min en cocina/barra',
                    'tone' => 'red',
                    'route' => 'cocina.index',
                ],
                [
                    'label' => 'Mesas esperando cuenta',
                    'value' => Orden::query()->where('estado', 'CUENTA_SOLICITADA')->count(),
                    'detail' => 'Listas para cobrar',
                    'tone' => 'amber',
                    'route' => 'admin.mesas-control.index',
                ],
                [
                    'label' => 'Productos agotados',
                    'value' => Producto::query()->where('activo', true)->where('disponible', false)->count(),
                    'detail' => 'No disponibles en menu',
                    'tone' => 'rose',
                    'resource' => 'productos',
                ],
                [
                    'label' => 'Stock critico',
                    'value' => InventarioItem::query()
                        ->where('activo', true)
                        ->whereColumn('stock_actual', '<=', 'stock_minimo')
                        ->count(),
                    'detail' => 'Comprar o ajustar inventario',
                    'tone' => 'orange',
                    'route' => 'admin.inventario.sugerencias',
                ],
                [
                    'label' => 'Diferencias de caja',
                    'value' => (clone $diferenciasCaja)->count(),
                    'detail' => '$'.number_format((float) (clone $diferenciasCaja)->selectRaw('COALESCE(SUM(ABS(diferencia)), 0) AS total')->value('total'), 2).' en diferencias hoy',
                    'tone' => 'violet',
                    'route' => 'caja.index',
                ],
                [
                    'label' => 'Dispositivos desconectados',
                    'value' => Dispositivo::query()
                        ->where(function ($query) {
                            $query->where('estado', '!=', 'EN_LINEA')
                                ->orWhereNull('ultimo_ping_at')
                                ->orWhere('ultimo_ping_at', '<=', now()->subMinutes(10));
                        })
                        ->count(),
                    'detail' => 'Revisar red o equipo',
                    'tone' => 'slate',
                    'resource' => 'dispositivos',
                ],
            ],
            'moneyMetrics' => $puedeVerReportes ? [
                [
                    'label' => 'Ventas netas del dia',
                    'value' => $ventasNetas,
                    'detail' => 'Pagos registrados hoy',
                    'tone' => 'emerald',
                    'route' => 'admin.reportes.ventas',
                ],
                [
                    'label' => 'Costo estimado del dia',
                    'value' => $costoEstimadoDia,
                    'detail' => 'Salida de inventario por venta',
                    'tone' => 'blue',
                    'route' => 'admin.inventario.index',
                ],
                [
                    'label' => 'Margen estimado',
                    'value' => max(0, $ventasNetas - $costoEstimadoDia),
                    'detail' => 'Venta neta menos costo estimado',
                    'tone' => 'amber',
                    'route' => 'admin.reportes.ventas',
                ],
            ] : [],
            'stationPanels' => $stationPanels,
            'terminalCaja' => $terminalCaja,
            'cajaAbierta' => $cajaAbierta,
            'resources' => $this->resourcesForMenu(),
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function visibleStationIdsForDashboard(EstacionPreparacion $station): array
    {
        if (strtoupper((string) $station->codigo) !== 'ESTACION_1') {
            return [$station->id];
        }

        return EstacionPreparacion::query()
            ->where('activa', true)
            ->where('codigo', '!=', 'BARRA')
            ->pluck('id')
            ->all();
    }

    public function index(string $currentTeam, string $resource): View
    {
        if ($resource === 'respaldos') {
            abort_unless(request()->user()?->tienePermiso('RESPALDOS.GESTIONAR'), 403, 'No tienes permiso para consultar respaldos.');
            return (new BackupController())->index(app(SystemHealthService::class));
        }

        if ($resource === 'sistema-estado') {
            abort_unless(request()->user()?->tienePermiso('CONFIGURACION.GESTIONAR'), 403, 'No tienes permiso para consultar el estado sensible del sistema.');
            return (new SystemHealthController())->index(app(SystemHealthService::class));
        }

        $config = $this->config($resource);
        $this->authorizeResourcePermission($config);
        $query = $config['model']::query();

        if (! empty($config['fixed_codes'])) {
            $query->whereIn('codigo', $config['fixed_codes']);
        }

        foreach ($config['with'] ?? [] as $relation) {
            $query->with($relation);
        }

        foreach ($config['with_count'] ?? [] as $relation) {
            $query->withCount($relation);
        }

        if ($resource === 'productos' && request()->filled('station')) {
            $stationId = (int) request('station');
            $query->whereHas('preparationStations', fn ($stationQuery) => $stationQuery->whereKey($stationId));
        }

        return view('admin.crud.index', [
            'resource' => $resource,
            'config' => $config,
            'items' => $query->latest('id')->paginate(12)->withQueryString(),
            'resources' => $this->resourcesForMenu(),
        ]);
    }

    public function create(string $currentTeam, string $resource): View|RedirectResponse
    {
        $config = $this->config($resource);
        $this->authorizeResourcePermission($config);

        if (($config['allow_create'] ?? true) === false) {
            $item = $config['model']::query()->first();

            if ($item) {
                return redirect()->route('admin.crud.edit', [
                    'current_team' => $currentTeam,
                    'resource' => $resource,
                    'id' => $item->getKey(),
                ]);
            }

            return $this->redirectToIndex($resource)->with('error', 'Este modulo se edita desde un registro existente.');
        }

        return view('admin.crud.form', [
            'resource' => $resource,
            'config' => $config,
            'item' => null,
            'options' => $this->optionsFor($config),
            'resources' => $this->resourcesForMenu(),
        ]);
    }

    public function store(Request $request, string $currentTeam, string $resource): RedirectResponse
    {
        if ($resource === 'respaldos') {
            return (new BackupController())->store($request, app(RestaurantBackupService::class));
        }

        $config = $this->config($resource);
        $this->authorizeResourcePermission($config);

        if (($config['allow_create'] ?? true) === false) {
            return $this->redirectToIndex($resource)->with('error', 'Este modulo no permite crear registros nuevos.');
        }

        if ($resource === 'usuarios') {
            return $this->storeUser($request, $resource, $config);
        }

        $syncData = $this->validatedSyncData($request, $config);
        $data = $this->validatedData($request, $config);
        $this->applyDerivedFields($data, $syncData, $config);
        $this->applyCheckboxDefaults($data, $config);
        $this->applyMesaSafetyDefaults($data, $resource);
        $this->handleUploads($request, $data, $config);

        $item = $config['model']::query()->create($data);
        $this->syncRelations($item, $syncData, $config);
        $this->applyPostSaveRules($item, $resource);
        $this->notifyCatalogChanged($resource, 'catalogo_creado');

        return $this->redirectToIndex($resource)->with('status', "{$config['singular']} creado correctamente.");
    }

    public function edit(string $currentTeam, string $resource, int $id): View
    {
        $config = $this->config($resource);
        $this->authorizeResourcePermission($config);
        $item = $config['model']::query()->findOrFail($id);

        if ($resource === 'usuarios') {
            $item->load('empleado');
        }

        return view('admin.crud.form', [
            'resource' => $resource,
            'config' => $config,
            'item' => $item,
            'options' => $this->optionsFor($config),
            'resources' => $this->resourcesForMenu(),
        ]);
    }

    public function update(Request $request, string $currentTeam, string $resource, int $id): RedirectResponse
    {
        $config = $this->config($resource);
        $this->authorizeResourcePermission($config);
        $item = $config['model']::query()->findOrFail($id);

        if ($resource === 'usuarios' && $item instanceof User) {
            return $this->updateUser($request, $resource, $config, $item);
        }

        $syncData = $this->validatedSyncData($request, $config);
        $data = $this->validatedData($request, $config, $item);
        $this->applyDerivedFields($data, $syncData, $config);
        $this->applyCheckboxDefaults($data, $config);
        $this->applyMesaSafetyDefaults($data, $resource, $item);
        $this->handleUploads($request, $data, $config, $item);
        $item->update($data);
        $this->syncRelations($item, $syncData, $config);
        $this->applyPostSaveRules($item, $resource);
        $this->notifyCatalogChanged($resource, 'catalogo_actualizado');

        return $this->redirectToIndex($resource)->with('status', "{$config['singular']} actualizado correctamente.");
    }

    public function destroy(string $currentTeam, string $resource, int $id): RedirectResponse
    {
        $config = $this->config($resource);
        $this->authorizeResourcePermission($config);
        $item = $config['model']::query()->findOrFail($id);

        if (($config['allow_delete'] ?? true) === false) {
            return $this->redirectToIndex($resource)->with('error', 'Este registro es parte de la configuracion del sistema y no se puede eliminar.');
        }

        if (($config['deactivate_mode'] ?? false) === true) {
            return $this->deactivateHistoricalRecord($resource, $item, $config);
        }

        try {
            $item->delete();
        } catch (QueryException) {
            return $this->redirectToIndex($resource)->with('error', 'No se puede eliminar porque ya tiene movimientos relacionados.');
        }

        return $this->redirectToIndex($resource)->with('status', "{$config['singular']} eliminado correctamente.");
    }

    /** @param array<string, mixed> $config */
    private function authorizeResourcePermission(array $config): void
    {
        $permission = (string) ($config['permission'] ?? '');
        if ($permission === '') {
            return;
        }

        abort_unless(
            request()->user()?->tienePermiso($permission),
            403,
            'No tienes permiso para gestionar este catalogo.'
        );
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function deactivateHistoricalRecord(string $resource, Model $item, array $config): RedirectResponse
    {
        if ($resource === 'usuarios' && $item instanceof User) {
            if (Auth::id() === $item->id) {
                return $this->redirectToIndex($resource)->with('error', 'No puedes desactivar tu propio usuario.');
            }

            DB::transaction(function () use ($item, $resource): void {
                $item->loadMissing('empleado');

                Empleado::query()->updateOrCreate(
                    ['user_id' => $item->id],
                    [
                        'activo' => false,
                        'fecha_contratacion' => data_get($item, 'empleado.fecha_contratacion') ?? now()->toDateString(),
                        'actualizado_por_id' => Auth::id(),
                    ]
                );

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $item->id)->delete();
                }

                $this->auditCatalogDeactivation($resource, $item, ['empleado.activo' => true], ['empleado.activo' => false]);
            });

            return $this->redirectToIndex($resource)->with('status', 'Usuario desactivado. Su historial se conserva y sus sesiones activas fueron cerradas.');
        }

        if ($resource === 'mesas' && $item instanceof Mesa) {
            $tieneCuentaAbierta = Orden::query()
                ->where('mesa_id', $item->id)
                ->whereNotIn('estado', ['PAGADA', 'CANCELADA'])
                ->exists();

            if ($tieneCuentaAbierta) {
                return $this->redirectToIndex($resource)->with('error', 'No puedes desactivar una mesa con una cuenta abierta. Cierra o mueve la cuenta primero.');
            }
        }

        if ($resource === 'areas' && $item instanceof Area && $item->mesas()->where('activa', true)->exists()) {
            return $this->redirectToIndex($resource)->with('error', 'Desactiva primero las mesas activas de esta area para no ocultar mesas operativas por accidente.');
        }

        $field = (string) ($config['deactivate_field'] ?? '');
        if ($field === '' || str_contains($field, '.')) {
            return $this->redirectToIndex($resource)->with('error', 'Este registro no tiene una regla segura de desactivacion.');
        }

        $current = (bool) data_get($item, $field);
        if (! $current) {
            return $this->redirectToIndex($resource)->with('status', "{$config['singular']} ya estaba desactivado.");
        }

        $before = [$field => $current];
        $changes = [$field => false, ...($config['deactivate_extra'] ?? [])];

        if ($resource === 'mesas' && $item instanceof Mesa) {
            $changes = [
                ...$changes,
                'estado' => 'FUERA_DE_SERVICIO',
                'mesero_id' => null,
                'abierta_at' => null,
            ];
        }

            DB::transaction(function () use ($item, $resource, $before, $changes): void {
                $item->update($changes);
                $this->auditCatalogDeactivation($resource, $item, $before, $changes);
            });

        $this->notifyCatalogChanged($resource, 'catalogo_desactivado');

        return $this->redirectToIndex($resource)->with('status', "{$config['singular']} desactivado correctamente. El historial relacionado se conserva.");
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function auditCatalogDeactivation(string $resource, Model $item, array $before, array $after): void
    {
        MovimientoSistema::query()->create([
            'user_id' => Auth::id(),
            'accion' => 'DESACTIVAR_CATALOGO',
            'modulo' => 'ADMIN',
            'registro_tipo' => $item::class,
            'registro_id' => $item->getKey(),
            'datos_anteriores' => ['resource' => $resource, ...$before],
            'datos_nuevos' => ['resource' => $resource, ...$after],
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 1000),
            'motivo' => 'Desactivacion conservando trazabilidad historica.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function config(string $resource): array
    {
        $configs = $this->configs();

        abort_unless(isset($configs[$resource]), 404);

        return $configs[$resource];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function configs(): array
    {
        return [
            'usuarios' => [
                'title' => 'Usuarios',
                'singular' => 'Usuario',
                'model' => User::class,
                'permission' => 'USUARIOS.GESTIONAR',
                'with' => ['role', 'empleado'],
                'deactivate_mode' => true,
                'deactivate_field' => 'empleado.activo',
                'columns' => ['name' => 'Nombre', 'email' => 'Correo', 'role.nombre' => 'Rol', 'empleado.activo' => 'Activo'],
                'fields' => [
                    'name' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'email' => ['label' => 'Correo', 'type' => 'email', 'rules' => ['required', 'email', 'max:255', 'unique:users,email']],
                    'password' => ['label' => 'Contrasena', 'type' => 'password', 'rules' => ['nullable', 'string', 'min:8'], 'store_rules' => ['required', 'string', 'min:8']],
                    'role_id' => ['label' => 'Rol', 'type' => 'select', 'options' => 'roles', 'rules' => ['required', 'exists:roles,id']],
                    'telefono' => ['label' => 'Telefono', 'type' => 'text', 'relation' => 'empleado', 'rules' => ['nullable', 'string', 'max:30']],
                    'turno' => ['label' => 'Turno', 'type' => 'select', 'relation' => 'empleado', 'options' => 'turnos', 'rules' => ['nullable', 'in:MATUTINO,VESPERTINO,NOCTURNO,MIXTO']],
                    'activo' => ['label' => 'Empleado activo', 'type' => 'checkbox', 'relation' => 'empleado', 'rules' => ['boolean']],
                ],
            ],
            'roles' => [
                'title' => 'Roles',
                'singular' => 'Rol',
                'model' => Role::class,
                'permission' => 'USUARIOS.GESTIONAR',
                'allow_delete' => false,
                'columns' => ['codigo' => 'Codigo', 'nombre' => 'Nombre', 'descripcion' => 'Descripcion', 'activo' => 'Activo'],
                'fields' => [
                    'codigo' => ['label' => 'Codigo', 'type' => 'text', 'rules' => ['required', 'string', 'max:30', 'unique:roles,codigo'], 'uppercase' => true],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:60']],
                    'descripcion' => ['label' => 'Descripcion', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:255']],
                    'activo' => ['label' => 'Activo', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'permisos' => [
                'title' => 'Permisos',
                'singular' => 'Permiso',
                'model' => Permiso::class,
                'permission' => 'USUARIOS.GESTIONAR',
                'allow_delete' => false,
                'columns' => ['codigo' => 'Codigo', 'nombre' => 'Nombre', 'modulo' => 'Modulo', 'activo' => 'Activo'],
                'fields' => [
                    'codigo' => ['label' => 'Codigo', 'type' => 'text', 'rules' => ['required', 'string', 'max:80', 'unique:permisos,codigo'], 'uppercase' => true],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
                    'modulo' => ['label' => 'Modulo', 'type' => 'text', 'rules' => ['required', 'string', 'max:60'], 'uppercase' => true],
                    'descripcion' => ['label' => 'Descripcion', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:255']],
                    'activo' => ['label' => 'Activo', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'areas' => [
                'title' => 'Areas',
                'singular' => 'Area',
                'model' => Area::class,
                'permission' => 'MESAS.GESTIONAR',
                'deactivate_mode' => true,
                'deactivate_field' => 'activa',
                'columns' => ['nombre' => 'Nombre', 'descripcion' => 'Descripcion', 'orden' => 'Orden', 'activa' => 'Activa'],
                'fields' => [
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:80']],
                    'descripcion' => ['label' => 'Descripcion', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:255']],
                    'orden' => ['label' => 'Orden', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'activa' => ['label' => 'Activa', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'mesas' => [
                'title' => 'Mesas',
                'singular' => 'Mesa',
                'model' => Mesa::class,
                'permission' => 'MESAS.GESTIONAR',
                'with' => ['area', 'mesero'],
                'deactivate_mode' => true,
                'deactivate_field' => 'activa',
                'columns' => ['numero' => 'Numero', 'nombre' => 'Nombre', 'area.nombre' => 'Area', 'estado' => 'Estado'],
                'fields' => [
                    'area_id' => ['label' => 'Area', 'type' => 'select', 'options' => 'areas', 'rules' => ['required', 'exists:areas,id']],
                    'numero' => ['label' => 'Numero', 'type' => 'text', 'rules' => ['required', 'string', 'max:30']],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:80']],
                    'capacidad' => ['label' => 'Capacidad', 'type' => 'number', 'default' => 4, 'rules' => ['required', 'integer', 'min:1']],
                    'estado' => ['label' => 'Estado', 'type' => 'select', 'options' => 'estados_mesa', 'default' => 'DISPONIBLE', 'rules' => ['required', 'in:DISPONIBLE,OCUPADA,RESERVADA,POR_LIMPIAR,FUERA_DE_SERVICIO,CUENTA_SOLICITADA']],
                    'mesero_id' => ['label' => 'Mesero responsable', 'type' => 'select', 'options' => 'meseros', 'rules' => ['nullable', 'exists:users,id']],
                    'activa' => ['label' => 'Activa', 'type' => 'checkbox', 'default' => true, 'rules' => ['boolean']],
                ],
            ],
            'estaciones' => [
                'title' => 'Estaciones fijas',
                'singular' => 'Estacion',
                'model' => EstacionPreparacion::class,
                'permission' => 'MENU.GESTIONAR',
                'allow_create' => false,
                'allow_delete' => false,
                'fixed_codes' => ['ESTACION_1', 'ESTACION_2'],
                'with' => ['productosPreparacion'],
                'with_count' => ['productosPreparacion'],
                'columns' => ['nombre' => 'Nombre', 'descripcion' => 'Descripcion', 'productos_preparacion_count' => 'Productos', 'productos_preparacion_list' => 'Comidas asignadas', 'orden' => 'Orden', 'activa' => 'Activa'],
                'fields' => [
                    'codigo' => ['label' => 'Codigo de pantalla', 'type' => 'text', 'rules' => ['required', 'string', 'max:40', 'unique:estaciones_preparacion,codigo'], 'uppercase' => true],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:80']],
                    'descripcion' => ['label' => 'Descripcion', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:255']],
                    'color' => ['label' => 'Color', 'type' => 'color', 'rules' => ['nullable', 'string', 'max:20']],
                    'orden' => ['label' => 'Orden', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'activa' => ['label' => 'Activa', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'categorias' => [
                'title' => 'Categorias',
                'singular' => 'Categoria',
                'model' => Categoria::class,
                'permission' => 'MENU.GESTIONAR',
                'with' => ['estacionPreparacion'],
                'deactivate_mode' => true,
                'deactivate_field' => 'activa',
                'columns' => ['nombre' => 'Nombre', 'estacionPreparacion.nombre' => 'Estacion', 'orden' => 'Orden', 'activa' => 'Activa'],
                'fields' => [
                    'estacion_preparacion_id' => ['label' => 'Estacion predeterminada', 'type' => 'select', 'options' => 'estaciones', 'rules' => ['nullable', 'exists:estaciones_preparacion,id']],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
                    'descripcion' => ['label' => 'Descripcion', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:255']],
                    'orden' => ['label' => 'Orden', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'activa' => ['label' => 'Activa', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'productos' => [
                'title' => 'Productos',
                'singular' => 'Producto',
                'model' => Producto::class,
                'permission' => 'MENU.GESTIONAR',
                'with' => ['categoria', 'estacionPreparacion', 'preparationStations'],
                'deactivate_mode' => true,
                'deactivate_field' => 'activo',
                'deactivate_extra' => ['disponible' => false],
                'columns' => ['imagen_path' => 'Imagen', 'codigo_interno' => 'Codigo', 'nombre' => 'Nombre', 'categoria.nombre' => 'Categoria', 'preparation_stations_list' => 'Estaciones', 'precio' => 'Precio', 'disponible' => 'Disponible'],
                'fields' => [
                    'categoria_id' => ['label' => 'Categoria', 'type' => 'select', 'options' => 'categorias', 'rules' => ['required', 'exists:categorias,id']],
                    'preparation_station_ids' => [
                        'label' => 'Estacion de preparacion',
                        'type' => 'checkboxes',
                        'options' => 'estaciones_ruteo_productos',
                        'rules' => ['required', 'array', 'min:1'],
                        'item_rules' => [
                            'integer',
                            Rule::exists('estaciones_preparacion', 'id')
                                ->where(fn ($query) => $query->where('activa', true)->whereIn('codigo', ['ESTACION_1', 'ESTACION_2'])),
                        ],
                        'sync_relation' => 'preparationStations',
                        'derive_first_to' => 'estacion_preparacion_id',
                    ],
                    'codigo_interno' => ['label' => 'Codigo interno', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:40', 'unique:productos,codigo_interno'], 'uppercase' => true],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:120']],
                    'imagen_path' => ['label' => 'Imagen del platillo', 'type' => 'file', 'accept' => 'image/*', 'directory' => 'images/productos', 'rules' => ['nullable', 'image', 'max:4096']],
                    'descripcion' => ['label' => 'Descripcion', 'type' => 'textarea', 'rules' => ['nullable', 'string']],
                    'precio' => ['label' => 'Precio', 'type' => 'number', 'step' => '0.01', 'rules' => ['required', 'numeric', 'min:0']],
                    'costo_aproximado' => ['label' => 'Costo aproximado', 'type' => 'number', 'step' => '0.01', 'rules' => ['nullable', 'numeric', 'min:0']],
                    'impuesto_porcentaje' => ['label' => 'Impuesto %', 'type' => 'number', 'step' => '0.01', 'rules' => ['required', 'numeric', 'min:0']],
                    'tiempo_preparacion_minutos' => ['label' => 'Tiempo preparacion min.', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
                    'receta' => ['label' => 'Receta / ingredientes', 'type' => 'textarea', 'rules' => ['nullable', 'string']],
                    'disponible' => ['label' => 'Disponible', 'type' => 'checkbox', 'rules' => ['boolean']],
                    'activo' => ['label' => 'Activo', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'modificadores' => [
                'title' => 'Modificadores',
                'singular' => 'Modificador',
                'model' => Modificador::class,
                'permission' => 'MENU.GESTIONAR',
                'deactivate_mode' => true,
                'deactivate_field' => 'activo',
                'columns' => ['nombre' => 'Nombre', 'tipo_seleccion' => 'Tipo', 'obligatorio' => 'Obligatorio', 'activo' => 'Activo'],
                'fields' => [
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
                    'descripcion' => ['label' => 'Descripcion', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:255']],
                    'tipo_seleccion' => ['label' => 'Tipo seleccion', 'type' => 'select', 'options' => 'tipos_seleccion', 'rules' => ['required', 'in:UNICA,MULTIPLE']],
                    'obligatorio' => ['label' => 'Obligatorio', 'type' => 'checkbox', 'rules' => ['boolean']],
                    'min_selecciones' => ['label' => 'Minimo', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'max_selecciones' => ['label' => 'Maximo', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
                    'activo' => ['label' => 'Activo', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'opciones-modificador' => [
                'title' => 'Opciones de modificador',
                'singular' => 'Opcion',
                'model' => ModificadorOpcion::class,
                'permission' => 'MENU.GESTIONAR',
                'with' => ['modificador', 'inventarioItem'],
                'deactivate_mode' => true,
                'deactivate_field' => 'activo',
                'columns' => ['nombre' => 'Nombre', 'modificador.nombre' => 'Modificador', 'precio_delta' => 'Ajuste precio', 'inventarioItem.nombre' => 'Insumo', 'inventario_delta' => 'Consumo +/-', 'activo' => 'Activo'],
                'fields' => [
                    'modificador_id' => ['label' => 'Modificador', 'type' => 'select', 'options' => 'modificadores', 'rules' => ['required', 'exists:modificadores,id']],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:100']],
                    'precio_delta' => ['label' => 'Ajuste precio', 'type' => 'number', 'step' => '0.01', 'rules' => ['required', 'numeric']],
                    'afecta_inventario' => ['label' => 'Afecta inventario', 'type' => 'checkbox', 'rules' => ['boolean']],
                    'inventario_item_id' => ['label' => 'Insumo afectado', 'type' => 'select', 'options' => 'inventario_items', 'rules' => ['nullable', 'exists:inventario_items,id']],
                    'inventario_delta' => ['label' => 'Consumo por unidad (+ extra / - sin)', 'type' => 'number', 'step' => '0.0001', 'rules' => ['required', 'numeric', 'min:-999999', 'max:999999']],
                    'unidad_medida' => ['label' => 'Unidad del consumo', 'type' => 'select', 'options' => 'unidades_inventario', 'rules' => ['nullable', 'string', 'max:40']],
                    'orden' => ['label' => 'Orden', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'activo' => ['label' => 'Activo', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'metodos-pago' => [
                'title' => 'Metodos de pago',
                'singular' => 'Metodo de pago',
                'model' => MetodoPago::class,
                'permission' => 'CONFIGURACION.GESTIONAR',
                'deactivate_mode' => true,
                'deactivate_field' => 'activo',
                'columns' => ['codigo' => 'Codigo', 'nombre' => 'Nombre', 'requiere_referencia' => 'Referencia', 'activo' => 'Activo'],
                'fields' => [
                    'codigo' => ['label' => 'Codigo', 'type' => 'text', 'rules' => ['required', 'string', 'max:40', 'unique:metodos_pago,codigo'], 'uppercase' => true],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:80']],
                    'requiere_referencia' => ['label' => 'Requiere referencia', 'type' => 'checkbox', 'rules' => ['boolean']],
                    'orden' => ['label' => 'Orden', 'type' => 'number', 'rules' => ['required', 'integer', 'min:0']],
                    'activo' => ['label' => 'Activo', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
            'dispositivos' => [
                'title' => 'Dispositivos',
                'singular' => 'Dispositivo',
                'model' => Dispositivo::class,
                'permission' => 'CONFIGURACION.GESTIONAR',
                'columns' => ['codigo' => 'Codigo', 'nombre' => 'Nombre', 'tipo' => 'Tipo', 'estado' => 'Estado', 'ultimo_ping_at' => 'Ultimo ping'],
                'fields' => [
                    'codigo' => ['label' => 'Codigo', 'type' => 'text', 'rules' => ['required', 'string', 'max:60', 'unique:dispositivos,codigo'], 'uppercase' => true],
                    'nombre' => ['label' => 'Nombre', 'type' => 'text', 'rules' => ['required', 'string', 'max:120']],
                    'tipo' => ['label' => 'Tipo', 'type' => 'select', 'options' => 'tipos_dispositivo', 'rules' => ['required', 'in:SERVIDOR,TABLETA,COCINA,BARRA,CAJA,ADMINISTRACION']],
                    'ip_address' => ['label' => 'IP', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:45']],
                    'estado' => ['label' => 'Estado', 'type' => 'select', 'options' => 'estados_dispositivo', 'rules' => ['required', 'in:EN_LINEA,SIN_CONEXION,MANTENIMIENTO']],
                ],
            ],
            'impresoras' => [
                'title' => 'Impresoras',
                'singular' => 'Impresoras',
                'model' => ConfiguracionRestaurante::class,
                'permission' => 'CONFIGURACION.GESTIONAR',
                'allow_create' => false,
                'allow_delete' => false,
                'columns' => ['nombre' => 'Restaurante', 'configuracion_impresoras' => 'Configuracion'],
                'fields' => [
                    'configuracion_impresoras' => ['label' => 'Configuracion de impresoras', 'type' => 'json', 'rules' => ['nullable', 'json']],
                ],
            ],
            'configuracion' => [
                'title' => 'Configuracion restaurante',
                'singular' => 'Configuracion',
                'model' => ConfiguracionRestaurante::class,
                'permission' => 'CONFIGURACION.GESTIONAR',
                'allow_delete' => false,
                'columns' => ['nombre' => 'Nombre', 'telefono' => 'Telefono', 'moneda' => 'Moneda', 'porcentaje_impuesto' => 'Impuesto %'],
                'fields' => [
                    'nombre' => ['label' => 'Nombre restaurante', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'direccion' => ['label' => 'Direccion', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                    'telefono' => ['label' => 'Telefono', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:30']],
                    'moneda' => ['label' => 'Moneda', 'type' => 'text', 'rules' => ['required', 'string', 'max:3'], 'uppercase' => true],
                    'porcentaje_impuesto' => ['label' => 'Impuesto %', 'type' => 'number', 'step' => '0.01', 'rules' => ['required', 'numeric', 'min:0']],
                    'propina_sugerida' => ['label' => 'Propina sugerida %', 'type' => 'number', 'step' => '0.01', 'rules' => ['required', 'numeric', 'min:0']],
                    'minutos_alerta_orden' => ['label' => 'Minutos alerta orden', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1']],
                    'bloquear_stock_negativo' => ['label' => 'Bloquear stock negativo', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{slug: string, title: string}>
     */
    private function resourcesForMenu(): array
    {
        return collect($this->configs())
            ->map(fn (array $config, string $slug) => ['slug' => $slug, 'title' => $config['title']])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, array<int|string, string>>
     */
    private function optionsFor(array $config): array
    {
        $needed = collect($config['fields'])
            ->pluck('options')
            ->filter()
            ->unique()
            ->values();

        $options = [];

        foreach ($needed as $key) {
            $options[$key] = match ($key) {
                'roles' => Role::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
                'areas' => Area::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
                'meseros' => User::query()
                    ->whereHas('role', fn ($query) => $query->whereIn('codigo', ['MESERO', 'ADMINISTRADOR']))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all(),
                'estaciones' => EstacionPreparacion::query()->orderBy('orden')->pluck('nombre', 'id')->all(),
                'categorias' => Categoria::query()->orderBy('orden')->pluck('nombre', 'id')->all(),
                'modificadores' => Modificador::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
                'estaciones_ruteo_productos' => EstacionPreparacion::query()
                    ->where('activa', true)
                    ->whereIn('codigo', ['ESTACION_1', 'ESTACION_2'])
                    ->orderBy('orden')
                    ->orderBy('nombre')
                    ->pluck('nombre', 'id')
                    ->all(),
                'inventario_items' => InventarioItem::query()->where('activo', true)->orderBy('nombre')->pluck('nombre', 'id')->all(),
                'unidades_inventario' => [
                    'piezas' => 'Piezas',
                    'gramos' => 'Gramos',
                    'kilogramos' => 'Kilogramos',
                    'mililitros' => 'Mililitros',
                    'litros' => 'Litros',
                ],
                'turnos' => ['MATUTINO' => 'Matutino', 'VESPERTINO' => 'Vespertino', 'NOCTURNO' => 'Nocturno', 'MIXTO' => 'Mixto'],
                'estados_mesa' => [
                    'DISPONIBLE' => 'Disponible',
                    'OCUPADA' => 'Ocupada',
                    'RESERVADA' => 'Reservada',
                    'POR_LIMPIAR' => 'Por limpiar',
                    'FUERA_DE_SERVICIO' => 'Fuera de servicio',
                    'CUENTA_SOLICITADA' => 'Cuenta solicitada',
                ],
                'tipos_seleccion' => ['UNICA' => 'Unica', 'MULTIPLE' => 'Multiple'],
                'tipos_dispositivo' => [
                    'SERVIDOR' => 'Servidor',
                    'TABLETA' => 'Tableta',
                    'COCINA' => 'Cocina',
                    'BARRA' => 'Barra',
                    'CAJA' => 'Caja',
                    'ADMINISTRACION' => 'Administracion',
                ],
                'estados_dispositivo' => [
                    'EN_LINEA' => 'En linea',
                    'SIN_CONEXION' => 'Sin conexion',
                    'MANTENIMIENTO' => 'Mantenimiento',
                ],
                'tipos_respaldo' => ['MANUAL' => 'Manual', 'AUTOMATICO' => 'Automatico'],
                'estados_respaldo' => [
                    'PENDIENTE' => 'Pendiente',
                    'EN_PROCESO' => 'En proceso',
                    'COMPLETADO' => 'Completado',
                    'FALLIDO' => 'Fallido',
                ],
                default => [],
            };
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, array $config, ?Model $item = null): array
    {
        $rules = [];

        foreach ($config['fields'] as $field => $meta) {
            if (($meta['relation'] ?? null) !== null || isset($meta['sync_relation'])) {
                continue;
            }

            $fieldRules = $meta['rules'] ?? [];
            $rules[$field] = $this->rulesForField($field, $fieldRules, $item);
        }

        if (($config['model'] ?? null) === Mesa::class) {
            $rules['numero'][] = Rule::unique('mesas', 'numero')
                ->where(fn ($query) => $query->where('area_id', $request->input('area_id')))
                ->ignore($item?->getKey());
        }

        $data = $request->validate($rules);

        foreach ($config['fields'] as $field => $meta) {
            if (($meta['uppercase'] ?? false) && isset($data[$field])) {
                $data[$field] = strtoupper((string) $data[$field]);
            }

            if (($meta['type'] ?? null) === 'json' && array_key_exists($field, $data)) {
                $data[$field] = filled($data[$field]) ? json_decode((string) $data[$field], true) : null;
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, array<int, int>>
     */
    private function validatedSyncData(Request $request, array $config): array
    {
        $rules = [];

        foreach ($config['fields'] as $field => $meta) {
            if (! isset($meta['sync_relation'])) {
                continue;
            }

            $rules[$field] = $meta['rules'] ?? ['nullable', 'array'];

            if (! empty($meta['item_rules'])) {
                $rules["{$field}.*"] = $meta['item_rules'];
            }
        }

        if ($rules === []) {
            return [];
        }

        $validated = $request->validate($rules);
        $data = [];

        foreach (array_keys($rules) as $key) {
            if (str_ends_with($key, '.*')) {
                continue;
            }

            $data[$key] = collect($validated[$key] ?? [])
                ->map(fn ($value) => (int) $value)
                ->filter(fn (int $value) => $value > 0)
                ->unique()
                ->values()
                ->all();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, array<int, int>>  $syncData
     * @param  array<string, mixed>  $config
     */
    private function applyDerivedFields(array &$data, array $syncData, array $config): void
    {
        foreach ($config['fields'] as $field => $meta) {
            $target = $meta['derive_first_to'] ?? null;

            if (! $target || ! array_key_exists($field, $syncData)) {
                continue;
            }

            $data[$target] = $syncData[$field][0] ?? null;
        }
    }

    /**
     * @param  array<string, array<int, int>>  $syncData
     * @param  array<string, mixed>  $config
     */
    private function syncRelations(Model $item, array $syncData, array $config): void
    {
        foreach ($config['fields'] as $field => $meta) {
            $relation = $meta['sync_relation'] ?? null;

            if (! $relation || ! array_key_exists($field, $syncData) || ! method_exists($item, $relation)) {
                continue;
            }

            $item->{$relation}()->sync($syncData[$field]);
        }
    }

    private function applyPostSaveRules(Model $item, string $resource): void
    {
        if ($resource !== 'productos' || ! $item instanceof Producto) {
            return;
        }

        $categoria = $item->categoria()->value('nombre');
        $categoriaNormalizada = Str::lower(Str::ascii(trim((string) $categoria)));

        if (! in_array($categoriaNormalizada, ['burritos', 'fajitas'], true)) {
            return;
        }

        $stationTwo = EstacionPreparacion::query()->firstOrCreate(
            ['codigo' => 'ESTACION_2'],
            [
                'nombre' => 'Estacion 2',
                'descripcion' => 'Estacion secundaria solo visual',
                'color' => '#2563A6',
                'orden' => 2,
                'activa' => true,
            ],
        );

        if ((int) $item->estacion_preparacion_id !== (int) $stationTwo->id) {
            $item->forceFill(['estacion_preparacion_id' => $stationTwo->id])->saveQuietly();
        }

        $item->preparationStations()->sync([$stationTwo->id]);
    }

    /**
     * @param  array<int, mixed>  $fieldRules
     * @return array<int, mixed>
     */
    private function rulesForField(string $field, array $fieldRules, ?Model $item = null): array
    {
        return collect($fieldRules)
            ->map(function (mixed $rule) use ($field, $item) {
                if (! is_string($rule) || ! str_starts_with($rule, 'unique:') || ! $item) {
                    return $rule;
                }

                $uniqueParts = explode(',', substr($rule, strlen('unique:')));
                $table = $uniqueParts[0];
                $column = $uniqueParts[1] ?? $field;

                return Rule::unique($table, $column)->ignore($item->getKey());
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $config
     */
    private function applyCheckboxDefaults(array &$data, array $config): void
    {
        foreach ($config['fields'] as $field => $meta) {
            if (($meta['type'] ?? null) === 'checkbox' && ($meta['relation'] ?? null) === null) {
                $data[$field] = (bool) ($data[$field] ?? false);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyMesaSafetyDefaults(array &$data, string $resource, ?Model $item = null): void
    {
        if ($resource !== 'mesas') {
            return;
        }

        if (! $item instanceof Mesa) {
            if (! (bool) ($data['activa'] ?? true)) {
                $data['estado'] = 'FUERA_DE_SERVICIO';
                $data['mesero_id'] = null;
                $data['abierta_at'] = null;
            }

            return;
        }

        $tieneCuentaAbierta = Orden::query()
            ->where('mesa_id', $item->id)
            ->whereNotIn('estado', ['PAGADA', 'CANCELADA'])
            ->exists();

        if ($tieneCuentaAbierta) {
            if (! (bool) ($data['activa'] ?? true)) {
                throw ValidationException::withMessages([
                    'activa' => 'No puedes desactivar una mesa con una cuenta abierta. Cierra o mueve la cuenta primero.',
                ]);
            }

            unset($data['estado'], $data['mesero_id']);

            return;
        }

        if (! (bool) ($data['activa'] ?? true)) {
            $data['estado'] = 'FUERA_DE_SERVICIO';
            $data['mesero_id'] = null;
            $data['abierta_at'] = null;
        }
    }

    private function notifyCatalogChanged(string $resource, string $reason): void
    {
        if ($resource === 'mesas' || $resource === 'areas') {
            SafeRealtime::topic('mesas', $reason);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $config
     */
    private function handleUploads(Request $request, array &$data, array $config, ?Model $item = null): void
    {
        foreach ($config['fields'] as $field => $meta) {
            if (($meta['type'] ?? null) !== 'file') {
                continue;
            }

            if (! $request->hasFile($field)) {
                unset($data[$field]);

                continue;
            }

            $file = $request->file($field);

            if (! $file || ! $file->isValid()) {
                unset($data[$field]);

                continue;
            }

            $directory = trim((string) ($meta['directory'] ?? 'images/uploads'), '/');
            File::ensureDirectoryExists(public_path($directory));

            if (! is_writable(public_path($directory))) {
                throw ValidationException::withMessages([
                    $field => 'No se puede guardar el archivo en este momento. Revisa permisos de almacenamiento.',
                ]);
            }

            $extension = Str::lower($file->extension() ?: 'bin');
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'];

            if (! in_array($extension, $allowedExtensions, true)) {
                throw ValidationException::withMessages([
                    $field => 'El archivo no tiene un formato permitido.',
                ]);
            }

            $filename = Str::uuid().'.'.$extension;

            $file->move(public_path($directory), $filename);

            $data[$field] = $directory.'/'.$filename;
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function storeUser(Request $request, string $resource, array $config): RedirectResponse
    {
        $data = $this->validatedUserData($request, $config);

        DB::transaction(function () use ($data): void {
            $user = User::query()->create($data['user']);
            $this->ensurePersonalTeam($user);
            $this->saveEmpleado($user, $data['empleado']);
        });

        return $this->redirectToIndex($resource)->with('status', 'Usuario creado correctamente.');
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function updateUser(Request $request, string $resource, array $config, User $user): RedirectResponse
    {
        $data = $this->validatedUserData($request, $config, $user);

        DB::transaction(function () use ($user, $data): void {
            $user->update($data['user']);
            $this->ensurePersonalTeam($user);
            $this->saveEmpleado($user, $data['empleado']);
        });

        return $this->redirectToIndex($resource)->with('status', 'Usuario actualizado correctamente.');
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{user: array<string, mixed>, empleado: array<string, mixed>}
     */
    private function validatedUserData(Request $request, array $config, ?User $user = null): array
    {
        $rules = [];

        foreach ($config['fields'] as $field => $meta) {
            $fieldRules = $user ? ($meta['rules'] ?? []) : ($meta['store_rules'] ?? $meta['rules'] ?? []);

            if ($field === 'password') {
                $fieldRules = $this->userPasswordRules($request, $user);
            }

            $rules[$field] = $this->rulesForField($field, $fieldRules, $user);
        }

        $data = $request->validate($rules, [
            'password.required' => 'La contrasena es obligatoria.',
            'password.digits' => 'El PIN del mesero debe tener 4 numeros.',
            'password.min' => 'La contrasena debe tener al menos :min caracteres.',
        ]);

        $this->ensureUniqueWaiterPin($request, $user);

        $userData = collect($data)
            ->only(['name', 'email', 'password', 'role_id'])
            ->filter(fn (mixed $value, string $key) => $key !== 'password' || filled($value))
            ->all();

        $empleadoData = [
            'telefono' => $data['telefono'] ?? null,
            'turno' => $data['turno'] ?? null,
            'activo' => (bool) ($data['activo'] ?? false),
        ];

        return ['user' => $userData, 'empleado' => $empleadoData];
    }

    /**
     * @return array<int, string>
     */
    private function userPasswordRules(Request $request, ?User $user = null): array
    {
        $roleCode = Role::query()
            ->whereKey($request->input('role_id'))
            ->value('codigo');

        $currentRoleCode = $user?->role?->codigo;

        if ($roleCode === 'MESERO') {
            $pinIsAlreadyConfigured = $user && $currentRoleCode === 'MESERO';

            return [$pinIsAlreadyConfigured ? 'nullable' : 'required', 'digits:4'];
        }

        $strongPasswordIsAlreadyConfigured = $user && $currentRoleCode !== 'MESERO';

        return $strongPasswordIsAlreadyConfigured
            ? ['nullable', 'string', 'min:8']
            : ['required', 'string', 'min:8'];
    }

    private function ensureUniqueWaiterPin(Request $request, ?User $user = null): void
    {
        $roleCode = Role::query()
            ->whereKey($request->input('role_id'))
            ->value('codigo');
        $pin = (string) $request->input('password', '');

        if ($roleCode !== 'MESERO' || $pin === '') {
            return;
        }

        $pinAlreadyExists = User::query()
            ->whereHas('role', fn ($query) => $query->where('codigo', 'MESERO'))
            ->when($user, fn ($query) => $query->where('id', '<>', $user->getKey()))
            ->get(['id', 'password'])
            ->contains(function (User $waiter) use ($pin): bool {
                try {
                    return Hash::check($pin, $waiter->password);
                } catch (\Throwable) {
                    return false;
                }
            });

        if ($pinAlreadyExists) {
            throw ValidationException::withMessages([
                'password' => 'Este PIN ya esta asignado a otro mesero. Elige un PIN diferente.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveEmpleado(User $user, array $data): void
    {
        Empleado::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                ...$data,
                'fecha_contratacion' => data_get($user, 'empleado.fecha_contratacion') ?? now()->toDateString(),
            ]
        );
    }

    private function ensurePersonalTeam(User $user): void
    {
        PrincipalRestaurantTeam::ensureMembership($user);
    }

    private function redirectToIndex(string $resource): RedirectResponse
    {
        return redirect()->route('admin.crud.index', [
            'current_team' => request()->route('current_team'),
            'resource' => $resource,
        ]);
    }
}
