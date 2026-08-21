<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\EstacionPreparacion;
use App\Models\Mesa;
use App\Models\MovimientoSistema;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Producto;
use App\Models\Ticket;
use App\Models\User;
use App\Services\InventarioService;
use App\Services\PreparationStationService;
use App\Services\PrintAuditService;
use App\Support\SafeRealtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminMesaController extends Controller
{
    private ?bool $hasOrderLockColumns = null;
    private ?bool $hasOrderMergeColumns = null;

    public function __construct(
        private InventarioService $inventario,
        private PreparationStationService $stations,
    )
    {
    }

    public function estado(string $currentTeam): JsonResponse
    {
        $items = $this->estadoMesasOcupadas();

        return response()->json([
            'signature' => sha1($items->toJson()),
            'total_mesas' => $items->pluck('mesa_id')->filter()->unique()->count(),
            'total_cuentas_sin_mesa' => $items->where('cuenta_sin_mesa', true)->count(),
            'ordenes' => $items,
            'checked_at' => now()->toISOString(),
        ]);
    }

    public function index(Request $request, string $currentTeam): View
    {
        $mesas = Mesa::query()
            ->where('activa', true)
            ->whereHas('ordenes', fn ($query) => $query->abiertas())
            ->with([
                'area',
                'mesero',
                'ordenes' => fn ($query) => $query
                    ->abiertas()
                    ->with(['mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores'])
                    ->latest('id'),
            ])
            ->orderBy('numero')
            ->get();

        $cuentasAbiertas = Orden::query()
            ->abiertas()
            ->whereNull('mesa_id')
            ->where('tipo_servicio', 'COMER_EN_RESTAURANTE')
            ->with(['mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores'])
            ->latest('id')
            ->get();

        $ordenes = $mesas->flatMap(fn (Mesa $mesa) => $mesa->ordenes)
            ->concat($cuentasAbiertas)
            ->values();
        $selectedId = (int) $request->query('orden');
        $ordenSeleccionada = $selectedId ? $ordenes->firstWhere('id', $selectedId) : null;

        if (! $ordenSeleccionada) {
            $ordenSeleccionada = $ordenes->first();
        }

        $mesaSeleccionada = $ordenSeleccionada?->mesa
            ?? $mesas->first();

        $ordenSeleccionada?->loadMissing(['mesa.area', 'mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores']);

        return view('admin.mesas.index', [
            'mesas' => $mesas,
            'cuentasAbiertas' => $cuentasAbiertas,
            'ordenes' => $ordenes,
            'ordenSeleccionada' => $ordenSeleccionada,
            'mesaSeleccionada' => $mesaSeleccionada,
            'meseros' => User::query()
                ->whereHas('role', fn ($query) => $query->whereIn('codigo', ['MESERO', 'ADMINISTRADOR']))
                ->whereHas('teams', fn ($query) => $query->where('teams.slug', $currentTeam))
                ->orderBy('name')
                ->get(['users.id', 'users.name']),
            'estadoMesasSignature' => sha1($this->estadoMesasOcupadas()->toJson()),
        ]);
    }

    public function imprimir(Request $request, string $currentTeam, Orden $orden): View
    {
        $orden = DB::transaction(function () use ($request, $orden): Orden {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with(['mesa.area', 'mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->autorizarOrdenAbierta($ordenBloqueada, false);

            if (! $this->ordenTieneColumnasBloqueoCuenta() || ! (bool) $ordenBloqueada->cuenta_bloqueada) {
                $this->registrarImpresionCuenta($request, $ordenBloqueada, 'PRIMERA_IMPRESION_CUENTA', null, null);
            }

            return $ordenBloqueada->fresh(['mesa.area', 'mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores']);
        });

        return view('admin.mesas.imprimir', [
            'orden' => $orden,
        ]);
    }

    public function reimprimir(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('TICKETS.REIMPRIMIR'), 403, 'No tienes permiso para reimprimir cuentas.');
        $data = $request->validate([
            'admin_login' => ['required', 'string', 'max:160'],
            'admin_password' => ['required', 'string', 'max:160'],
            'motivo' => ['required', 'string', 'in:Ticket perdido,Ticket dañado,Impresora sin papel,Error de impresión,Solicitud del cliente,Otro'],
            'motivo_otro' => ['nullable', 'string', 'max:255', 'required_if:motivo,Otro'],
        ]);

        $motivo = $data['motivo'] === 'Otro'
            ? trim((string) $data['motivo_otro'])
            : $data['motivo'];
        $admin = $this->autorizarAdministrador($request, $currentTeam);

        DB::transaction(function () use ($request, $orden, $admin, $motivo): void {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with(['mesa.area', 'mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores'])
                ->lockForUpdate()
                ->firstOrFail();

            $tieneTicketPrevio = $this->ordenTieneColumnasBloqueoCuenta()
                ? ((bool) $ordenBloqueada->cuenta_bloqueada && $ordenBloqueada->ticket_impreso_at)
                : $this->conteoImpresionesCuenta($ordenBloqueada) > 0;

            if (! $tieneTicketPrevio) {
                throw ValidationException::withMessages([
                    'orden' => 'Esta cuenta todavia no tiene ticket impreso para reimprimir.',
                ]);
            }

            $this->registrarImpresionCuenta($request, $ordenBloqueada, 'REIMPRESION_CUENTA', $admin, $motivo);
        });

        return redirect()
            ->route('admin.mesas-control.imprimir', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', 'Reimpresion autorizada.');
    }

    public function reabrir(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('ORDENES.REABRIR'), 403, 'No tienes permiso para reabrir cuentas.');
        $data = $request->validate([
            'admin_login' => ['required', 'string', 'max:160'],
            'admin_password' => ['required', 'string', 'max:160'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $admin = $this->autorizarAdministrador($request, $currentTeam);
        $motivo = trim((string) $data['motivo']);

        DB::transaction(function () use ($request, $orden, $admin, $motivo): void {
            if (! $this->ordenTieneColumnasBloqueoCuenta()) {
                throw ValidationException::withMessages([
                    'orden' => 'Falta aplicar la migracion de bloqueo de cuentas antes de reabrir tickets impresos.',
                ]);
            }

            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with('mesa')
                ->lockForUpdate()
                ->firstOrFail();

            if (! (bool) $ordenBloqueada->cuenta_bloqueada) {
                throw ValidationException::withMessages([
                    'orden' => 'Esta cuenta no esta bloqueada.',
                ]);
            }

            $estadoAnterior = $ordenBloqueada->estado;
            $ordenBloqueada->update([
                'cuenta_bloqueada' => false,
                'estado' => 'BORRADOR',
                'cuenta_reabierta_at' => now(),
                'cuenta_reabierta_por_id' => $request->user()->id,
                'cuenta_reapertura_autorizada_por_id' => $admin->id,
                'motivo_reapertura' => $motivo,
            ]);

            $ordenBloqueada->mesa?->update([
                'estado' => 'OCUPADA',
                'mesero_id' => $ordenBloqueada->mesero_id,
                'abierta_at' => $ordenBloqueada->abierta_at,
            ]);

            $this->registrarHistorialOrden($request, $ordenBloqueada, $estadoAnterior, 'REABIERTA', $motivo, [
                'admin_autorizo_id' => $admin->id,
                'total' => (float) $ordenBloqueada->total,
            ]);

            $this->registrarMovimientoSistema($request, $ordenBloqueada, 'REABRIR_CUENTA', $motivo, [
                'admin_autorizo_id' => $admin->id,
                'total' => (float) $ordenBloqueada->total,
            ]);
        });

        $this->notifyRealtimeForOrder($orden, 'cuenta_reabierta');

        return redirect()
            ->route('admin.mesas-control.index', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', 'Cuenta reabierta. Ya permite modificaciones nuevamente.');
    }

    public function abrirCuenta(Request $request, string $currentTeam): RedirectResponse
    {
        $data = $request->validate([
            'cliente_nombre' => ['required', 'string', 'max:120'],
            'mesero_id' => ['required', 'integer', 'exists:users,id'],
            'numero_personas' => ['nullable', 'integer', 'min:1', 'max:99'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $mesero = User::query()
            ->whereKey((int) $data['mesero_id'])
            ->whereHas('role', fn ($query) => $query->whereIn('codigo', ['MESERO', 'ADMINISTRADOR']))
            ->whereHas('teams', fn ($query) => $query->where('teams.slug', $currentTeam))
            ->firstOrFail();

        $orden = Orden::query()->create([
            'folio' => $this->nuevoFolioCuentaAbierta(),
            'mesa_id' => null,
            'mesero_id' => $mesero->id,
            'cliente_nombre' => trim((string) $data['cliente_nombre']),
            'cliente_telefono' => null,
            'tipo_servicio' => 'COMER_EN_RESTAURANTE',
            'numero_personas' => (int) ($data['numero_personas'] ?? 1),
            'estado' => 'BORRADOR',
            'subtotal' => 0,
            'impuestos' => 0,
            'total' => 0,
            'saldo_pendiente' => 0,
            'abierta_at' => now(),
            'creado_por_id' => $request->user()->id,
        ]);

        $this->notifyRealtimeForOrder($orden, 'cuenta_abierta');

        return redirect()
            ->route('admin.mesas-control.index', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', "Cuenta {$orden->cliente_nombre} abierta.");
    }

    public function productos(Request $request, string $currentTeam, Orden $orden): View
    {
        $this->autorizarOrdenAbierta($orden);

        $orden->load(['mesa.area', 'mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores']);

        $categorias = Categoria::query()
            ->where('activa', true)
            ->with(['productos' => fn ($query) => $query
                ->disponibles()
                ->with([
                    'estacionPreparacion',
                    'modificadores' => fn ($query) => $query
                        ->where('modificadores.activo', true)
                        ->wherePivot('activo', true)
                        ->with(['opciones' => fn ($query) => $query
                            ->where('activo', true)
                            ->with('inventarioItem')
                            ->orderBy('orden')
                            ->orderBy('id')])
                        ->orderBy('producto_modificadores.orden'),
                ])
                ->orderBy('nombre')])
            ->orderBy('orden')
            ->get();

        $view = $request->ajax() || $request->boolean('modal')
            ? 'admin.mesas.productos-modal'
            : 'admin.mesas.productos';

        return view($view, [
            'orden' => $orden,
            'categorias' => $categorias,
        ]);
    }

    public function cambiarMesa(string $currentTeam, Orden $orden): View
    {
        return view('admin.mesas.cambiar', $this->datosCambioMesa($currentTeam, $orden));
    }

    public function cambiarMesaModal(string $currentTeam, Orden $orden): View
    {
        return view('admin.mesas.cambiar-modal', $this->datosCambioMesa($currentTeam, $orden));
    }

    private function datosCambioMesa(string $currentTeam, Orden $orden): array
    {
        $this->autorizarOrdenAbierta($orden);
        $orden->load(['mesa.area', 'mesero', 'detalles.producto']);

        $mesasDisponibles = Mesa::query()
            ->where('activa', true)
            ->where('estado', 'DISPONIBLE')
            ->whereDoesntHave('ordenes', fn ($query) => $query->abiertas())
            ->with('area')
            ->orderBy('area_id')
            ->orderBy('numero')
            ->get();

        return [
            'orden' => $orden,
            'mesasDisponibles' => $mesasDisponibles,
        ];
    }

    public function guardarCambioMesa(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $data = $request->validate([
            'mesa_id' => ['required', 'integer', 'exists:mesas,id'],
        ]);

        $this->autorizarOrdenAbierta($orden);

        DB::transaction(function () use ($orden, $data): void {
            $orden->refresh();

            $mesaOrigen = $orden->mesa_id
                ? Mesa::query()->lockForUpdate()->find($orden->mesa_id)
                : null;

            $mesaDestino = Mesa::query()
                ->with('area')
                ->lockForUpdate()
                ->findOrFail((int) $data['mesa_id']);

            if ($mesaOrigen && $mesaOrigen->id === $mesaDestino->id) {
                throw ValidationException::withMessages([
                    'mesa_id' => 'Selecciona una mesa diferente a la actual.',
                ]);
            }

            $destinoOcupado = $mesaDestino->ordenes()->abiertas()->exists();

            if (! $mesaDestino->activa || $mesaDestino->estado !== 'DISPONIBLE' || $destinoOcupado) {
                throw ValidationException::withMessages([
                    'mesa_id' => "La Mesa {$mesaDestino->numero} ya no esta disponible.",
                ]);
            }

            $orden->update([
                'mesa_id' => $mesaDestino->id,
            ]);

            $mesaDestino->update([
                'estado' => 'OCUPADA',
                'mesero_id' => $orden->mesero_id,
                'abierta_at' => $orden->abierta_at ?? now(),
            ]);

            if ($mesaOrigen && ! $mesaOrigen->ordenes()->abiertas()->whereKeyNot($orden->id)->exists()) {
                $mesaOrigen->update([
                    'estado' => 'DISPONIBLE',
                    'mesero_id' => null,
                    'abierta_at' => null,
                ]);
            }
        });

        $orden->refresh()->load('mesa');
        $this->notifyRealtimeForOrder($orden, 'mesa_cambiada');

        return redirect()
            ->route('admin.mesas-control.index', [
                'current_team' => $currentTeam,
                'orden' => $orden->id,
            ])
            ->with('status', "Orden movida a Mesa {$orden->mesa?->numero}.");
    }

    public function cambiarMeseroModal(string $currentTeam, Orden $orden): View
    {
        $this->autorizarOrdenAbierta($orden, false);
        $orden->load(['mesa.area', 'mesero', 'detalles.producto']);

        return view('admin.mesas.cambiar-mesero-modal', [
            'orden' => $orden,
            'meserosDisponibles' => $this->meserosOperativosQuery($currentTeam)
                ->whereKeyNot($orden->mesero_id)
                ->get(),
        ]);
    }

    public function guardarCambioMesero(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $data = $request->validate([
            'mesero_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        abort_unless($request->user()?->esAdministrador(), 403);

        $nuevoMesero = $this->meserosOperativosQuery($currentTeam)
            ->whereKey((int) $data['mesero_id'])
            ->first();

        if (! $nuevoMesero) {
            throw ValidationException::withMessages([
                'mesero_id' => 'Selecciona un mesero activo del restaurante.',
            ]);
        }

        DB::transaction(function () use ($request, $orden, $nuevoMesero): void {
            $ordenBloqueada = Orden::query()
                ->with(['mesa', 'mesero'])
                ->lockForUpdate()
                ->findOrFail($orden->id);

            $this->autorizarOrdenAbierta($ordenBloqueada, false);

            if ((int) $ordenBloqueada->mesero_id === (int) $nuevoMesero->id) {
                throw ValidationException::withMessages([
                    'mesero_id' => 'Selecciona un mesero diferente al actual.',
                ]);
            }

            $estadoAnterior = $ordenBloqueada->estado;
            $meseroAnterior = $ordenBloqueada->mesero;
            $mesa = $ordenBloqueada->mesa_id
                ? Mesa::query()->lockForUpdate()->find($ordenBloqueada->mesa_id)
                : null;

            $ordenBloqueada->update([
                'mesero_id' => $nuevoMesero->id,
            ]);

            if ($mesa) {
                $mesa->update([
                    'mesero_id' => $nuevoMesero->id,
                ]);
            }

            $ordenBloqueada->setRelation('mesero', $nuevoMesero);

            $this->registrarHistorialOrden($request, $ordenBloqueada, $estadoAnterior, 'MESERO_CAMBIADO', 'Cambio de mesero responsable', [
                'mesero_anterior_id' => $meseroAnterior?->id,
                'mesero_anterior' => $meseroAnterior?->name,
                'mesero_nuevo_id' => $nuevoMesero->id,
                'mesero_nuevo' => $nuevoMesero->name,
            ]);

            $this->registrarMovimientoSistema($request, $ordenBloqueada, 'CAMBIAR_MESERO', 'Cambio de mesero responsable', [
                'mesero_anterior_id' => $meseroAnterior?->id,
                'mesero_anterior' => $meseroAnterior?->name,
                'mesero_nuevo_id' => $nuevoMesero->id,
                'mesero_nuevo' => $nuevoMesero->name,
                'total_sin_cambios' => (float) $ordenBloqueada->total,
            ]);
        });

        $orden->refresh()->load(['mesa', 'mesero']);
        $this->notifyRealtimeForOrder($orden, 'mesero_cambiado');

        return redirect()
            ->route('admin.mesas-control.index', [
                'current_team' => $currentTeam,
                'orden' => $orden->id,
            ])
            ->with('status', "Mesero cambiado a {$orden->mesero?->name}.");
    }

    public function juntarCuentasModal(string $currentTeam, Orden $orden): View
    {
        $this->autorizarOrdenAbierta($orden);
        $orden->load(['mesa.area', 'mesero', 'detalles.producto', 'pagos']);

        return view('admin.mesas.juntar-cuentas-modal', [
            'orden' => $orden,
            'cuentasCompatibles' => $this->cuentasCompatiblesParaFusion($orden),
        ]);
    }

    public function guardarJuntarCuentas(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $data = $request->validate([
            'orden_origen_id' => ['required', 'integer', 'exists:ordenes,id'],
        ]);

        abort_unless($request->user()?->esAdministrador(), 403);

        $origenId = (int) $data['orden_origen_id'];

        if ($origenId === (int) $orden->id) {
            throw ValidationException::withMessages([
                'orden_origen_id' => 'Selecciona una cuenta diferente para juntar.',
            ]);
        }

        DB::transaction(function () use ($request, $orden, $origenId): void {
            $ordenes = Orden::query()
                ->whereIn('id', collect([$orden->id, $origenId])->sort()->values())
                ->with(['mesa.area', 'mesero'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Orden|null $destino */
            $destino = $ordenes->get($orden->id);
            /** @var Orden|null $origen */
            $origen = $ordenes->get($origenId);

            if (! $destino || ! $origen) {
                throw ValidationException::withMessages([
                    'orden_origen_id' => 'No se encontro una de las cuentas seleccionadas.',
                ]);
            }

            $this->autorizarOrdenAbierta($destino);
            $this->autorizarOrdenAbierta($origen);

            if ($this->cuentaTienePagosRegistrados($destino) || $this->cuentaTienePagosRegistrados($origen)) {
                throw ValidationException::withMessages([
                    'orden_origen_id' => 'No se pueden juntar cuentas con pagos registrados.',
                ]);
            }

            if ($this->ordenTieneColumnasFusionCuenta() && $origen->fusionada_con_orden_id) {
                throw ValidationException::withMessages([
                    'orden_origen_id' => 'Esta cuenta ya fue juntada anteriormente.',
                ]);
            }

            $referenciaDestino = $this->referenciaCuenta($destino);
            $referenciaOrigen = $this->referenciaCuenta($origen);
            $estadoDestinoAnterior = $destino->estado;
            $estadoOrigenAnterior = $origen->estado;
            $totalDestinoAnterior = (float) $destino->total;
            $totalOrigenAnterior = (float) $origen->total;
            $productosDestinoAnterior = (int) $destino->detalles()->where('estado', '!=', 'CANCELADO')->sum('cantidad');
            $productosOrigenAnterior = (int) $origen->detalles()->where('estado', '!=', 'CANCELADO')->sum('cantidad');
            $fusionadaAt = now();

            OrdenDetalle::query()
                ->where('orden_id', $origen->id)
                ->update([
                    'orden_id' => $destino->id,
                    'updated_at' => $fusionadaAt,
                ]);

            $destino->update([
                'descuento' => (float) $destino->descuento + (float) $origen->descuento,
                'propina' => (float) $destino->propina + (float) $origen->propina,
            ]);
            $destino->refresh();

            $datosDestino = [];
            $tieneProductosEnviados = $destino->detalles()
                ->whereNotIn('estado', ['PENDIENTE', 'CANCELADO'])
                ->exists();

            if ($destino->estado === 'BORRADOR' && $tieneProductosEnviados) {
                $datosDestino['estado'] = 'ENVIADA';
                $datosDestino['enviada_at'] = $destino->enviada_at ?? $origen->enviada_at ?? $fusionadaAt;
            }

            if ($datosDestino !== []) {
                $destino->update($datosDestino);
                $destino->refresh();
            }

            $this->recalcularOrden($destino);
            $destino->refresh()->load(['mesa.area', 'mesero']);

            $datosOrigen = [
                'estado' => 'CANCELADA',
                'subtotal' => 0,
                'impuestos' => 0,
                'descuento' => 0,
                'propina' => 0,
                'total' => 0,
                'saldo_pendiente' => 0,
                'cancelada_at' => $fusionadaAt,
                'cancelada_por_id' => $request->user()->id,
                'motivo_cancelacion' => 'Cuenta fusionada con '.$referenciaDestino,
            ];

            if ($this->ordenTieneColumnasFusionCuenta()) {
                $datosOrigen = array_merge($datosOrigen, [
                    'fusionada_con_orden_id' => $destino->id,
                    'fusionada_at' => $fusionadaAt,
                    'fusionada_por_id' => $request->user()->id,
                ]);
            }

            $origen->update($datosOrigen);

            if ($origen->mesa_id && $origen->mesa_id !== $destino->mesa_id) {
                $mesaOrigen = Mesa::query()->lockForUpdate()->find($origen->mesa_id);

                if ($mesaOrigen && ! $mesaOrigen->ordenes()->abiertas()->exists()) {
                    $mesaOrigen->update([
                        'estado' => 'DISPONIBLE',
                        'mesero_id' => null,
                        'abierta_at' => null,
                    ]);
                }
            }

            $metadata = [
                'orden_destino_id' => $destino->id,
                'orden_origen_id' => $origen->id,
                'referencia_destino' => $referenciaDestino,
                'referencia_origen' => $referenciaOrigen,
                'total_destino_anterior' => $totalDestinoAnterior,
                'total_origen_anterior' => $totalOrigenAnterior,
                'total_destino_nuevo' => (float) $destino->total,
                'productos_destino_anterior' => $productosDestinoAnterior,
                'productos_origen_movidos' => $productosOrigenAnterior,
            ];

            $this->registrarHistorialOrden($request, $destino, $estadoDestinoAnterior, 'CUENTAS_JUNTADAS', 'Cuenta juntada desde '.$referenciaOrigen, $metadata);
            $this->registrarHistorialOrden($request, $origen, $estadoOrigenAnterior, 'CUENTA_FUSIONADA', 'Cuenta fusionada con '.$referenciaDestino, $metadata);
            $this->registrarMovimientoSistema($request, $destino, 'JUNTAR_CUENTAS', 'Cuenta juntada desde '.$referenciaOrigen, $metadata);
        });

        $orden->refresh()->load(['mesa', 'mesero']);
        $this->notifyRealtimeForOrder($orden, 'cuentas_juntadas');

        SafeRealtime::topic('mesas', 'cuentas_juntadas', [
            'order_id' => $orden->id,
        ]);

        return redirect()
            ->route('admin.mesas-control.index', [
                'current_team' => $currentTeam,
                'orden' => $orden->id,
            ])
            ->with('status', 'Cuentas juntadas correctamente.');
    }

    public function agregarProducto(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizarOrdenAbierta($orden);

        $data = $request->validate([
            'producto_id' => ['required', 'exists:productos,id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'observaciones' => ['nullable', 'string', 'max:255'],
            'observaciones_unidades' => ['nullable', 'array'],
            'modificadores' => ['nullable', 'array'],
            'modificadores_unidades' => ['nullable', 'array'],
        ]);

        $producto = Producto::query()
            ->with([
                'estacionPreparacion',
                'modificadores' => fn ($query) => $query
                    ->where('modificadores.activo', true)
                    ->wherePivot('activo', true)
                    ->with(['opciones' => fn ($query) => $query
                        ->where('activo', true)
                        ->with('inventarioItem')
                        ->orderBy('orden')
                        ->orderBy('id')])
                    ->orderBy('producto_modificadores.orden'),
            ])
            ->findOrFail($data['producto_id']);

        abort_unless($producto->activo && $producto->disponible, 422, "{$producto->nombre} no esta disponible.");

        $cantidad = (int) $data['cantidad'];
        $seleccionesModificadores = $this->resolverModificadoresPorUnidad($request, $producto, $cantidad);
        $observacionesUnidades = $this->resolverObservacionesPorUnidad($request, $cantidad, $data['observaciones'] ?? null);

        DB::transaction(function () use ($orden, $producto, $seleccionesModificadores, $observacionesUnidades) {
            $grupos = collect($seleccionesModificadores)
                ->map(function (array $seleccion, int $index) use ($observacionesUnidades) {
                    $seleccion['observaciones'] = $observacionesUnidades[$index] ?? null;

                    return $seleccion;
                })
                ->groupBy(fn (array $seleccion) => \json_encode($seleccion['resumen']).'|'.md5((string) ($seleccion['observaciones'] ?? '')))
                ->values();

            foreach ($grupos as $grupo) {
                $seleccionModificadores = $grupo->first();
                $cantidadGrupo = $grupo->count();
                $precio = (float) $producto->precio + $seleccionModificadores['precio_delta'];
                $observaciones = $seleccionModificadores['observaciones'] ?? null;

                $detalle = $orden->detalles()
                    ->where('estado', 'PENDIENTE')
                    ->where('producto_id', $producto->id)
                    ->where('observaciones', $observaciones)
                    ->where('precio_unitario', $precio)
                    ->get()
                    ->first(fn (OrdenDetalle $detalle) => $this->mismosModificadores(
                        $detalle->modificadores_resumen,
                        $seleccionModificadores['resumen']
                    ));

                if ($detalle) {
                    $nuevaCantidad = (int) $detalle->cantidad + $cantidadGrupo;

                    $detalle->update([
                        'cantidad' => $nuevaCantidad,
                        'total' => $this->totalDetalle($precio, $nuevaCantidad),
                    ]);

                    continue;
                }

                $detalle = $orden->detalles()->create([
                    'producto_id' => $producto->id,
                    'estacion_preparacion_id' => $producto->estacion_preparacion_id,
                    'cantidad' => $cantidadGrupo,
                    'precio_unitario' => $precio,
                    'impuesto_porcentaje' => 0,
                    'total' => $this->totalDetalle($precio, $cantidadGrupo),
                    'estado' => 'PENDIENTE',
                    'observaciones' => $observaciones,
                    'modificadores_resumen' => $seleccionModificadores['resumen'],
                ]);

                if ($seleccionModificadores['detalles'] !== []) {
                    $detalle->modificadores()->createMany($seleccionModificadores['detalles']);
                }

                $detalle = $detalle->fresh(['producto.inventarioItem', 'producto.recetas.item', 'modificadores.opcion.inventarioItem']);
                $detalle->forceFill(array_merge([
                    'inventario_receta_snapshot' => $this->inventario->prepararSnapshotDetalle($detalle),
                ], $this->inventario->prepararSnapshotFinancieroDetalle($detalle)))->save();
            }

            $this->recalcularOrden($orden);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_agregado_admin');

        return $this->redirectToProductos($orden)->with('status', "{$producto->nombre} agregado.");
    }

    public function actualizarDetalle(Request $request, string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        $data = $request->validate([
            'accion' => ['nullable', 'in:incrementar,decrementar'],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:99'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $this->autorizarDetallePendiente($orden, $detalle);

        DB::transaction(function () use ($orden, $detalle, $data) {
            $ordenBloqueada = Orden::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();
            $detalleBloqueado = OrdenDetalle::query()->whereKey($detalle->id)->lockForUpdate()->firstOrFail();
            $this->autorizarDetallePendiente($ordenBloqueada, $detalleBloqueado);

            $cantidad = (int) $detalleBloqueado->cantidad;
            $nuevaCantidad = match ($data['accion'] ?? null) {
                'incrementar' => $cantidad + 1,
                'decrementar' => $cantidad - 1,
                default => (int) ($data['cantidad'] ?? $cantidad),
            };

            if ($nuevaCantidad <= 0) {
                $detalleBloqueado->delete();
            } else {
                $detalleBloqueado->update([
                    'cantidad' => $nuevaCantidad,
                    'observaciones' => $data['observaciones'] ?? $detalleBloqueado->observaciones,
                    'total' => $this->totalDetalle((float) $detalleBloqueado->precio_unitario, $nuevaCantidad),
                ]);
            }

            $this->recalcularOrden($ordenBloqueada);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_actualizado_admin');

        return $this->redirectToProductos($orden)->with('status', 'Producto actualizado.');
    }

    public function eliminarDetalle(string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        $this->autorizarDetallePendiente($orden, $detalle);

        DB::transaction(function () use ($orden, $detalle) {
            $ordenBloqueada = Orden::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();
            $detalleBloqueado = OrdenDetalle::query()->whereKey($detalle->id)->lockForUpdate()->firstOrFail();
            $this->autorizarDetallePendiente($ordenBloqueada, $detalleBloqueado);

            $detalleBloqueado->delete();

            $this->recalcularOrden($ordenBloqueada);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_eliminado_admin');

        return $this->redirectToProductos($orden)->with('status', 'Producto retirado de los pendientes.');
    }

    public function enviarOrden(string $currentTeam, Orden $orden): RedirectResponse
    {
        /** @var array{total:int,cocina:int,barra:int,stations:array<int,string>,mesa:?string} $resultadoEnvio */
        $resultadoEnvio = [
            'total' => 0,
            'cocina' => 0,
            'barra' => 0,
            'stations' => [],
            'mesa' => null,
        ];

        DB::transaction(function () use ($orden, &$resultadoEnvio): void {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with('mesa')
                ->lockForUpdate()
                ->firstOrFail();

            $this->autorizarOrdenAbierta($ordenBloqueada);

            $pendientes = $ordenBloqueada->detalles()
                ->where('estado', 'PENDIENTE')
                ->with(['estacionPreparacion', 'producto.preparationStations'])
                ->lockForUpdate()
                ->get();

            if ($pendientes->isEmpty()) {
                $resultadoEnvio['mesa'] = $ordenBloqueada->mesa?->numero;

                return;
            }

            $conteoDestinos = $this->stations->contarDestinos($pendientes);
            $this->inventario->reservarDetalles($pendientes, Auth::id());

            $numeroEnvio = ((int) $ordenBloqueada->detalles()
                ->where('estado', '!=', 'PENDIENTE')
                ->max('numero_envio')) + 1;
            $esAmpliacion = filled($ordenBloqueada->enviada_at);

            foreach ($pendientes as $detalle) {
                $detalle->update([
                    'estado' => 'ENVIADO',
                    'enviado_at' => now(),
                    'es_ampliacion' => $esAmpliacion,
                    'numero_envio' => $numeroEnvio,
                ]);
            }

            $stations = $this->stations->crearEstadosParaDetalles($pendientes);

            $ordenBloqueada->update([
                'estado' => 'ENVIADA',
                'enviada_at' => $ordenBloqueada->enviada_at ?? now(),
            ]);

            $this->recalcularOrden($ordenBloqueada);

            $resultadoEnvio = [
                'total' => (int) $pendientes->sum('cantidad'),
                'cocina' => (int) $conteoDestinos['cocina'],
                'barra' => (int) $conteoDestinos['barra'],
                'stations' => collect($stations)->map(fn ($station) => (string) $station->codigo)->values()->all(),
                'mesa' => $ordenBloqueada->mesa?->numero,
            ];
        });

        if ($resultadoEnvio['total'] === 0) {
            return $this->redirectToProductos($orden)->with('error', 'No hay productos nuevos por enviar.');
        }

        foreach ($resultadoEnvio['stations'] as $stationCode) {
            SafeRealtime::kds($stationCode, 'nueva_comanda');
        }
        $this->notifyRealtimeForOrder($orden, 'orden_enviada_admin');

        return redirect()
            ->route('admin.mesas-control.index', [
                'current_team' => $currentTeam,
                'orden' => $orden->id,
            ])
            ->with('status', "Enviado correctamente a Cocina: {$resultadoEnvio['cocina']} / Barra: {$resultadoEnvio['barra']} para mesa {$resultadoEnvio['mesa']}.");
    }

    public function cancelarDetalle(Request $request, string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('ORDENES.CANCELAR'), 403, 'No tienes permiso para cancelar productos.');
        $this->autorizarOrdenAbierta($orden);

        $data = $request->validate([
            'motivo' => ['nullable', 'string', 'max:255'],
            'cantidad_cancelar' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        if ($detalle->orden_id !== $orden->id) {
            throw ValidationException::withMessages([
                'detalle' => 'El producto no pertenece a esta orden.',
            ]);
        }

        if ($detalle->estado === 'CANCELADO') {
            throw ValidationException::withMessages([
                'detalle' => 'Este producto ya esta cancelado.',
            ]);
        }

        $stationCodes = DB::transaction(function () use ($request, $orden, $detalle, $data): array {
            $detalles = OrdenDetalle::query()
                ->where('orden_id', $orden->id)
                ->where('estado', '!=', 'CANCELADO')
                ->with('modificadores')
                ->lockForUpdate()
                ->orderBy('id')
                ->get()
                ->filter(fn (OrdenDetalle $item) => $item->producto_id === $detalle->producto_id
                    && (float) $item->precio_unitario === (float) $detalle->precio_unitario
                    && (string) ($item->observaciones ?? '') === (string) ($detalle->observaciones ?? '')
                    && $this->mismosModificadores($item->modificadores_resumen, $detalle->modificadores_resumen ?? []));

            $cantidadCancelar = (int) $data['cantidad_cancelar'];
            $cantidadDisponible = (int) $detalles->sum(fn (OrdenDetalle $item) => (int) $item->cantidad);

            if ($cantidadCancelar > $cantidadDisponible) {
                throw ValidationException::withMessages([
                    'cantidad_cancelar' => 'La cantidad a cancelar es mayor a la cantidad disponible.',
                ]);
            }

            $restante = $cantidadCancelar;
            $motivo = $data['motivo'] ?? 'Cancelado por administrador';

            foreach ($detalles as $item) {
                if ($restante <= 0) {
                    break;
                }

                $cantidadItem = (int) $item->cantidad;
                $cantidadAplicada = min($cantidadItem, $restante);
                $this->inventario->registrarCancelacionPreparada($item, $cantidadAplicada, (int) $request->user()->id, $motivo);
                $this->cancelarCantidadDetalle($item, $cantidadAplicada, (int) $request->user()->id, $motivo);
                $restante -= $cantidadAplicada;
            }

            $this->recalcularOrden($orden);

            return $detalles
                ->flatMap(fn (OrdenDetalle $item) => $item->stationStatuses()->with('station')->get()->pluck('station.codigo'))
                ->filter()
                ->unique()
                ->values()
                ->all();
        });

        foreach ($stationCodes as $stationCode) {
            SafeRealtime::kds($stationCode, 'comanda_cancelada');
        }
        $this->notifyRealtimeForOrder($orden, 'producto_cancelado_admin');

        return $this->redirectToControl($orden)->with('status', 'Producto cancelado correctamente.');
    }

    public function aplicarDescuentoOrden(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('DESCUENTOS.AUTORIZAR'), 403, 'No tienes permiso para aplicar descuentos.');
        $this->autorizarOrdenAbierta($orden);

        $data = $request->validate([
            'tipo_descuento' => ['required', 'in:monto,porcentaje'],
            'valor_descuento' => ['required', 'numeric', 'min:0', 'max:999999'],
        ]);

        DB::transaction(function () use ($orden, $data): void {
            $orden->load('detalles');
            $subtotal = $orden->detalles
                ->where('estado', '!=', 'CANCELADO')
                ->sum(fn (OrdenDetalle $detalle) => $this->netoDetalle($detalle));

            $valor = (float) $data['valor_descuento'];
            $descuento = $data['tipo_descuento'] === 'porcentaje'
                ? round($subtotal * min($valor, 100) / 100, 2)
                : round($valor, 2);

            $orden->update([
                'descuento' => min($descuento, $subtotal),
            ]);

            $this->recalcularOrden($orden);
        });

        $this->notifyRealtimeForOrder($orden, 'descuento_orden');

        return $this->redirectToControl($orden)->with('status', 'Descuento de cuenta aplicado.');
    }

    public function aplicarDescuentoDetalle(Request $request, string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('DESCUENTOS.AUTORIZAR'), 403, 'No tienes permiso para aplicar descuentos.');
        $this->autorizarOrdenAbierta($orden);

        if ($detalle->orden_id !== $orden->id || $detalle->estado === 'CANCELADO') {
            throw ValidationException::withMessages([
                'detalle' => 'El producto no pertenece a esta orden o ya fue cancelado.',
            ]);
        }

        $data = $request->validate([
            'tipo_descuento' => ['required', 'in:monto,porcentaje'],
            'valor_descuento' => ['required', 'numeric', 'min:0', 'max:999999'],
        ]);

        DB::transaction(function () use ($orden, $detalle, $data): void {
            $detalle->refresh();
            $detalles = OrdenDetalle::query()
                ->where('orden_id', $orden->id)
                ->where('estado', '!=', 'CANCELADO')
                ->lockForUpdate()
                ->get()
                ->filter(fn (OrdenDetalle $item) => $item->producto_id === $detalle->producto_id
                    && (float) $item->precio_unitario === (float) $detalle->precio_unitario
                    && (string) ($item->observaciones ?? '') === (string) ($detalle->observaciones ?? '')
                    && $this->mismosModificadores($item->modificadores_resumen, $detalle->modificadores_resumen ?? []));

            $bruto = $detalles->sum(fn (OrdenDetalle $item) => (float) $item->precio_unitario * (int) $item->cantidad);
            $valor = (float) $data['valor_descuento'];
            $descuento = $data['tipo_descuento'] === 'porcentaje'
                ? round($bruto * min($valor, 100) / 100, 2)
                : round($valor, 2);
            $descuento = min($descuento, $bruto);
            $descuentoRestante = $descuento;

            foreach ($detalles->values() as $index => $item) {
                $brutoItem = (float) $item->precio_unitario * (int) $item->cantidad;
                $descuentoItem = $data['tipo_descuento'] === 'porcentaje'
                    ? round($brutoItem * min($valor, 100) / 100, 2)
                    : ($index === $detalles->count() - 1
                        ? $descuentoRestante
                        : round($descuento * ($brutoItem / max(1, $bruto)), 2));
                $descuentoItem = min($descuentoItem, $brutoItem, $descuentoRestante);
                $descuentoRestante = max(0, $descuentoRestante - $descuentoItem);

                $item->update([
                    'descuento' => $descuentoItem,
                    'total' => max(0, $brutoItem - $descuentoItem),
                ]);
            }

            $this->recalcularOrden($orden);
        });

        $this->notifyRealtimeForOrder($orden, 'descuento_producto');

        return $this->redirectToControl($orden)->with('status', 'Descuento de producto aplicado.');
    }

    public function cancelarOrden(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('ORDENES.CANCELAR'), 403, 'No tienes permiso para cancelar ordenes.');
        $this->autorizarOrdenAbierta($orden);

        $data = $request->validate([
            'motivo' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        if ($orden->estado === 'CANCELADA') {
            throw ValidationException::withMessages([
                'orden' => 'Esta orden ya esta cancelada.',
            ]);
        }

        $stationCodes = DB::transaction(function () use ($request, $orden, $data): array {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with('mesa')
                ->lockForUpdate()
                ->firstOrFail();

            $this->autorizarOrdenAbierta($ordenBloqueada);

            $detalles = $ordenBloqueada->detalles()
                ->where('estado', '!=', 'CANCELADO')
                ->with('stationStatuses.station')
                ->lockForUpdate()
                ->get();
            $motivo = trim((string) $data['motivo']);

            foreach ($detalles as $detalle) {
                $this->inventario->registrarCancelacionPreparada($detalle, (int) $detalle->cantidad, (int) $request->user()->id, $motivo);
                $this->inventario->liberarReservasDetalle($detalle, (int) $request->user()->id, $motivo);
                $this->stations->cancelarDetalle($detalle, (int) $request->user()->id);
                $detalle->update([
                    'estado' => 'CANCELADO',
                    'cancelado_at' => now(),
                    'cancelado_por_id' => $request->user()->id,
                    'motivo_cancelacion' => $motivo,
                ]);
            }

            $ordenBloqueada->update([
                'estado' => 'CANCELADA',
                'subtotal' => 0,
                'impuestos' => 0,
                'total' => 0,
                'saldo_pendiente' => 0,
                'cancelada_at' => now(),
                'cancelada_por_id' => $request->user()->id,
                'motivo_cancelacion' => $motivo,
            ]);

            $ordenBloqueada->mesa?->update([
                'estado' => 'DISPONIBLE',
                'mesero_id' => null,
                'abierta_at' => null,
            ]);

            return $detalles
                ->flatMap(fn (OrdenDetalle $detalle) => $detalle->stationStatuses->pluck('station.codigo'))
                ->filter()
                ->unique()
                ->values()
                ->all();
        });

        foreach ($stationCodes as $stationCode) {
            SafeRealtime::kds($stationCode, 'orden_cancelada');
        }
        $this->notifyRealtimeForOrder($orden, 'orden_cancelada_admin');

        return redirect()
            ->route('admin.mesas-control.index', ['current_team' => $currentTeam])
            ->with('status', 'Orden cancelada y mesa liberada.');
    }

    private function notifyRealtimeForOrder(Orden $orden, string $motivo): void
    {
        $orden->refresh();
        SafeRealtime::order((int) $orden->id, $motivo);
        SafeRealtime::topic('mesas', $motivo);
    }

    private function redirectToControl(Orden $orden): RedirectResponse
    {
        return redirect()->route('admin.mesas-control.index', [
            'current_team' => request()->route('current_team'),
            'orden' => $orden->id,
        ]);
    }

    private function cancelarCantidadDetalle(OrdenDetalle $detalle, int $cantidadCancelar, int $userId, string $motivo): void
    {
        $cantidadActual = (int) $detalle->cantidad;
        $cantidadCancelar = min($cantidadActual, $cantidadCancelar);

        if ($cantidadCancelar <= 0) {
            return;
        }

        if ($cantidadCancelar >= $cantidadActual) {
            $estadoAnterior = $detalle->estado;
            $this->inventario->liberarReservasDetalle($detalle, $userId, $motivo);
            $detalle->update([
                'estado' => 'CANCELADO',
                'cancelado_at' => now(),
                'cancelado_por_id' => $userId,
                'motivo_cancelacion' => $motivo,
            ]);
            $this->stations->cancelarDetalle($detalle, $userId);

            $detalle->historialEstados()->create([
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => 'CANCELADO',
                'user_id' => $userId,
                'motivo' => $motivo,
                'metadata' => ['cantidad_cancelada' => $cantidadCancelar],
            ]);

            return;
        }

        $cantidadRestante = $cantidadActual - $cantidadCancelar;
        $detalle->update([
            'cantidad' => $cantidadRestante,
            'total' => $this->totalDetalle((float) $detalle->precio_unitario, $cantidadRestante),
        ]);

        $this->inventario->liberarReservasDetalle($detalle, $userId, $motivo);

        if (in_array($detalle->estado, ['ENVIADO', 'ACEPTADO', 'PREPARANDO'], true)) {
            $this->inventario->reservarDetalle($detalle->fresh(['producto.inventarioItem', 'producto.recetas.item', 'modificadores.opcion.inventarioItem']), $userId);
        }

        $detalleCancelado = $detalle->replicate();
        $detalleCancelado->cantidad = $cantidadCancelar;
        $detalleCancelado->total = $this->totalDetalle((float) $detalle->precio_unitario, $cantidadCancelar);
        $detalleCancelado->estado = 'CANCELADO';
        $detalleCancelado->cancelado_at = now();
        $detalleCancelado->cancelado_por_id = $userId;
        $detalleCancelado->motivo_cancelacion = $motivo;
        $detalleCancelado->created_at = now();
        $detalleCancelado->updated_at = now();
        $detalleCancelado->save();

        foreach ($detalle->modificadores as $modificador) {
            $detalleCancelado->modificadores()->create([
                'modificador_id' => $modificador->modificador_id,
                'modificador_opcion_id' => $modificador->modificador_opcion_id,
                'nombre_modificador' => $modificador->nombre_modificador,
                'nombre_opcion' => $modificador->nombre_opcion,
                'precio_delta' => $modificador->precio_delta,
                'cantidad' => $modificador->cantidad,
            ]);
        }

        $detalleCancelado->historialEstados()->create([
            'estado_anterior' => $detalle->estado,
            'estado_nuevo' => 'CANCELADO',
            'user_id' => $userId,
            'motivo' => $motivo,
            'metadata' => [
                'cantidad_cancelada' => $cantidadCancelar,
                'detalle_origen_id' => $detalle->id,
            ],
        ]);
    }

    private function estadoMesasOcupadas()
    {
        $tieneBloqueoCuenta = $this->ordenTieneColumnasBloqueoCuenta();

        $query = DB::table('ordenes as o')
            ->leftJoin('mesas as m', 'm.id', '=', 'o.mesa_id')
            ->whereNotIn('o.estado', ['PAGADA', 'CANCELADA'])
            ->where(function ($query): void {
                $query->whereNotNull('o.mesa_id')
                    ->orWhere(function ($sinMesa): void {
                        $sinMesa->whereNull('o.mesa_id')
                            ->where('o.tipo_servicio', 'COMER_EN_RESTAURANTE');
                    });
            })
            ->select([
                'o.id',
                'o.mesa_id',
                'o.estado',
                'o.total',
                'o.saldo_pendiente',
                'o.updated_at as orden_updated_at',
                'm.numero as mesa_numero',
                'm.estado as mesa_estado',
                'm.updated_at as mesa_updated_at',
            ]);

        if ($tieneBloqueoCuenta) {
            $query->addSelect([
                'o.cuenta_bloqueada',
                'o.ticket_impreso_at',
                'o.ticket_impresiones_count',
            ]);
        }

        return $query
            ->orderBy('o.mesa_id')
            ->orderBy('o.id')
            ->get()
            ->map(function ($row) use ($tieneBloqueoCuenta): array {
                return [
                    'orden_id' => (int) $row->id,
                    'mesa_id' => $row->mesa_id === null ? null : (int) $row->mesa_id,
                    'mesa' => $row->mesa_numero,
                    'cuenta_sin_mesa' => $row->mesa_id === null,
                    'mesa_estado' => $row->mesa_estado,
                    'estado' => $row->estado,
                    'cuenta_bloqueada' => $tieneBloqueoCuenta && (bool) ($row->cuenta_bloqueada ?? false),
                    'ticket_impreso_at' => $tieneBloqueoCuenta ? ($row->ticket_impreso_at ?? null) : null,
                    'ticket_impresiones_count' => $tieneBloqueoCuenta ? (int) ($row->ticket_impresiones_count ?? 0) : 0,
                    'total' => (string) $row->total,
                    'saldo' => (string) $row->saldo_pendiente,
                    'orden_updated_at' => $row->orden_updated_at,
                    'mesa_updated_at' => $row->mesa_updated_at,
                ];
            })
            ->values();
    }

    private function ordenTieneColumnasBloqueoCuenta(): bool
    {
        // These columns are created together by one migration. One schema lookup
        // is enough and avoids querying information_schema eight times per request.
        return $this->hasOrderLockColumns ??= Schema::hasColumn('ordenes', 'cuenta_bloqueada');
    }

    private function ordenTieneColumnasFusionCuenta(): bool
    {
        return $this->hasOrderMergeColumns ??= Schema::hasColumn('ordenes', 'fusionada_con_orden_id');
    }

    private function meserosOperativosQuery(string $currentTeam)
    {
        return User::query()
            ->with(['role', 'empleado'])
            ->whereHas('role', fn ($query) => $query->where('codigo', 'MESERO'))
            ->whereHas('teams', fn ($query) => $query->where('teams.slug', $currentTeam))
            ->where(function ($query): void {
                $query
                    ->whereDoesntHave('empleado')
                    ->orWhereHas('empleado', fn ($empleadoQuery) => $empleadoQuery->where('activo', true));
            })
            ->orderBy('name');
    }

    private function cuentasCompatiblesParaFusion(Orden $orden): Collection
    {
        return Orden::query()
            ->abiertas()
            ->whereKeyNot($orden->id)
            ->where(function ($query): void {
                $query
                    ->whereNotNull('mesa_id')
                    ->orWhere('tipo_servicio', 'COMER_EN_RESTAURANTE');
            })
            ->when($this->ordenTieneColumnasBloqueoCuenta(), fn ($query) => $query->where('cuenta_bloqueada', false))
            ->when($this->ordenTieneColumnasFusionCuenta(), fn ($query) => $query->whereNull('fusionada_con_orden_id'))
            ->whereDoesntHave('pagos', fn ($query) => $query->where('estado', 'REGISTRADO'))
            ->with(['mesa.area', 'mesero', 'detalles.producto'])
            ->latest('id')
            ->get();
    }

    private function cuentaTienePagosRegistrados(Orden $orden): bool
    {
        return $orden->pagos()
            ->where('estado', 'REGISTRADO')
            ->exists();
    }

    private function conteoImpresionesCuenta(Orden $orden): int
    {
        if ($this->ordenTieneColumnasBloqueoCuenta()) {
            return (int) $orden->ticket_impresiones_count;
        }

        return $orden->tickets()
            ->whereNull('pago_id')
            ->whereNotNull('impreso_at')
            ->where('observaciones', 'like', 'Cuenta impresa antes de cobrar.%')
            ->count();
    }

    private function redirectToProductos(Orden $orden): RedirectResponse
    {
        $params = [
            'current_team' => request()->route('current_team'),
            'orden' => $orden->id,
        ];

        if (request()->ajax()) {
            $params['modal'] = 1;
        }

        return redirect()->route('admin.mesas-control.productos', $params);
    }

    private function autorizarOrdenAbierta(Orden $orden, bool $verificarBloqueo = true): void
    {
        // Este controlador administra únicamente mesas físicas y cuentas virtuales
        // de consumo normal. Servicio rápido y domicilio tienen módulos propios.
        abort_unless(
            $orden->mesa_id !== null || $orden->tipo_servicio === 'COMER_EN_RESTAURANTE',
            404
        );

        if (in_array($orden->estado, ['PAGADA', 'CANCELADA'], true)) {
            throw ValidationException::withMessages([
                'orden' => 'Esta orden ya no permite cambios.',
            ]);
        }

        if ($verificarBloqueo && (bool) ($orden->cuenta_bloqueada ?? false)) {
            throw ValidationException::withMessages([
                'orden' => 'Esta cuenta está bloqueada porque el ticket ya fue impreso. Para modificarla, primero debe reabrirla un administrador.',
            ]);
        }
    }

    private function autorizarDetallePendiente(Orden $orden, OrdenDetalle $detalle): void
    {
        $this->autorizarOrdenAbierta($orden);

        if ($detalle->orden_id !== $orden->id) {
            throw ValidationException::withMessages([
                'detalle' => 'El producto no pertenece a esta orden.',
            ]);
        }

        if ($detalle->estado !== 'PENDIENTE') {
            throw ValidationException::withMessages([
                'detalle' => 'Solo se pueden modificar productos nuevos antes de enviarlos.',
            ]);
        }
    }

    private function autorizarAdministrador(Request $request, string $currentTeam): User
    {
        $login = trim((string) $request->input('admin_login'));
        $password = (string) $request->input('admin_password');
        $rateKey = 'admin-sensitive-action:'.sha1(mb_strtolower($currentTeam.'|'.$login).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'admin_password' => 'Demasiados intentos. Espera un minuto antes de volver a autorizar.',
            ]);
        }

        $administrador = User::query()
            ->with(['role', 'empleado'])
            ->where(function ($query) use ($login): void {
                $query->where('username', $login)->orWhere('email', $login);
            })
            ->whereHas('role', fn ($query) => $query->where('codigo', 'ADMINISTRADOR'))
            ->whereHas('teams', fn ($query) => $query->where('teams.slug', $currentTeam))
            ->first();

        $credencialesValidas = false;

        if ($administrador && $administrador->empleadoActivo()) {
            try {
                $credencialesValidas = Hash::check($password, $administrador->password);
            } catch (\Throwable) {
                $credencialesValidas = false;
            }
        }

        if (! $credencialesValidas) {
            RateLimiter::hit($rateKey, 60);

            throw ValidationException::withMessages([
                'admin_password' => 'Administrador, contraseña o restaurante incorrectos.',
            ]);
        }

        RateLimiter::clear($rateKey);

        return $administrador;
    }

    private function registrarImpresionCuenta(Request $request, Orden $orden, string $accion, ?User $adminAutorizo, ?string $motivo): void
    {
        $orden->loadMissing(['mesa', 'mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores']);
        $estadoAnterior = $orden->estado;
        $tieneBloqueoCuenta = $this->ordenTieneColumnasBloqueoCuenta();
        $conteo = $this->conteoImpresionesCuenta($orden) + 1;
        $contenido = $this->contenidoCuentaParaTicket($orden);
        $impresoAt = now();

        $ticket = Ticket::query()->create([
            'orden_id' => $orden->id,
            'pago_id' => null,
            'folio' => $this->folioTicketCuenta(),
            'tipo' => $conteo === 1 ? 'ORIGINAL' : 'REIMPRESION',
            'contenido' => $contenido,
            'total' => (float) $orden->total,
            'impreso_por_id' => $request->user()->id,
            'impreso_at' => $impresoAt,
            'observaciones' => 'Cuenta impresa antes de cobrar. '.($motivo ? 'Motivo: '.$motivo : 'Primera impresion'),
        ]);

        app(PrintAuditService::class)->recordBrowserPrintRequest($request, $ticket, 'CUENTA_MESA');

        $datosOrden = [
            'estado' => $orden->estado === 'BORRADOR' ? 'CUENTA_SOLICITADA' : $orden->estado,
            'cuenta_solicitada_at' => $orden->cuenta_solicitada_at ?? now(),
        ];

        if ($tieneBloqueoCuenta) {
            $datosOrden = array_merge($datosOrden, [
                'cuenta_bloqueada' => true,
                'ticket_impreso_at' => $impresoAt,
                'ticket_impreso_por_id' => $request->user()->id,
                'ticket_impresiones_count' => $conteo,
            ]);
        }

        $orden->update($datosOrden);

        $orden->mesa?->update([
            'estado' => 'CUENTA_SOLICITADA',
        ]);

        $this->registrarHistorialOrden($request, $orden, $estadoAnterior, $accion === 'REIMPRESION_CUENTA' ? 'TICKET_REIMPRESO' : 'TICKET_IMPRESO', $motivo, [
            'impresiones' => $conteo,
            'admin_autorizo_id' => $adminAutorizo?->id,
            'total' => (float) $orden->total,
        ]);

        $this->registrarMovimientoSistema($request, $orden, $accion, $motivo, [
            'impresiones' => $conteo,
            'admin_autorizo_id' => $adminAutorizo?->id,
            'total' => (float) $orden->total,
        ]);
    }

    private function registrarHistorialOrden(Request $request, Orden $orden, ?string $estadoAnterior, string $estadoNuevo, ?string $motivo, array $metadata = []): void
    {
        $orden->historialEstados()->create([
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'user_id' => $request->user()->id,
            'motivo' => $motivo,
            'metadata' => array_merge([
                'mesa_id' => $orden->mesa_id,
                'referencia' => $this->referenciaCuenta($orden),
                'total' => (float) $orden->total,
                'solicitado_por_id' => $request->user()->id,
            ], $metadata),
        ]);
    }

    private function registrarMovimientoSistema(Request $request, Orden $orden, string $accion, ?string $motivo, array $datos = []): void
    {
        MovimientoSistema::query()->create([
            'user_id' => $request->user()->id,
            'accion' => $accion,
            'modulo' => 'mesas',
            'registro_tipo' => Orden::class,
            'registro_id' => $orden->id,
            'datos_nuevos' => array_merge([
                'folio' => $orden->folio,
                'mesa_id' => $orden->mesa_id,
                'referencia' => $this->referenciaCuenta($orden),
                'cuenta_bloqueada' => $this->ordenTieneColumnasBloqueoCuenta() && (bool) $orden->cuenta_bloqueada,
            ], $datos),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'motivo' => $motivo,
        ]);
    }

    private function referenciaCuenta(Orden $orden): string
    {
        return $orden->mesa
            ? 'Mesa '.$orden->mesa->numero
            : ($orden->cliente_nombre ?: 'Cuenta sin mesa '.$orden->folio);
    }

    private function agruparDetalles(Collection $detalles): Collection
    {
        return collect($detalles)
            ->where('estado', '!=', 'CANCELADO')
            ->groupBy(fn (OrdenDetalle $detalle) => implode('|', [
                $detalle->producto_id,
                number_format((float) $detalle->precio_unitario, 2, '.', ''),
                md5(\json_encode($detalle->modificadores_resumen ?? [])),
                md5((string) ($detalle->observaciones ?? '')),
            ]))
            ->map(function ($grupo) {
                return (object) [
                    'detalle' => $grupo->first(),
                    'cantidad' => $grupo->sum(fn (OrdenDetalle $detalle) => (int) $detalle->cantidad),
                    'total' => $grupo->sum(fn (OrdenDetalle $detalle) => max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento)),
                ];
            })
            ->values();
    }

    private function contenidoCuentaParaTicket(Orden $orden): array
    {
        return [
            'items' => $this->agruparDetalles($orden->detalles)->map(function ($linea): array {
                return [
                    'cantidad' => (int) $linea->cantidad,
                    'producto' => $linea->detalle->producto?->nombre,
                    'precio_unitario' => round((float) $linea->detalle->precio_unitario, 2),
                    'total' => round((float) $linea->total, 2),
                    'opciones' => $linea->detalle->modificadores_resumen ?? [],
                    'nota' => $linea->detalle->observaciones,
                ];
            })->all(),
            'totales' => [
                'subtotal' => round((float) $orden->subtotal, 2),
                'descuento' => round((float) $orden->descuento, 2),
                'propina' => round((float) $orden->propina, 2),
                'impuestos' => 0,
                'total' => round((float) $orden->total, 2),
            ],
        ];
    }

    private function folioTicketCuenta(): string
    {
        return 'CTA-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }

    private function nuevoFolioCuentaAbierta(): string
    {
        return 'CTA-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<int, array{precio_delta: float, resumen: array<int, array<string, mixed>>, detalles: array<int, array<string, mixed>>}>
     */
    private function resolverModificadoresPorUnidad(Request $request, Producto $producto, int $cantidad): array
    {
        if ($producto->modificadores->isEmpty()) {
            return array_fill(0, $cantidad, [
                'precio_delta' => 0.0,
                'resumen' => [],
                'detalles' => [],
            ]);
        }

        $unidades = $request->input('modificadores_unidades');

        if (is_array($unidades)) {
            $resultado = [];
            $primeraSeleccion = $this->primeraSeleccionConModificadores($unidades, $producto);
            $ultimaSeleccion = null;

            for ($indice = 0; $indice < $cantidad; $indice++) {
                $seleccion = is_array($unidades[$indice] ?? null) ? $unidades[$indice] : [];

                if ($this->seleccionTieneModificadores($seleccion, $producto)) {
                    $ultimaSeleccion = $seleccion;
                } elseif ($this->productoRequiereModificadores($producto)) {
                    $seleccion = $ultimaSeleccion ?? $primeraSeleccion ?? [];
                }

                $resultado[] = $this->resolverModificadoresDesdeSeleccion(
                    $producto,
                    $seleccion,
                    $indice + 1
                );
            }

            return $resultado;
        }

        if ($cantidad > 1) {
            throw ValidationException::withMessages([
                'modificadores' => "Selecciona las opciones de cada unidad de {$producto->nombre}.",
            ]);
        }

        return [
            $this->resolverModificadoresDesdeSeleccion(
                $producto,
                is_array($request->input('modificadores')) ? $request->input('modificadores') : [],
                1
            ),
        ];
    }

    private function productoRequiereModificadores(Producto $producto): bool
    {
        return $producto->modificadores->contains(fn ($modificador) => (bool) $modificador->obligatorio);
    }

    private function primeraSeleccionConModificadores(array $unidades, Producto $producto): ?array
    {
        foreach ($unidades as $unidad) {
            $seleccion = is_array($unidad) ? $unidad : [];

            if ($this->seleccionTieneModificadores($seleccion, $producto)) {
                return $seleccion;
            }
        }

        return null;
    }

    private function seleccionTieneModificadores(array $seleccion, Producto $producto): bool
    {
        foreach ($producto->modificadores as $modificador) {
            $valor = $seleccion[$modificador->id] ?? null;

            if (is_array($valor) ? count(array_filter($valor)) > 0 : filled($valor)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string|int, mixed>  $seleccionesPorModificador
     * @return array{precio_delta: float, resumen: array<int, array<string, mixed>>, detalles: array<int, array<string, mixed>>}
     */
    private function resolverModificadoresDesdeSeleccion(Producto $producto, array $seleccionesPorModificador, int $unidad): array
    {
        $resumen = [];
        $detalles = [];
        $precioDelta = 0.0;

        foreach ($producto->modificadores as $modificador) {
            $seleccion = $seleccionesPorModificador[$modificador->id] ?? [];
            $seleccion = is_array($seleccion) ? $seleccion : [$seleccion];
            $seleccion = array_values(array_unique(array_filter(array_map('intval', $seleccion))));
            $minimo = (int) $modificador->min_selecciones;
            $maximo = $modificador->max_selecciones ? (int) $modificador->max_selecciones : null;

            if ($modificador->obligatorio && count($seleccion) < max(1, $minimo)) {
                throw ValidationException::withMessages([
                    'modificadores' => "Unidad {$unidad}: selecciona {$modificador->nombre} para {$producto->nombre}.",
                ]);
            }

            if ($modificador->tipo_seleccion === 'UNICA' && count($seleccion) > 1) {
                throw ValidationException::withMessages([
                    'modificadores' => "Unidad {$unidad}: {$modificador->nombre} solo permite una opcion.",
                ]);
            }

            if ($maximo !== null && count($seleccion) > $maximo) {
                throw ValidationException::withMessages([
                    'modificadores' => "Unidad {$unidad}: {$modificador->nombre} permite maximo {$maximo} opciones.",
                ]);
            }

            $opciones = $modificador->opciones->keyBy('id');

            foreach ($seleccion as $opcionId) {
                $opcion = $opciones->get($opcionId);

                if (! $opcion) {
                    throw ValidationException::withMessages([
                        'modificadores' => "Unidad {$unidad}: la opcion seleccionada no esta disponible.",
                    ]);
                }

                $delta = (float) $opcion->precio_delta;
                $precioDelta += $delta;
                $resumen[] = [
                    'modificador_id' => $modificador->id,
                    'opcion_id' => $opcion->id,
                    'modificador' => $modificador->nombre,
                    'opcion' => $opcion->nombre,
                    'precio_delta' => $delta,
                    'inventario_item_id' => $opcion->afecta_inventario ? $opcion->inventario_item_id : null,
                    'inventario_delta' => $opcion->afecta_inventario ? (float) $opcion->inventario_delta : 0,
                    'unidad_medida' => $opcion->unidad_medida,
                ];
                $detalles[] = [
                    'modificador_id' => $modificador->id,
                    'modificador_opcion_id' => $opcion->id,
                    'nombre_modificador' => $modificador->nombre,
                    'nombre_opcion' => $opcion->nombre,
                    'precio_delta' => $delta,
                    'cantidad' => 1,
                ];
            }
        }

        return [
            'precio_delta' => $precioDelta,
            'resumen' => $resumen,
            'detalles' => $detalles,
        ];
    }

    /**
     * @return array<int, string|null>
     */
    private function resolverObservacionesPorUnidad(Request $request, int $cantidad, ?string $observacionGeneral): array
    {
        $unidades = $request->input('observaciones_unidades');

        if (is_array($unidades)) {
            $notas = [];

            for ($indice = 0; $indice < $cantidad; $indice++) {
                $nota = trim((string) ($unidades[$indice] ?? ''));
                $notas[] = $nota !== '' ? mb_substr($nota, 0, 255) : null;
            }

            return $notas;
        }

        $notaGeneral = filled($observacionGeneral) ? mb_substr(trim((string) $observacionGeneral), 0, 255) : null;

        return array_fill(0, $cantidad, $notaGeneral);
    }

    /**
     * @param  array<int, mixed>|null  $actual
     * @param  array<int, mixed>  $esperado
     */
    private function mismosModificadores(?array $actual, array $esperado): bool
    {
        return \json_encode($actual ?? []) === \json_encode($esperado);
    }

    private function totalDetalle(float $precio, float $cantidad): float
    {
        return $precio * $cantidad;
    }

    private function netoDetalle(OrdenDetalle $detalle): float
    {
        return max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento);
    }

    private function recalcularOrden(Orden $orden): void
    {
        $orden->load('detalles');

        $detalles = $orden->detalles->where('estado', '!=', 'CANCELADO');
        $subtotal = $detalles->sum(fn (OrdenDetalle $detalle) => $this->netoDetalle($detalle));
        $impuestos = 0;
        $total = max(0, $subtotal + $impuestos - (float) $orden->descuento + (float) $orden->propina);

        $orden->update([
            'subtotal' => $subtotal,
            'impuestos' => $impuestos,
            'total' => $total,
            'saldo_pendiente' => max(0, $total - (float) $orden->pagos()->where('estado', 'REGISTRADO')->sum('total_pagado')),
        ]);
    }
}
