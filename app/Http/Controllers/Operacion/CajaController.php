<?php

namespace App\Http\Controllers\Operacion;

use App\Http\Controllers\Controller;
use App\Models\Caja;
use App\Models\Dispositivo;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\MovimientoCaja;
use App\Models\MovimientoSistema;
use App\Models\Notificacion;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Pago;
use App\Models\PagoDetalle;
use App\Models\Team;
use App\Models\TerminalCaja;
use App\Models\Ticket;
use App\Models\User;
use App\Services\InventarioService;
use App\Services\PrintAuditService;
use App\Support\CashTerminalResolver;
use App\Support\SafeRealtime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CajaController extends Controller
{
    private const TERMINAL_COOKIE = CashTerminalResolver::TERMINAL_COOKIE;

    public function __construct(
        private InventarioService $inventario,
        private CashTerminalResolver $terminalResolver,
    )
    {
    }

    public function index(Request $request, string $currentTeam): View
    {
        $team = $this->teamFromRoute($request);
        $terminal = $this->terminalCaja($request);
        $dispositivo = $terminal ? $this->dispositivoDesdeTerminal($request, $terminal) : null;
        $caja = $terminal ? $this->cajaAbiertaPorTerminal($terminal) : null;

        $ordenes = Orden::query()
            ->abiertas()
            ->whereIn('estado', [
                'ENVIADA',
                'EN_PREPARACION',
                'PARCIALMENTE_LISTA',
                'LISTA',
                'ENTREGADA',
                'CUENTA_SOLICITADA',
            ])
            ->with(['mesa.area', 'mesero', 'detalles.producto', 'pagos', 'tickets'])
            ->orderByRaw("CASE WHEN estado = 'CUENTA_SOLICITADA' THEN 0 ELSE 1 END")
            ->orderBy('cuenta_solicitada_at')
            ->orderBy('abierta_at')
            ->get();

        $movimientos = $caja
            ? $caja->movimientos()->with('metodoPago')->latest('id')->limit(8)->get()
            : collect();
        $cuentasImpresas = $ordenes->mapWithKeys(fn (Orden $orden) => [
            $orden->id => $this->cuentaImpresaVigente($orden),
        ]);
        $resumenCaja = $caja ? $this->resumenCorteCaja($caja) : $this->resumenCorteVacio();
        $resumenHistorialHoy = $this->resumenHistorialOrdenes(
            $this->queryOrdenesCobradas($request, now()->toDateString())
        );

        $ultimoCorte = null;
        if ($terminal) {
            $ultimoCorteQuery = Caja::query()
                ->with(['cajero', 'terminalCaja'])
                ->where('terminal_caja_id', $terminal->id)
                ->where('estado', 'CERRADA');

            if (! $request->user()->tieneRol('ADMINISTRADOR') && ! $request->user()->tieneRol('SUPERVISOR')) {
                $ultimoCorteQuery->where('cajero_id', $request->user()->id);
            }

            $ultimoCorte = $ultimoCorteQuery
                ->orderByDesc('cerrada_at')
                ->orderByDesc('id')
                ->first();
        }

        return view('caja.index', [
            'caja' => $caja,
            'ordenes' => $ordenes,
            'cuentasImpresas' => $cuentasImpresas,
            'metodosPago' => $this->metodosActivos(),
            'resumenHistorialHoy' => $resumenHistorialHoy,
            'movimientos' => $movimientos,
            'efectivoEsperado' => $caja ? $this->efectivoEsperado($caja) : 0,
            'resumenCaja' => $resumenCaja,
            'ultimoCorte' => $ultimoCorte,
            'dispositivo' => $dispositivo,
            'terminal' => $terminal,
            'terminalesCaja' => $this->terminalesActivas($team),
            'cajaDispositivo' => null,
        ]);
    }

    public function historialOrdenes(Request $request, string $currentTeam): View
    {
        $fecha = $this->fechaHistorial($request->query('fecha'));
        $buscar = trim((string) $request->query('buscar', ''));
        $tipo = strtoupper(trim((string) $request->query('tipo', 'TODOS')));
        $metodo = strtoupper(trim((string) $request->query('metodo', 'TODOS')));

        $query = $this->queryOrdenesCobradas($request, $fecha, $buscar, $tipo, $metodo);
        $resumen = $this->resumenHistorialOrdenes($query);

        $ordenesCobradas = (clone $query)
            ->with([
                'mesa.area',
                'mesero',
                'entrega',
                'detalles.producto',
                'pagos' => fn ($pagoQuery) => $pagoQuery
                    ->where('estado', 'REGISTRADO')
                    ->with(['cajero', 'detalles.metodoPago', 'tickets'])
                    ->orderBy('pagado_at'),
            ])
            ->withSum([
                'detalles as productos_cantidad' => fn ($detalleQuery) => $detalleQuery->where('estado', '!=', 'CANCELADO'),
            ], 'cantidad')
            ->orderByDesc('cerrada_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->appends([
                'fecha' => $fecha,
                'buscar' => $buscar,
                'tipo' => $tipo,
                'metodo' => $metodo,
            ]);

        return view('caja.partials.historial-ordenes', [
            'ordenesCobradas' => $ordenesCobradas,
            'resumen' => $resumen,
            'fecha' => $fecha,
            'buscar' => $buscar,
            'tipo' => $tipo,
            'metodo' => $metodo,
            'currentTeam' => $currentTeam,
        ]);
    }

    public function detalleOrdenCobrada(Request $request, string $currentTeam, Orden $orden): View
    {
        $this->autorizarOrdenHistorial($request, $orden);
        abort_unless($orden->estado === 'PAGADA', 404);

        $orden->load([
            'mesa.area',
            'mesero',
            'entrega',
            'detalles.producto',
            'pagos' => fn ($pagoQuery) => $pagoQuery
                ->where('estado', 'REGISTRADO')
                ->with(['cajero', 'detalles.metodoPago', 'tickets'])
                ->orderBy('pagado_at'),
        ]);

        return view('caja.partials.detalle-orden-cobrada', [
            'orden' => $orden,
            'currentTeam' => $currentTeam,
        ]);
    }

    public function vincularTerminal(Request $request, string $currentTeam): RedirectResponse
    {
        abort_unless($request->user()->tieneRol('ADMINISTRADOR'), 403);

        $data = $request->validate([
            'terminal_caja_id' => ['required', 'integer', 'exists:terminales_caja,id'],
            'admin_password' => ['required', 'string', 'max:160'],
        ]);

        if (! Hash::check((string) $data['admin_password'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'admin_password' => 'Contrasena administrativa incorrecta.',
            ]);
        }

        $team = $this->teamFromRoute($request);
        $terminal = TerminalCaja::query()
            ->whereKey($data['terminal_caja_id'])
            ->where('team_id', $team?->id)
            ->where('activa', true)
            ->firstOrFail();

        MovimientoSistema::query()->create([
            'user_id' => $request->user()->id,
            'accion' => 'VINCULAR_TERMINAL_CAJA',
            'modulo' => 'caja',
            'registro_tipo' => TerminalCaja::class,
            'registro_id' => $terminal->id,
            'datos_nuevos' => [
                'terminal' => $terminal->codigo,
                'navegador' => substr((string) $request->userAgent(), 0, 180),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'motivo' => 'Emparejamiento manual de navegador con terminal fisica de caja.',
        ]);

        return redirect()
            ->route('caja.index', ['current_team' => $currentTeam])
            ->withCookie(cookie(self::TERMINAL_COOKIE, $this->terminalCookieValue($terminal), 60 * 24 * 365, null, null, (bool) config('session.secure'), true, false, 'lax'))
            ->with('status', "Navegador vinculado a {$terminal->nombre}.");
    }

    public function abrir(Request $request, string $currentTeam): RedirectResponse
    {
        $data = $request->validate([
            'fondo_inicial' => ['required', 'numeric', 'min:0', 'max:999999'],
            'turno' => ['nullable', 'string', 'max:60'],
        ]);

        $repetida = DB::transaction(function () use ($request, $data): bool {
            $terminalActual = $this->terminalCajaOrFail($request);
            $terminal = TerminalCaja::query()
                ->whereKey($terminalActual->id)
                ->lockForUpdate()
                ->firstOrFail();

            $yaAbierta = $this->cajaAbiertaPorTerminal($terminal, true);

            if ($yaAbierta) {
                return true;
            }

            $dispositivo = $this->dispositivoDesdeTerminal($request, $terminal);

            $caja = Caja::query()->create([
                'cajero_id' => $request->user()->id,
                'dispositivo_id' => $dispositivo->id,
                'dispositivo_abierto_id' => $dispositivo->id,
                'terminal_caja_id' => $terminal->id,
                'terminal_abierta_id' => $terminal->id,
                'estado' => 'ABIERTA',
                'turno' => $data['turno'] ?? now()->format('Y-m-d H:i'),
                'fondo_inicial' => (float) $data['fondo_inicial'],
                'efectivo_esperado' => (float) $data['fondo_inicial'],
                'abierta_at' => now(),
            ]);

            MovimientoCaja::query()->create([
                'caja_id' => $caja->id,
                'user_id' => $request->user()->id,
                'tipo' => 'APERTURA',
                'monto' => (float) $data['fondo_inicial'],
                'concepto' => 'Apertura de caja',
            ]);

            $terminal->update(['caja_abierta_id' => $caja->id]);

            MovimientoSistema::query()->create([
                'user_id' => $request->user()->id,
                'accion' => 'ABRIR_CAJA',
                'modulo' => 'caja',
                'registro_tipo' => Caja::class,
                'registro_id' => $caja->id,
                'datos_nuevos' => [
                    'terminal' => $terminal->codigo,
                    'fondo_inicial' => (float) $data['fondo_inicial'],
                    'turno' => $data['turno'] ?? null,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'motivo' => 'Apertura de caja desde terminal registrada.',
            ]);

            return false;
        });

        return redirect()
            ->route('caja.index', ['current_team' => $currentTeam])
            ->with('status', $repetida ? 'Esta terminal ya tenia una caja abierta. Se recupero la caja existente.' : 'Caja abierta correctamente.');
    }

    public function cobrar(Request $request, string $currentTeam, Orden $orden): View|RedirectResponse
    {
        $data = $this->datosCobro($request, $orden);

        if (! $data['caja']) {
            return redirect()
                ->route('caja.index', ['current_team' => $currentTeam])
                ->withErrors(['caja' => 'Abre la caja antes de cobrar o registrar movimientos.']);
        }

        return view('caja.cobrar', $data);
    }

    public function cobrarModal(Request $request, string $currentTeam, Orden $orden): View
    {
        $data = $this->datosCobro($request, $orden);

        abort_unless($data['caja'], 422, 'Abre la caja antes de cobrar.');

        return view('caja.partials.cobrar-modal', $data + [
            'currentTeam' => $currentTeam,
        ]);
    }

    private function datosCobro(Request $request, Orden $orden): array
    {
        $this->requirePermission($request, 'CAJA.COBRAR');
        $terminal = $this->terminalCaja($request);
        $dispositivo = $terminal ? $this->dispositivoDesdeTerminal($request, $terminal) : null;
        $caja = $terminal ? $this->cajaAbiertaPorTerminal($terminal) : null;

        if (! $caja) {
            return [
                'caja' => null,
                'orden' => $orden,
                'metodosPago' => collect(),
                'detallesAgrupados' => collect(),
                'pagado' => 0,
                'dispositivo' => $dispositivo,
            ];
        }

        $orden->load(['mesa.area', 'mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'pagos.detalles.metodoPago', 'tickets']);
        $this->autorizarOrdenCobrable($orden);
        $this->autorizarCuentaImpresa($orden);

        $this->recalcularOrden($orden);
        $orden->refresh()->load(['mesa.area', 'mesero', 'detalles.producto', 'detalles.estacionPreparacion', 'pagos.detalles.metodoPago']);

        return [
            'caja' => $caja,
            'orden' => $orden,
            'metodosPago' => $this->metodosActivos(),
            'detallesAgrupados' => $this->agruparDetalles($orden->detalles),
            'pagado' => (float) $orden->pagos()->where('estado', 'REGISTRADO')->sum('total_pagado'),
            'dispositivo' => $dispositivo,
        ];
    }

    public function registrarPago(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->requirePermission($request, 'CAJA.COBRAR');
        $caja = $this->cajaAbiertaOrFail($request);

        $data = $request->validate([
            'request_uuid' => ['required', 'uuid'],
            'descuento' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'propina' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'pagos' => ['required', 'array', 'min:1'],
            'pagos.*.metodo_pago_id' => ['nullable', 'integer', 'exists:metodos_pago,id'],
            'pagos.*.monto' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'pagos.*.recibido' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'pagos.*.referencia' => ['nullable', 'string', 'max:120'],
            'pagos.*.autorizacion' => ['nullable', 'string', 'max:120'],
            'supervisor_email' => ['nullable', 'string', 'max:160'],
            'supervisor_pin' => ['nullable', 'string', 'max:160'],
        ]);

        $resultado = DB::transaction(function () use ($request, $orden, $caja, $data): array {
            $cajaBloqueada = $this->bloquearCajaAbierta($caja);

            $pagoExistente = Pago::query()
                ->where('request_uuid', $data['request_uuid'])
                ->with('detalles.metodoPago')
                ->lockForUpdate()
                ->first();

            if ($pagoExistente) {
                if ((int) $pagoExistente->orden_id !== (int) $orden->id) {
                    throw ValidationException::withMessages([
                        'request_uuid' => 'Esta clave de operacion ya fue usada en otra orden.',
                    ]);
                }

                return ['pago' => $pagoExistente, 'repetida' => true];
            }

            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with(['mesa', 'detalles.producto', 'pagos', 'pagos.detalles', 'tickets'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->autorizarOrdenCobrable($ordenBloqueada);
            $this->autorizarCuentaImpresa($ordenBloqueada);
            $this->recalcularOrden($ordenBloqueada);
            $ordenBloqueada->refresh()->load(['mesa', 'detalles.producto', 'pagos', 'tickets']);
            $this->autorizarCuentaImpresa($ordenBloqueada);

            $subtotal = $this->subtotalOrden($ordenBloqueada);
            $descuento = (float) ($data['descuento'] ?? $ordenBloqueada->descuento ?? 0);
            $propina = (float) ($data['propina'] ?? $ordenBloqueada->propina ?? 0);

            if ((bool) ($ordenBloqueada->cuenta_bloqueada ?? false) && abs($descuento - (float) $ordenBloqueada->descuento) >= 0.01) {
                throw ValidationException::withMessages([
                    'descuento' => 'Esta cuenta está bloqueada porque el ticket ya fue impreso. Para modificarla, primero debe reabrirla un administrador.',
                ]);
            }

            $total = max(0, $subtotal - $descuento + $propina);
            $pagadoAntes = (float) $ordenBloqueada->pagos()->where('estado', 'REGISTRADO')->sum('total_pagado');
            $saldoAntes = max(0, $total - $pagadoAntes);

            if ($saldoAntes <= 0.009) {
                throw ValidationException::withMessages([
                    'pagos' => 'Esta orden ya no tiene saldo pendiente.',
                ]);
            }

            $lineasPago = collect($data['pagos'])
                ->filter(fn (array $linea) => (float) ($linea['monto'] ?? 0) > 0 && filled($linea['metodo_pago_id'] ?? null))
                ->values();

            if ($lineasPago->isEmpty()) {
                throw ValidationException::withMessages([
                    'pagos' => 'Agrega al menos un metodo de pago con importe.',
                ]);
            }

            $metodos = MetodoPago::query()
                ->whereIn('id', $lineasPago->pluck('metodo_pago_id')->all())
                ->where('activo', true)
                ->get()
                ->keyBy('id');
            $requiereSupervisor = $subtotal > 0 && ($descuento / max(1, $subtotal)) > 0.15;
            $requiereSupervisor = $requiereSupervisor || $lineasPago->contains(function (array $linea) use ($metodos): bool {
                return strtoupper((string) $metodos->get((int) ($linea['metodo_pago_id'] ?? 0))?->codigo) === 'CORTESIA';
            });
            $supervisorId = $requiereSupervisor
                ? $this->autorizarSupervisor($request, 'descuentos altos o cortesias', 'DESCUENTOS.AUTORIZAR')
                : null;

            $totalAplicado = round($lineasPago->sum(fn (array $linea) => (float) $linea['monto']), 2);

            if ($totalAplicado > $saldoAntes + 0.01) {
                throw ValidationException::withMessages([
                    'pagos' => 'El importe aplicado no puede ser mayor al saldo. Usa recibido para calcular cambio.',
                ]);
            }

            foreach ($lineasPago as $linea) {
                $metodo = $metodos->get((int) $linea['metodo_pago_id']);
                $monto = (float) ($linea['monto'] ?? 0);
                $recibido = filled($linea['recibido'] ?? null)
                    ? (float) $linea['recibido']
                    : $monto;

                if (! $metodo) {
                    throw ValidationException::withMessages([
                        'pagos' => 'Uno de los metodos de pago no esta activo.',
                    ]);
                }

                if ($metodo->requiere_referencia && blank($linea['referencia'] ?? null)) {
                    throw ValidationException::withMessages([
                        'pagos' => "El metodo {$metodo->nombre} requiere referencia.",
                    ]);
                }

                if ($recibido + 0.01 < $monto) {
                    throw ValidationException::withMessages([
                        'pagos' => 'El dinero recibido no puede ser menor al total a cobrar.',
                    ]);
                }
            }

            $cambio = $lineasPago->sum(function (array $linea): float {
                $monto = (float) ($linea['monto'] ?? 0);
                $recibido = filled($linea['recibido'] ?? null)
                    ? (float) $linea['recibido']
                    : $monto;

                return max(0, $recibido - $monto);
            });

            $pago = Pago::query()->create([
                'orden_id' => $ordenBloqueada->id,
                'caja_id' => $cajaBloqueada->id,
                'cajero_id' => $request->user()->id,
                'folio' => $this->folioPago(),
                'request_uuid' => $data['request_uuid'],
                'estado' => 'REGISTRADO',
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'propina' => $propina,
                'total_pagado' => $totalAplicado,
                'cambio' => $cambio,
                'autorizado_por_id' => $supervisorId,
                'pagado_at' => now(),
            ]);

            foreach ($lineasPago as $linea) {
                $monto = (float) $linea['monto'];
                $recibido = filled($linea['recibido'] ?? null)
                    ? (float) $linea['recibido']
                    : $monto;

                $detallePago = $pago->detalles()->create([
                    'metodo_pago_id' => (int) $linea['metodo_pago_id'],
                    'monto' => $monto,
                    'recibido' => $recibido,
                    'cambio' => max(0, $recibido - $monto),
                    'referencia' => $linea['referencia'] ?? null,
                    'autorizacion' => $linea['autorizacion'] ?? null,
                ]);

                MovimientoCaja::query()->create([
                    'caja_id' => $cajaBloqueada->id,
                    'pago_id' => $pago->id,
                    'orden_id' => $ordenBloqueada->id,
                    'user_id' => $request->user()->id,
                    'metodo_pago_id' => $detallePago->metodo_pago_id,
                    'tipo' => 'VENTA',
                    'monto' => $monto,
                    'concepto' => "Pago {$pago->folio} de orden {$ordenBloqueada->folio}",
                    'referencia' => $detallePago->referencia,
                ]);
            }

            $saldoNuevo = max(0, $total - $pagadoAntes - $totalAplicado);
            $estadoNuevo = $saldoNuevo <= 0.009 ? 'PAGADA' : 'CUENTA_SOLICITADA';

            $ordenBloqueada->update([
                'cajero_id' => $request->user()->id,
                'estado' => $estadoNuevo,
                'subtotal' => $subtotal,
                'impuestos' => 0,
                'descuento' => $descuento,
                'propina' => $propina,
                'total' => $total,
                'saldo_pendiente' => $saldoNuevo,
                'cerrada_at' => $estadoNuevo === 'PAGADA' ? now() : null,
            ]);

            if ($estadoNuevo === 'PAGADA') {
                if ($ordenBloqueada->mesa_id) {
                    Mesa::query()
                        ->whereKey($ordenBloqueada->mesa_id)
                        ->update([
                            'estado' => 'DISPONIBLE',
                            'mesero_id' => null,
                            'abierta_at' => null,
                        ]);
                }
            }

            $referenciaOrden = $ordenBloqueada->referenciaOperacion();

            Notificacion::query()->create([
                'user_id' => $ordenBloqueada->mesero_id,
                'orden_id' => $ordenBloqueada->id,
                'tipo' => 'PAGO_REALIZADO',
                'titulo' => 'Pago registrado',
                'mensaje' => "{$referenciaOrden} tiene un pago por $".number_format($totalAplicado, 2),
                'metadata' => ['pago_id' => $pago->id],
            ]);

            $ordenBloqueada->refresh()->load(['mesa', 'mesero', 'detalles.producto']);
            $pago->load('detalles.metodoPago');

            Ticket::query()->create([
                'orden_id' => $ordenBloqueada->id,
                'pago_id' => $pago->id,
                'folio' => $this->folioTicket(),
                'tipo' => 'ORIGINAL',
                'contenido' => $this->contenidoTicket($ordenBloqueada, $pago),
                'total' => (float) $pago->total_pagado,
                'impreso_por_id' => $request->user()->id,
                'impreso_at' => now(),
                'observaciones' => 'Ticket original generado al cobrar.',
            ]);

            return ['pago' => $pago, 'repetida' => false];
        });

        /** @var Pago $pago */
        $pago = $resultado['pago'];
        $this->notifyRealtimeForOrder($orden, $resultado['repetida'] ? 'pago_repetido' : 'pago_registrado');

        return redirect()
            ->route('caja.index', ['current_team' => $currentTeam])
            ->with('status', ($resultado['repetida'] ? 'Pago ya registrado anteriormente.' : 'Pago registrado.').' Cambio a entregar: $'.number_format((float) $pago->cambio, 2));
    }

    public function movimiento(Request $request, string $currentTeam): RedirectResponse
    {
        $caja = $this->cajaAbiertaOrFail($request);

        $data = $request->validate([
            'request_uuid' => ['required', 'uuid'],
            'tipo' => ['required', 'in:ENTRADA,SALIDA,GASTO'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'concepto' => ['required', 'string', 'max:160'],
            'metodo_pago_id' => ['nullable', 'integer', 'exists:metodos_pago,id'],
            'referencia' => ['nullable', 'string', 'max:120'],
            'supervisor_email' => ['nullable', 'string', 'max:160'],
            'supervisor_pin' => ['nullable', 'string', 'max:160'],
        ]);

        $supervisorId = null;

        if (in_array($data['tipo'], ['SALIDA', 'GASTO'], true)) {
            $supervisorId = $this->autorizarSupervisor($request, 'salidas de efectivo', 'CAJA.MOVIMIENTOS_AUTORIZAR');
        }

        $repetida = DB::transaction(function () use ($request, $caja, $data, $supervisorId): bool {
            $cajaBloqueada = $this->bloquearCajaAbierta($caja);

            $movimientoExistente = MovimientoCaja::query()
                ->where('request_uuid', $data['request_uuid'])
                ->lockForUpdate()
                ->first();

            if ($movimientoExistente) {
                if ((int) $movimientoExistente->caja_id !== (int) $cajaBloqueada->id) {
                    throw ValidationException::withMessages([
                        'request_uuid' => 'Esta clave de operacion ya fue usada en otra caja.',
                    ]);
                }

                return true;
            }

            MovimientoCaja::query()->create([
                'request_uuid' => $data['request_uuid'],
                'caja_id' => $cajaBloqueada->id,
                'user_id' => $request->user()->id,
                'autorizado_por_id' => $supervisorId,
                'metodo_pago_id' => $data['metodo_pago_id'] ?? null,
                'tipo' => $data['tipo'],
                'monto' => (float) $data['monto'],
                'concepto' => $data['concepto'],
                'referencia' => $data['referencia'] ?? null,
            ]);

            $cajaBloqueada->update(['efectivo_esperado' => $this->efectivoEsperado($cajaBloqueada->fresh())]);

            return false;
        });

        return redirect()
            ->route('caja.index', ['current_team' => $currentTeam])
            ->with('status', $repetida ? 'Movimiento ya registrado anteriormente.' : 'Movimiento registrado.');
    }

    public function cerrar(Request $request, string $currentTeam, Caja $caja): RedirectResponse
    {
        abort_unless($caja->cajero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);

        $data = $request->validate([
            'efectivo_contado' => ['required', 'numeric', 'min:0', 'max:999999'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $caja, $data): void {
            $cajaBloqueada = Caja::query()->with('cajero')->whereKey($caja->id)->lockForUpdate()->firstOrFail();
            $terminal = $cajaBloqueada->terminal_caja_id
                ? TerminalCaja::query()->whereKey($cajaBloqueada->terminal_caja_id)->lockForUpdate()->first()
                : null;

            if ($cajaBloqueada->cajero_id !== $request->user()->id && ! $request->user()->tieneRol('ADMINISTRADOR')) {
                abort(403);
            }

            if ($cajaBloqueada->estado !== 'ABIERTA') {
                throw ValidationException::withMessages([
                    'caja' => 'Esta caja ya esta cerrada.',
                ]);
            }

            $cuentasPendientes = $this->cuentasPendientesDelTurno($cajaBloqueada);
            $cuentasSinTicket = $cuentasPendientes->filter(function (Orden $orden): bool {
                return (bool) $orden->mesa_id && ! $this->cuentaImpresaVigente($orden);
            });

            if ($cuentasSinTicket->isNotEmpty()) {
                $referencias = $cuentasSinTicket
                    ->take(5)
                    ->map(fn (Orden $orden): string => $orden->referenciaOperacion())
                    ->implode(', ');

                throw ValidationException::withMessages([
                    'caja' => 'No puedes cerrar caja: hay '.$cuentasSinTicket->count().' cuenta(s) del turno sin ticket impreso. Imprime el ticket antes de cerrar caja: '.$referencias.'.',
                ]);
            }

            if ($cuentasPendientes->isNotEmpty()) {
                $referencias = $cuentasPendientes
                    ->take(5)
                    ->map(fn (Orden $orden): string => $orden->referenciaOperacion())
                    ->implode(', ');

                throw ValidationException::withMessages([
                    'caja' => 'No puedes cerrar caja: hay '.$cuentasPendientes->count().' cuenta(s) del turno sin cobrar. Cobra o cancela primero: '.$referencias.'.',
                ]);
            }

            $esperado = $this->efectivoEsperado($cajaBloqueada);
            $contado = (float) $data['efectivo_contado'];
            $diferencia = round($contado - $esperado, 2);
            $cierreAdministrativo = $cajaBloqueada->cajero_id !== $request->user()->id;
            $observaciones = $data['observaciones'] ?? null;

            if (abs($diferencia) >= 0.01 && blank($data['observaciones'] ?? null)) {
                throw ValidationException::withMessages([
                    'observaciones' => 'Escribe una observacion cuando hay diferencia de caja.',
                ]);
            }

            if ($cierreAdministrativo) {
                $observaciones = trim((string) $observaciones);
                $observaciones = trim('Cierre administrativo por '.$request->user()->name.' de caja abierta por '.($cajaBloqueada->cajero?->name ?? 'otro usuario').'. '.$observaciones);
            }

            $cajaBloqueada->update([
                'estado' => 'CERRADA',
                'dispositivo_abierto_id' => null,
                'terminal_abierta_id' => null,
                'efectivo_esperado' => $esperado,
                'efectivo_contado' => $contado,
                'diferencia' => $diferencia,
                'cerrada_at' => now(),
                'observaciones' => $observaciones,
            ]);

            MovimientoCaja::query()->create([
                'caja_id' => $cajaBloqueada->id,
                'user_id' => $request->user()->id,
                'tipo' => 'CORTE',
                'monto' => $contado,
                'concepto' => $cierreAdministrativo ? 'Cierre administrativo de caja' : 'Cierre de caja',
            ]);

            if ($terminal && (int) $terminal->caja_abierta_id === (int) $cajaBloqueada->id) {
                $terminal->update(['caja_abierta_id' => null]);
            }

            MovimientoSistema::query()->create([
                'user_id' => $request->user()->id,
                'accion' => $cierreAdministrativo ? 'CERRAR_CAJA_ADMINISTRATIVO' : 'CERRAR_CAJA',
                'modulo' => 'caja',
                'registro_tipo' => Caja::class,
                'registro_id' => $cajaBloqueada->id,
                'datos_nuevos' => [
                    'terminal' => $terminal?->codigo,
                    'efectivo_contado' => $contado,
                    'diferencia' => $diferencia,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'motivo' => $cierreAdministrativo ? 'Cierre o recuperacion administrativa de caja.' : 'Cierre normal de caja.',
            ]);
        });

        return redirect()
            ->route('caja.corte.ticket', [
                'current_team' => $currentTeam,
                'caja' => $caja,
                'autoprint' => 1,
                'cerrada' => 1,
            ])
            ->with('status', 'Caja cerrada correctamente. Corte listo para imprimir.');
    }

    public function cancelarPago(Request $request, string $currentTeam, Pago $pago): RedirectResponse
    {
        $this->autorizarPagoHistorial($request, $pago);
        $caja = $this->cajaAbiertaOrFail($request);
        $data = $request->validate([
            'motivo' => ['required', 'string', 'max:255'],
            'supervisor_email' => ['nullable', 'string', 'max:160'],
            'supervisor_pin' => ['nullable', 'string', 'max:160'],
        ]);
        $supervisorId = $this->autorizarSupervisor($request, 'cancelacion de pago', 'PAGOS.CANCELAR');

        DB::transaction(function () use ($request, $pago, $caja, $data, $supervisorId): void {
            $pagoBloqueado = Pago::query()
                ->whereKey($pago->id)
                ->with(['detalles.metodoPago', 'orden.mesa', 'orden.detalles.producto'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($pagoBloqueado->estado !== 'REGISTRADO') {
                throw ValidationException::withMessages([
                    'pago' => 'Este pago ya fue cancelado.',
                ]);
            }

            $pagoBloqueado->update([
                'estado' => 'CANCELADO',
                'cancelado_por_id' => $request->user()->id,
                'autorizado_por_id' => $supervisorId,
                'motivo_cancelacion' => $data['motivo'],
                'cancelado_at' => now(),
            ]);

            foreach ($pagoBloqueado->detalles as $detallePago) {
                MovimientoCaja::query()->create([
                    'caja_id' => $caja->id,
                    'pago_id' => $pagoBloqueado->id,
                    'orden_id' => $pagoBloqueado->orden_id,
                    'user_id' => $request->user()->id,
                    'autorizado_por_id' => $supervisorId,
                    'metodo_pago_id' => $detallePago->metodo_pago_id,
                    'tipo' => 'DEVOLUCION',
                    'monto' => (float) $detallePago->monto,
                    'concepto' => "Cancelacion de pago {$pagoBloqueado->folio}",
                    'referencia' => $data['motivo'],
                ]);
            }

            $orden = $pagoBloqueado->orden;
            $this->recalcularOrden($orden);
            $orden->refresh();

            if (! in_array($orden->estado, ['CANCELADA'], true)) {
                $orden->update([
                    'estado' => $orden->saldo_pendiente > 0 ? 'CUENTA_SOLICITADA' : 'PAGADA',
                    'cerrada_at' => $orden->saldo_pendiente > 0 ? null : $orden->cerrada_at,
                ]);
            }

            if ($orden->mesa_id && $orden->saldo_pendiente > 0) {
                Mesa::query()
                    ->whereKey($orden->mesa_id)
                    ->update([
                        'estado' => 'OCUPADA',
                        'mesero_id' => $orden->mesero_id,
                        'abierta_at' => $orden->abierta_at,
                    ]);
            }

            Ticket::query()->create([
                'orden_id' => $orden->id,
                'pago_id' => $pagoBloqueado->id,
                'folio' => $this->folioTicket(),
                'tipo' => 'CANCELACION',
                'contenido' => $this->contenidoTicket($orden->fresh(['mesa', 'mesero', 'detalles.producto']), $pagoBloqueado),
                'total' => (float) $pagoBloqueado->total_pagado,
                'impreso_por_id' => $request->user()->id,
                'impreso_at' => now(),
                'observaciones' => 'CANCELACION: '.$data['motivo'],
            ]);

            $caja->update(['efectivo_esperado' => $this->efectivoEsperado($caja->fresh())]);
        });

        /** @var Orden $ordenPago */
        $ordenPago = $pago->orden()->firstOrFail();
        $this->notifyRealtimeForOrder($ordenPago, 'pago_cancelado');

        return redirect()
            ->route('caja.index', ['current_team' => $currentTeam])
            ->with('status', 'Pago cancelado y devolucion registrada.');
    }

    public function devolucionPago(Request $request, string $currentTeam, Pago $pago): RedirectResponse
    {
        $this->autorizarPagoHistorial($request, $pago);
        $caja = $this->cajaAbiertaOrFail($request);
        $data = $request->validate([
            'request_uuid' => ['required', 'uuid'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'motivo' => ['required', 'string', 'max:255'],
            'supervisor_email' => ['nullable', 'string', 'max:160'],
            'supervisor_pin' => ['nullable', 'string', 'max:160'],
        ]);
        $supervisorId = $this->autorizarSupervisor($request, 'devolucion', 'PAGOS.DEVOLVER');

        $repetida = DB::transaction(function () use ($request, $pago, $caja, $data, $supervisorId): bool {
            $cajaBloqueada = $this->bloquearCajaAbierta($caja);

            $pagoBloqueado = Pago::query()
                ->whereKey($pago->id)
                ->with(['orden.mesa', 'orden.detalles.producto', 'detalles.metodoPago'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($pagoBloqueado->estado !== 'REGISTRADO') {
                throw ValidationException::withMessages([
                    'pago' => 'Solo puedes devolver pagos registrados.',
                ]);
            }

            $devolucionExistente = MovimientoCaja::query()
                ->where('request_uuid', $data['request_uuid'])
                ->lockForUpdate()
                ->first();

            if ($devolucionExistente) {
                if (
                    $devolucionExistente->tipo !== 'DEVOLUCION'
                    || (int) $devolucionExistente->pago_id !== (int) $pagoBloqueado->id
                ) {
                    throw ValidationException::withMessages([
                        'request_uuid' => 'Esta clave de operacion ya fue usada en otra operacion.',
                    ]);
                }

                return true;
            }

            $devueltoAntes = (float) MovimientoCaja::query()
                ->where('pago_id', $pagoBloqueado->id)
                ->where('tipo', 'DEVOLUCION')
                ->sum('monto');
            $monto = round((float) $data['monto'], 2);
            $saldoDevolvible = round((float) $pagoBloqueado->total_pagado - $devueltoAntes, 2);

            if ($saldoDevolvible <= 0.009) {
                throw ValidationException::withMessages([
                    'monto' => 'Este pago ya fue devuelto por completo.',
                ]);
            }

            if ($monto > $saldoDevolvible + 0.01) {
                throw ValidationException::withMessages([
                    'monto' => 'La devolucion no puede superar el saldo devolvible del pago.',
                ]);
            }

            MovimientoCaja::query()->create([
                'request_uuid' => $data['request_uuid'],
                'caja_id' => $cajaBloqueada->id,
                'pago_id' => $pagoBloqueado->id,
                'orden_id' => $pagoBloqueado->orden_id,
                'user_id' => $request->user()->id,
                'autorizado_por_id' => $supervisorId,
                'tipo' => 'DEVOLUCION',
                'monto' => $monto,
                'concepto' => "Devolucion de pago {$pagoBloqueado->folio}",
                'referencia' => $data['motivo'],
            ]);

            $pagoBloqueado->update([
                'autorizado_por_id' => $supervisorId,
                'motivo_devolucion' => $data['motivo'],
            ]);

            Ticket::query()->create([
                'orden_id' => $pagoBloqueado->orden_id,
                'pago_id' => $pagoBloqueado->id,
                'folio' => $this->folioTicket(),
                'tipo' => 'CANCELACION',
                'contenido' => $this->contenidoTicket($pagoBloqueado->orden, $pagoBloqueado),
                'total' => $monto,
                'impreso_por_id' => $request->user()->id,
                'impreso_at' => now(),
                'observaciones' => 'DEVOLUCION: '.$data['motivo'],
            ]);

            $cajaBloqueada->update(['efectivo_esperado' => $this->efectivoEsperado($cajaBloqueada->fresh())]);

            return false;
        });

        return redirect()
            ->route('caja.index', ['current_team' => $currentTeam])
            ->with('status', $repetida ? 'Devolucion ya registrada anteriormente.' : 'Devolucion registrada.');
    }

    public function reimprimirTicket(Request $request, string $currentTeam, Ticket $ticket): RedirectResponse
    {
        $this->requirePermission($request, 'TICKETS.REIMPRIMIR');
        $this->autorizarTicketHistorial($request, $ticket);
        $nuevoTicket = $this->duplicarTicket($request, $ticket, 'REIMPRESION');

        return redirect()
            ->route('caja.ticket', ['current_team' => $currentTeam, 'ticket' => $nuevoTicket, 'autoprint' => 1])
            ->with('status', 'Reimpresion generada.');
    }

    public function copiarTicket(Request $request, string $currentTeam, Ticket $ticket): RedirectResponse
    {
        $this->requirePermission($request, 'TICKETS.REIMPRIMIR');
        $this->autorizarTicketHistorial($request, $ticket);
        $nuevoTicket = $this->duplicarTicket($request, $ticket, 'COPIA IDENTIFICADA');

        return redirect()
            ->route('caja.ticket', ['current_team' => $currentTeam, 'ticket' => $nuevoTicket, 'autoprint' => 1])
            ->with('status', 'Copia identificada generada.');
    }

    public function ticket(Request $request, string $currentTeam, Ticket $ticket): View
    {
        $this->autorizarTicketHistorial($request, $ticket);
        $ticket->load(['orden.mesa', 'orden.mesero', 'pago.detalles.metodoPago']);

        if ($request->boolean('autoprint')) {
            app(PrintAuditService::class)->recordBrowserPrintRequest($request, $ticket, 'CAJA_TICKET');
        }

        return view('caja.ticket', ['ticket' => $ticket]);
    }

    public function corteTicket(Request $request, string $currentTeam, Caja $caja): View
    {
        $caja->load(['cajero', 'terminalCaja']);
        $team = $this->teamFromRoute($request);

        if ($caja->terminal_caja_id !== null) {
            abort_unless(
                $team && (int) data_get($caja->terminalCaja, 'team_id') === (int) $team->id,
                404
            );
        }

        $puedeImprimir = $caja->cajero_id === $request->user()->id
            || $request->user()->tieneRol('SUPERVISOR')
            || $request->user()->tieneRol('ADMINISTRADOR');

        abort_unless($puedeImprimir, 403);

        $resumen = $this->resumenCorteCaja($caja);
        $movimientos = $caja->movimientos()
            ->with('metodoPago')
            ->orderBy('id')
            ->get();

        return view('caja.corte', [
            'caja' => $caja,
            'resumen' => $resumen,
            'movimientos' => $movimientos,
            'currentTeam' => $currentTeam,
            'autoprint' => $request->boolean('autoprint', true),
        ]);
    }

    private function notifyRealtimeForOrder(Orden $orden, string $motivo): void
    {
        $orden->refresh();
        SafeRealtime::order((int) $orden->id, $motivo);

        $tipo = strtoupper((string) $orden->tipo_servicio);
        if (in_array($tipo, ['SERVICIO_A_DOMICILIO', 'RECOGER_EN_SUCURSAL'], true)) {
            SafeRealtime::topic('takeout', $motivo);
            return;
        }

        if ($orden->mesa_id || $tipo === 'COMER_EN_RESTAURANTE') {
            SafeRealtime::topic('mesas', $motivo);
        }
    }

    private function cajaAbiertaPorTerminal(TerminalCaja $terminal, bool $lock = false): ?Caja
    {
        return $this->terminalResolver->cajaAbiertaPorTerminal($terminal, $lock);
    }

    private function cajaAbiertaOrFail(Request $request): Caja
    {
        $terminal = $this->terminalCajaOrFail($request);
        $caja = $this->cajaAbiertaPorTerminal($terminal);

        if (! $caja) {
            throw ValidationException::withMessages([
                'caja' => 'Abre caja en esta terminal antes de cobrar o mover efectivo.',
            ]);
        }

        return $caja;
    }

    private function bloquearCajaAbierta(Caja $caja): Caja
    {
        $cajaBloqueada = Caja::query()
            ->whereKey($caja->id)
            ->where('estado', 'ABIERTA')
            ->lockForUpdate()
            ->first();

        if (! $cajaBloqueada) {
            throw ValidationException::withMessages([
                'caja' => 'La caja ya no esta abierta para esta operacion.',
            ]);
        }

        return $cajaBloqueada;
    }

    /**
     * @return Builder<Orden>
     */
    private function queryOrdenesCobradas(
        Request $request,
        string $fecha,
        string $buscar = '',
        string $tipo = 'TODOS',
        string $metodo = 'TODOS'
    ): Builder {
        $team = $this->teamFromRoute($request);

        $query = Orden::query()
            ->where('estado', 'PAGADA')
            ->whereDate('cerrada_at', $fecha)
            ->whereHas('pagos', fn (Builder $pagoQuery) => $pagoQuery->where('estado', 'REGISTRADO'));

        if ($team) {
            $query->whereHas('pagos', function (Builder $pagoQuery) use ($team): void {
                $pagoQuery
                    ->where('estado', 'REGISTRADO')
                    ->whereHas('caja', function (Builder $cajaQuery) use ($team): void {
                        $cajaQuery->where(function (Builder $scope) use ($team): void {
                            $scope
                                ->whereNull('terminal_caja_id')
                                ->orWhereHas('terminalCaja', fn (Builder $terminalQuery) => $terminalQuery->where('team_id', $team->id));
                        });
                    });
            });
        }

        if ($buscar !== '') {
            $like = '%'.$buscar.'%';
            $mesaBuscar = preg_replace('/^mesa\s*/i', '', $buscar) ?: $buscar;
            $mesaLike = '%'.$mesaBuscar.'%';

            $query->where(function (Builder $searchQuery) use ($like, $mesaLike): void {
                $searchQuery
                    ->where('folio', 'like', $like)
                    ->orWhere('cliente_nombre', 'like', $like)
                    ->orWhere('cliente_telefono', 'like', $like)
                    ->orWhereHas('mesa', fn (Builder $mesaQuery) => $mesaQuery->where('numero', 'like', $mesaLike))
                    ->orWhereHas('pagos', fn (Builder $pagoQuery) => $pagoQuery
                        ->where('estado', 'REGISTRADO')
                        ->where('folio', 'like', $like));
            });
        }

        match ($tipo) {
            'MESA' => $query->whereNotNull('mesa_id'),
            'SERVICIO_RAPIDO' => $query->whereNull('mesa_id')->where('tipo_servicio', 'PARA_LLEVAR'),
            'ORDEN_PARA_LLEVAR' => $query->whereNull('mesa_id')->whereIn('tipo_servicio', ['SERVICIO_A_DOMICILIO', 'RECOGER_EN_SUCURSAL']),
            'CUENTA_SIN_MESA' => $query->whereNull('mesa_id')->where('tipo_servicio', 'COMER_EN_RESTAURANTE'),
            default => null,
        };

        if (in_array($metodo, ['EFECTIVO', 'TARJETA', 'TRANSFERENCIA'], true)) {
            $query->whereHas('pagos', fn (Builder $pagoQuery) => $pagoQuery
                ->where('estado', 'REGISTRADO')
                ->whereHas('detalles.metodoPago', fn (Builder $metodoQuery) => $metodoQuery->where('codigo', $metodo)));
        } elseif ($metodo === 'MIXTO') {
            $query->where(function (Builder $metodoQuery): void {
                $metodoQuery
                    ->whereRaw("(SELECT COUNT(DISTINCT pd.metodo_pago_id) FROM pago_detalles pd INNER JOIN pagos p_hist ON p_hist.id = pd.pago_id WHERE p_hist.orden_id = ordenes.id AND p_hist.estado = 'REGISTRADO') > 1")
                    ->orWhereHas('pagos', fn (Builder $pagoQuery) => $pagoQuery
                        ->where('estado', 'REGISTRADO')
                        ->whereHas('detalles.metodoPago', fn (Builder $metodoPagoQuery) => $metodoPagoQuery->where('codigo', 'PAGO_MIXTO')));
            });
        }

        return $query;
    }

    /**
     * @param Builder<Orden> $query
     * @return array{ordenes:int,total_cobrado:float,efectivo:float,otros:float}
     */
    private function resumenHistorialOrdenes(Builder $query): array
    {
        $ordenIds = (clone $query)->select('ordenes.id');

        $pagosBase = PagoDetalle::query()
            ->join('pagos', 'pagos.id', '=', 'pago_detalles.pago_id')
            ->join('metodos_pago', 'metodos_pago.id', '=', 'pago_detalles.metodo_pago_id')
            ->where('pagos.estado', 'REGISTRADO')
            ->whereIn('pagos.orden_id', $ordenIds);

        $totalCobrado = round((float) (clone $pagosBase)->sum('pago_detalles.monto'), 2);
        $efectivo = round((float) (clone $pagosBase)
            ->where('metodos_pago.codigo', 'EFECTIVO')
            ->sum('pago_detalles.monto'), 2);

        return [
            'ordenes' => (clone $query)->count(),
            'total_cobrado' => $totalCobrado,
            'efectivo' => $efectivo,
            'otros' => round(max(0, $totalCobrado - $efectivo), 2),
        ];
    }

    private function fechaHistorial(mixed $value): string
    {
        $fecha = is_string($value) ? trim($value) : '';

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return now()->toDateString();
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $fecha, (string) config('app.timezone'))->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }

    private function autorizarPagoHistorial(Request $request, Pago $pago): void
    {
        $orden = $pago->orden()->first();
        abort_unless($orden instanceof Orden, 404);
        $this->autorizarOrdenHistorial($request, $orden);
    }

    private function autorizarTicketHistorial(Request $request, Ticket $ticket): void
    {
        $orden = $ticket->orden()->first();
        abort_unless($orden instanceof Orden, 404);
        $this->autorizarOrdenHistorial($request, $orden);
    }

    private function autorizarOrdenHistorial(Request $request, Orden $orden): void
    {
        $team = $this->teamFromRoute($request);

        if (! $team) {
            abort(404);
        }

        $pertenece = $orden->pagos()
            ->where('estado', 'REGISTRADO')
            ->whereHas('caja', function (Builder $cajaQuery) use ($team): void {
                $cajaQuery->where(function (Builder $scope) use ($team): void {
                    $scope
                        ->whereNull('terminal_caja_id')
                        ->orWhereHas('terminalCaja', fn (Builder $terminalQuery) => $terminalQuery->where('team_id', $team->id));
                });
            })
            ->exists();

        abort_unless($pertenece, 404);
    }

    private function terminalCaja(Request $request): ?TerminalCaja
    {
        return $this->terminalResolver->terminalCaja($request);
    }

    private function terminalCajaOrFail(Request $request): TerminalCaja
    {
        $terminal = $this->terminalCaja($request);

        if (! $terminal) {
            throw ValidationException::withMessages([
                'terminal' => 'Este navegador no esta vinculado a una terminal de caja.',
            ]);
        }

        return $terminal;
    }

    private function dispositivoDesdeTerminal(Request $request, TerminalCaja $terminal): Dispositivo
    {
        return $this->terminalResolver->dispositivoDesdeTerminal($request, $terminal);
    }

    private function terminalCookieValue(TerminalCaja $terminal): string
    {
        return $this->terminalResolver->terminalCookieValue($terminal);
    }

    private function terminalesActivas(?Team $team): Collection
    {
        return $this->terminalResolver->terminalesActivas($team);
    }

    private function teamFromRoute(Request $request): ?Team
    {
        return $this->terminalResolver->teamFromRoute($request);
    }

    private function requirePermission(Request $request, string $permission): void
    {
        abort_unless(
            $request->user()?->tienePermiso($permission),
            403,
            'No tienes permiso para realizar esta accion.'
        );
    }

    private function autorizarSupervisor(Request $request, string $accion, string $permiso): int
    {
        $email = trim((string) $request->input('supervisor_email'));
        $pin = (string) $request->input('supervisor_pin');
        $team = $this->teamFromRoute($request);
        $rateKey = 'supervisor-sensitive-action:'.sha1(mb_strtolower(($team?->slug ?? 'sin-equipo').'|'.$email).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'supervisor_pin' => 'Demasiados intentos. Espera un minuto antes de volver a autorizar.',
            ]);
        }

        if ($request->user()->tieneRol('ADMINISTRADOR') || $request->user()->tieneRol('SUPERVISOR')) {
            try {
                if ($pin !== '' && Hash::check($pin, $request->user()->password) && $request->user()->tienePermiso($permiso)) {
                    RateLimiter::clear($rateKey);

                    return $request->user()->id;
                }
            } catch (\Throwable) {
                // Continúa con la autorización explícita de otro supervisor.
            }
        }

        if ($email === '' || $pin === '' || ! $team) {
            throw ValidationException::withMessages([
                'supervisor_pin' => "Se requiere supervisor y PIN para {$accion}.",
            ]);
        }

        $supervisorQuery = User::query()
            ->with('empleado')
            ->where('email', $email)
            ->whereHas('role', fn ($query) => $query->whereIn('codigo', ['SUPERVISOR', 'ADMINISTRADOR']));

        // Esta aplicacion se instala de forma independiente por restaurante. Los teams personales
        // son un detalle de infraestructura de autenticacion y no deben impedir que un supervisor
        // activo de la misma instalacion autorice una operacion sensible de caja. Si en el futuro
        // se usa un team compartido/no personal, si conservamos el aislamiento por membresia.
        if (! $team->is_personal) {
            $supervisorQuery->whereHas('teams', fn ($query) => $query->where('teams.id', $team->id));
        }

        $supervisor = $supervisorQuery->first();

        $credencialesValidas = false;

        if ($supervisor && $supervisor->empleadoActivo() && $supervisor->tienePermiso($permiso)) {
            try {
                $credencialesValidas = Hash::check($pin, $supervisor->password);
            } catch (\Throwable) {
                $credencialesValidas = false;
            }
        }

        if (! $credencialesValidas) {
            RateLimiter::hit($rateKey, 60);

            throw ValidationException::withMessages([
                'supervisor_pin' => 'Supervisor, PIN o restaurante incorrecto.',
            ]);
        }

        RateLimiter::clear($rateKey);

        return $supervisor->id;
    }

    private function duplicarTicket(Request $request, Ticket $ticket, string $observacion): Ticket
    {
        $ticket->loadMissing(['orden.mesa', 'orden.mesero', 'pago.detalles.metodoPago']);

        return Ticket::query()->create([
            'orden_id' => $ticket->orden_id,
            'pago_id' => $ticket->pago_id,
            'ticket_original_id' => $ticket->ticket_original_id ?: $ticket->id,
            'folio' => $this->folioTicket(),
            'tipo' => 'REIMPRESION',
            'contenido' => $ticket->contenido,
            'total' => (float) $ticket->total,
            'impreso_por_id' => $request->user()->id,
            'impreso_at' => now(),
            'observaciones' => $observacion.' de '.$ticket->folio,
        ]);
    }

    private function autorizarOrdenCobrable(Orden $orden): void
    {
        if (in_array($orden->estado, ['PAGADA', 'CANCELADA'], true)) {
            throw ValidationException::withMessages([
                'orden' => 'Esta orden ya esta cerrada.',
            ]);
        }

        if ($orden->detalles->where('estado', '!=', 'CANCELADO')->isEmpty()) {
            throw ValidationException::withMessages([
                'orden' => 'La orden no tiene productos activos.',
            ]);
        }
    }

    private function autorizarCuentaImpresa(Orden $orden): void
    {
        if (! $orden->mesa_id) {
            return;
        }

        if (! $this->cuentaImpresaVigente($orden)) {
            throw ValidationException::withMessages([
                'orden' => 'Imprime la cuenta antes de cobrar. Si la orden cambio despues de imprimir, vuelve a imprimirla.',
            ]);
        }
    }

    private function cuentaImpresaVigente(Orden $orden): bool
    {
        $orden->loadMissing(['detalles.producto', 'tickets']);
        $contenidoActual = $this->normalizarContenidoCuenta($this->contenidoCuentaParaValidacion($orden));

        return $orden->tickets
            ->whereNull('pago_id')
            ->whereNotNull('impreso_at')
            ->contains(function (Ticket $ticket) use ($contenidoActual): bool {
                if (! str_starts_with((string) $ticket->observaciones, 'Cuenta impresa antes de cobrar.')) {
                    return false;
                }

                return $this->normalizarContenidoCuenta($ticket->contenido ?? []) === $contenidoActual;
            });
    }

    private function contenidoCuentaParaValidacion(Orden $orden): array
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

    private function normalizarContenidoCuenta(array $contenido): string
    {
        $items = collect($contenido['items'] ?? [])
            ->map(fn (array $item): array => [
                'cantidad' => (int) ($item['cantidad'] ?? 0),
                'producto' => (string) ($item['producto'] ?? ''),
                'precio_unitario' => round((float) ($item['precio_unitario'] ?? 0), 2),
                'total' => round((float) ($item['total'] ?? 0), 2),
                'opciones' => $item['opciones'] ?? [],
                'nota' => (string) ($item['nota'] ?? ''),
            ])
            ->values()
            ->all();

        $totales = $contenido['totales'] ?? [];

        return json_encode([
            'items' => $items,
            'totales' => [
                'subtotal' => round((float) ($totales['subtotal'] ?? 0), 2),
                'descuento' => round((float) ($totales['descuento'] ?? 0), 2),
                'propina' => round((float) ($totales['propina'] ?? 0), 2),
                'impuestos' => round((float) ($totales['impuestos'] ?? 0), 2),
                'total' => round((float) ($totales['total'] ?? 0), 2),
            ],
        ]);
    }

    private function metodosActivos(): Collection
    {
        return MetodoPago::query()
            ->where('activo', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();
    }

    private function subtotalOrden(Orden $orden): float
    {
        return round($orden->detalles
            ->where('estado', '!=', 'CANCELADO')
            ->sum(fn (OrdenDetalle $detalle) => max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento)), 2);
    }

    private function recalcularOrden(Orden $orden): void
    {
        $orden->loadMissing('detalles');

        $subtotal = $this->subtotalOrden($orden);
        $total = max(0, $subtotal - (float) $orden->descuento + (float) $orden->propina);

        $orden->update([
            'subtotal' => $subtotal,
            'impuestos' => 0,
            'total' => $total,
            'saldo_pendiente' => max(0, $total - (float) $orden->pagos()->where('estado', 'REGISTRADO')->sum('total_pagado')),
        ]);
    }

    private function agruparDetalles(Collection $detalles): Collection
    {
        return $detalles
            ->where('estado', '!=', 'CANCELADO')
            ->groupBy(fn (OrdenDetalle $detalle) => implode('|', [
                $detalle->producto_id,
                number_format((float) $detalle->precio_unitario, 2, '.', ''),
                md5(json_encode($detalle->modificadores_resumen ?? [])),
                md5((string) ($detalle->observaciones ?? '')),
            ]))
            ->map(function (Collection $grupo) {
                return (object) [
                    'detalle' => $grupo->first(),
                    'cantidad' => $grupo->sum(fn (OrdenDetalle $detalle) => (int) $detalle->cantidad),
                    'total' => $grupo->sum(fn (OrdenDetalle $detalle) => max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento)),
                ];
            })
            ->values();
    }

    private function contenidoTicket(Orden $orden, Pago $pago): array
    {
        return [
            'orden' => [
                'folio' => $orden->folio,
                'mesa' => $orden->mesa?->numero,
                'mesero' => $orden->mesero?->name,
                'fecha' => now()->format('Y-m-d H:i:s'),
            ],
            'items' => $this->agruparDetalles($orden->detalles)->map(function ($linea): array {
                return [
                    'cantidad' => (int) $linea->cantidad,
                    'producto' => $linea->detalle->producto?->nombre,
                    'precio_unitario' => (float) $linea->detalle->precio_unitario,
                    'total' => (float) $linea->total,
                    'opciones' => $linea->detalle->modificadores_resumen ?? [],
                    'nota' => $linea->detalle->observaciones,
                ];
            })->all(),
            'totales' => [
                'subtotal' => (float) $orden->subtotal,
                'descuento' => (float) $orden->descuento,
                'propina' => (float) $orden->propina,
                'impuestos' => 0,
                'total' => (float) $orden->total,
                'pagado_en_ticket' => (float) $pago->total_pagado,
                'cambio' => (float) $pago->cambio,
                'saldo_pendiente' => (float) $orden->saldo_pendiente,
            ],
        ];
    }

    /**
     * Build the same auditable cash-cut summary for the screen and the printed ticket.
     * Cash sales only include the cash portion of registered payments, including mixed payments.
     *
     * @return array<string, mixed>
     */
    private function resumenCorteCaja(Caja $caja): array
    {
        $efectivoId = MetodoPago::query()->where('codigo', 'EFECTIVO')->value('id');

        $resumenMetodos = PagoDetalle::query()
            ->select([
                'metodos_pago.codigo',
                'metodos_pago.nombre',
                DB::raw('COUNT(DISTINCT pagos.id) AS operaciones'),
                DB::raw('SUM(pago_detalles.monto) AS total'),
            ])
            ->join('pagos', 'pagos.id', '=', 'pago_detalles.pago_id')
            ->join('metodos_pago', 'metodos_pago.id', '=', 'pago_detalles.metodo_pago_id')
            ->where('pagos.caja_id', $caja->id)
            ->where('pagos.estado', 'REGISTRADO')
            ->groupBy('metodos_pago.codigo', 'metodos_pago.nombre')
            ->orderBy('metodos_pago.nombre')
            ->get();

        $totalVentas = round((float) $resumenMetodos->sum(
            fn ($metodo) => (float) data_get($metodo, 'total', 0)
        ), 2);
        $ventasEfectivo = round((float) data_get(
            $resumenMetodos->firstWhere('codigo', 'EFECTIVO'),
            'total',
            0
        ), 2);
        $ventasOtrosMetodos = round($totalVentas - $ventasEfectivo, 2);
        $totalPagos = Pago::query()
            ->where('caja_id', $caja->id)
            ->where('estado', 'REGISTRADO')
            ->count();

        $movimientosEfectivo = MovimientoCaja::query()
            ->where('caja_id', $caja->id)
            ->when($efectivoId, fn ($query) => $query->where(function ($query) use ($efectivoId) {
                $query->where('metodo_pago_id', $efectivoId)
                    ->orWhereNull('metodo_pago_id');
            }));

        $entradasEfectivo = round((float) (clone $movimientosEfectivo)
            ->where('tipo', 'ENTRADA')
            ->sum('monto'), 2);
        $salidasEfectivo = round((float) (clone $movimientosEfectivo)
            ->whereIn('tipo', ['SALIDA', 'GASTO'])
            ->sum('monto'), 2);

        // A cancelled payment is excluded from registered sales, so its compensating
        // refund is excluded here too. Partial refunds of active payments remain visible.
        $devolucionesEfectivo = round((float) MovimientoCaja::query()
            ->leftJoin('pagos', 'pagos.id', '=', 'movimientos_caja.pago_id')
            ->where('movimientos_caja.caja_id', $caja->id)
            ->where('movimientos_caja.tipo', 'DEVOLUCION')
            ->when($efectivoId, fn ($query) => $query->where(function ($query) use ($efectivoId) {
                $query->where('movimientos_caja.metodo_pago_id', $efectivoId)
                    ->orWhereNull('movimientos_caja.metodo_pago_id');
            }))
            ->where(function ($query) {
                $query->whereNull('movimientos_caja.pago_id')
                    ->orWhere('pagos.estado', 'REGISTRADO');
            })
            ->sum('movimientos_caja.monto'), 2);

        $efectivoEsperado = $caja->estado === 'ABIERTA'
            ? $this->efectivoEsperado($caja)
            : (float) $caja->efectivo_esperado;
        $efectivoContado = $caja->efectivo_contado === null ? null : (float) $caja->efectivo_contado;
        $diferencia = $caja->diferencia === null ? null : (float) $caja->diferencia;

        $efectivoNetoVentas = round($ventasEfectivo - $devolucionesEfectivo, 2);
        $baseExplicada = round(
            (float) $caja->fondo_inicial
            + $ventasEfectivo
            + $entradasEfectivo
            - $salidasEfectivo
            - $devolucionesEfectivo,
            2
        );
        $otrosAjustesEfectivo = round($efectivoEsperado - $baseExplicada, 2);

        return [
            'total_pagos' => $totalPagos,
            'total_ventas' => $totalVentas,
            'ventas_efectivo' => $ventasEfectivo,
            'ventas_otros_metodos' => $ventasOtrosMetodos,
            'devoluciones_efectivo' => $devolucionesEfectivo,
            'efectivo_neto_ventas' => $efectivoNetoVentas,
            'entradas_efectivo' => $entradasEfectivo,
            'salidas_efectivo' => $salidasEfectivo,
            'otros_ajustes_efectivo' => $otrosAjustesEfectivo,
            'fondo_inicial' => (float) $caja->fondo_inicial,
            'efectivo_esperado' => round($efectivoEsperado, 2),
            'efectivo_contado' => $efectivoContado,
            'diferencia' => $diferencia,
            'metodos' => $resumenMetodos,
        ];
    }

    /** @return array<string, mixed> */
    private function resumenCorteVacio(): array
    {
        return [
            'total_pagos' => 0,
            'total_ventas' => 0.0,
            'ventas_efectivo' => 0.0,
            'ventas_otros_metodos' => 0.0,
            'devoluciones_efectivo' => 0.0,
            'efectivo_neto_ventas' => 0.0,
            'entradas_efectivo' => 0.0,
            'salidas_efectivo' => 0.0,
            'otros_ajustes_efectivo' => 0.0,
            'fondo_inicial' => 0.0,
            'efectivo_esperado' => 0.0,
            'efectivo_contado' => null,
            'diferencia' => null,
            'metodos' => collect(),
        ];
    }

    private function cuentasPendientesDelTurno(Caja $caja): Collection
    {
        $inicioTurno = $caja->abierta_at ?? $caja->created_at;

        if (! $inicioTurno) {
            return collect();
        }

        return Orden::query()
            ->with('mesa')
            ->whereNotIn('estado', ['PAGADA', 'CANCELADA'])
            ->where(function (Builder $query) use ($inicioTurno): void {
                $query
                    ->where('abierta_at', '>', $inicioTurno)
                    ->orWhere('enviada_at', '>', $inicioTurno)
                    ->orWhere('cuenta_solicitada_at', '>', $inicioTurno)
                    ->orWhere('created_at', '>', $inicioTurno);
            })
            ->where(function (Builder $query): void {
                $query
                    ->where('total', '>', 0)
                    ->orWhere('saldo_pendiente', '>', 0)
                    ->orWhereHas('detalles', fn (Builder $detalleQuery) => $detalleQuery->where('estado', '!=', 'CANCELADO'));
            })
            ->orderBy('abierta_at')
            ->orderBy('created_at')
            ->lockForUpdate()
            ->get();
    }

    private function efectivoEsperado(Caja $caja): float
    {
        $efectivoId = MetodoPago::query()->where('codigo', 'EFECTIVO')->value('id');

        $movimientos = $caja->movimientos()
            ->when($efectivoId, fn ($query) => $query->where(function ($query) use ($efectivoId) {
                $query->where('metodo_pago_id', $efectivoId)
                    ->orWhereNull('metodo_pago_id');
            }))
            ->get();

        $total = (float) $caja->fondo_inicial;

        foreach ($movimientos as $movimiento) {
            if ($movimiento->tipo === 'APERTURA' || $movimiento->tipo === 'CORTE') {
                continue;
            }

            if (in_array($movimiento->tipo, ['VENTA', 'ENTRADA', 'PROPINA', 'AJUSTE'], true)) {
                $total += (float) $movimiento->monto;
            }

            if (in_array($movimiento->tipo, ['SALIDA', 'GASTO', 'DEVOLUCION'], true)) {
                $total -= (float) $movimiento->monto;
            }
        }

        return round($total, 2);
    }

    private function folioPago(): string
    {
        return 'PAG-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }

    private function folioTicket(): string
    {
        return 'TCK-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }
}
