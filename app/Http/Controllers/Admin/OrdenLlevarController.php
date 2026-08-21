<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\MovimientoSistema;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\OrdenEntrega;
use App\Models\Producto;
use App\Models\Ticket;
use App\Services\InventarioService;
use App\Services\PreparationStationService;
use App\Services\PrintAuditService;
use App\Support\SafeRealtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrdenLlevarController extends Controller
{
    private const TIPO_SERVICIO = 'SERVICIO_A_DOMICILIO';

    private const ESTADOS_TERMINALES = ['EN_ENTREGA', 'ENTREGADA', 'CANCELADA'];

    public function __construct(
        private InventarioService $inventario,
        private PreparationStationService $stations,
    ) {
    }

    public function index(Request $request, string $currentTeam): View
    {
        $this->limpiarBorradoresAbandonados();
        $this->sincronizarOrdenesActivas();

        $query = Orden::query()
            ->where('tipo_servicio', self::TIPO_SERVICIO)
            ->whereHas('entrega', fn ($q) => $q->whereNotNull('confirmada_at'))
            ->with([
                'entrega.ticketRepartidorImpresoPor',
                'detalles.producto',
                'pagos',
                'creadoPor',
            ]);

        $estado = strtoupper(trim((string) $request->query('estado', '')));
        if (in_array($estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTA', 'EN_ENTREGA', 'ENTREGADA', 'CANCELADA'], true)) {
            $query->whereHas('entrega', fn ($q) => $q->where('estado_entrega', $estado));
        }

        $pago = strtoupper(trim((string) $request->query('pago', '')));
        if ($pago === 'PAGADO') {
            $query->where('saldo_pendiente', '<=', 0.009);
        } elseif ($pago === 'PENDIENTE') {
            $query->where('saldo_pendiente', '>', 0.009);
        }

        $buscar = trim((string) $request->query('q', ''));
        if ($buscar !== '') {
            $query->where(function ($q) use ($buscar) {
                $q->where('folio', 'like', "%{$buscar}%")
                    ->orWhere('cliente_nombre', 'like', "%{$buscar}%")
                    ->orWhere('cliente_telefono', 'like', "%{$buscar}%")
                    ->orWhereHas('entrega', fn ($entrega) => $entrega
                        ->where('calle', 'like', "%{$buscar}%")
                        ->orWhere('numero', 'like', "%{$buscar}%"));
            });
        }

        $ordenes = $query
            ->orderByRaw("CASE WHEN EXISTS (SELECT 1 FROM orden_entregas oe WHERE oe.orden_id = ordenes.id AND oe.estado_entrega IN ('PENDIENTE','EN_PREPARACION','LISTA','EN_ENTREGA')) THEN 0 ELSE 1 END")
            ->latest('id')
            ->simplePaginate(24)
            ->withQueryString();

        return view('admin.ordenes-llevar.index', [
            'ordenes' => $ordenes,
            'metricas' => $this->metricas(),
            'signature' => $this->firmaPanel(),
        ]);
    }

    public function estado(string $currentTeam): JsonResponse
    {
        $this->sincronizarOrdenesActivas();

        return response()->json([
            'signature' => $this->firmaPanel(),
            'metricas' => $this->metricas(),
            'checked_at' => now()->toISOString(),
        ]);
    }

    public function create(Request $request, string $currentTeam): RedirectResponse
    {
        $orden = DB::transaction(function () use ($request): Orden {
            $orden = Orden::query()->create([
                'folio' => 'TMP-LLEVAR-'.Str::upper(Str::random(14)),
                'mesa_id' => null,
                'mesero_id' => $request->user()->id,
                'cliente_nombre' => null,
                'cliente_telefono' => null,
                'tipo_servicio' => self::TIPO_SERVICIO,
                'numero_personas' => 1,
                'estado' => 'BORRADOR',
                'subtotal' => 0,
                'impuestos' => 0,
                'descuento' => 0,
                'propina' => 0,
                'total' => 0,
                'saldo_pendiente' => 0,
                'abierta_at' => now(),
                'creado_por_id' => $request->user()->id,
            ]);

            $orden->update([
                'folio' => 'LLEVAR #'.str_pad((string) $orden->id, 4, '0', STR_PAD_LEFT),
            ]);

            $orden->entrega()->create([
                'estado_entrega' => 'PENDIENTE',
            ]);

            $this->registrarMovimiento($request, 'CREAR_ORDEN_LLEVAR', $orden, null, [
                'folio' => $orden->folio,
                'estado_entrega' => 'PENDIENTE',
            ]);

            return $orden;
        });

        $this->notifyRealtimeForOrder($orden, 'orden_llevar_creada');

        return redirect()
            ->route('admin.ordenes-llevar.edit', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', "{$orden->folio} creada. Agrega los productos.");
    }

    public function edit(Request $request, string $currentTeam, Orden $orden): View
    {
        $this->autorizar($orden);
        $this->sincronizarEstadoEntrega($orden);

        $orden->load([
            'entrega',
            'detalles.producto',
            'detalles.estacionPreparacion',
            'detalles.modificadores',
            'pagos',
        ]);

        return view('admin.ordenes-llevar.edit', [
            'orden' => $orden,
            'categorias' => $this->categoriasDisponibles(),
            'estadoEntrega' => $orden->entrega?->estado_entrega ?? 'PENDIENTE',
            'estadoPago' => $this->estadoPago($orden),
            'puedeEditar' => $this->puedeEditar($orden),
        ]);
    }

    public function show(Request $request, string $currentTeam, Orden $orden): View
    {
        $this->autorizar($orden);
        $this->sincronizarEstadoEntrega($orden);

        $orden->load([
            'entrega.ticketRepartidorImpresoPor',
            'detalles.producto',
            'detalles.estacionPreparacion',
            'detalles.modificadores',
            'pagos.detalles.metodoPago',
            'creadoPor',
            'historialEstados.user',
            'tickets',
        ]);

        $movimientos = MovimientoSistema::query()
            ->where('registro_tipo', Orden::class)
            ->where('registro_id', $orden->id)
            ->with('user')
            ->latest('id')
            ->limit(50)
            ->get();

        return view('admin.ordenes-llevar.show', [
            'orden' => $orden,
            'estadoEntrega' => $orden->entrega?->estado_entrega ?? 'PENDIENTE',
            'estadoPago' => $this->estadoPago($orden),
            'pagado' => $this->pagado($orden),
            'movimientos' => $movimientos,
            'puedeEditar' => $this->puedeEditar($orden),
            'pendientesEnvio' => $orden->detalles->where('estado', 'PENDIENTE')->sum(fn (OrdenDetalle $detalle) => (int) $detalle->cantidad),
        ]);
    }

    public function agregarProducto(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);
        $this->asegurarEditable($orden);

        $data = $request->validate([
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'observaciones' => ['nullable', 'string', 'max:255'],
            'modificadores' => ['nullable', 'array'],
        ]);

        $producto = Producto::query()
            ->with([
                'estacionPreparacion',
                'preparationStations',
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

        abort_unless($producto->activo && $producto->disponible, 422, "{$producto->nombre} no está disponible.");

        $seleccion = $this->resolverModificadores($request, $producto);
        $cantidad = (int) $data['cantidad'];
        $observaciones = filled($data['observaciones'] ?? null)
            ? mb_substr(trim((string) $data['observaciones']), 0, 255)
            : null;
        $precio = round((float) $producto->precio + $seleccion['precio_delta'], 2);

        DB::transaction(function () use ($request, $orden, $producto, $seleccion, $cantidad, $observaciones, $precio): void {
            $detalle = $orden->detalles()
                ->where('estado', 'PENDIENTE')
                ->where('producto_id', $producto->id)
                ->where('observaciones', $observaciones)
                ->where('precio_unitario', $precio)
                ->get()
                ->first(fn (OrdenDetalle $item) => json_encode($item->modificadores_resumen ?? []) === json_encode($seleccion['resumen']));

            if ($detalle) {
                $nuevaCantidad = (int) $detalle->cantidad + $cantidad;
                $detalle->update([
                    'cantidad' => $nuevaCantidad,
                    'total' => round($precio * $nuevaCantidad, 2),
                ]);
            } else {
                $detalle = $orden->detalles()->create([
                    'producto_id' => $producto->id,
                    'estacion_preparacion_id' => $producto->estacion_preparacion_id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'impuesto_porcentaje' => 0,
                    'descuento' => 0,
                    'total' => round($precio * $cantidad, 2),
                    'estado' => 'PENDIENTE',
                    'observaciones' => $observaciones,
                    'modificadores_resumen' => $seleccion['resumen'],
                ]);

                if ($seleccion['detalles'] !== []) {
                    $detalle->modificadores()->createMany($seleccion['detalles']);
                }

                $detalle = $detalle->fresh([
                    'producto.inventarioItem',
                    'producto.recetas.item',
                    'modificadores.opcion.inventarioItem',
                ]);

                $detalle->forceFill(array_merge([
                    'inventario_receta_snapshot' => $this->inventario->prepararSnapshotDetalle($detalle),
                ], $this->inventario->prepararSnapshotFinancieroDetalle($detalle)))->save();
            }

            $this->recalcularOrden($orden);
            $this->registrarMovimiento($request, 'AGREGAR_PRODUCTO_ORDEN_LLEVAR', $orden, null, [
                'producto_id' => $producto->id,
                'producto' => $producto->nombre,
                'cantidad' => $cantidad,
            ]);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_llevar_agregado');

        return redirect()
            ->route('admin.ordenes-llevar.edit', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', "{$producto->nombre} agregado.");
    }

    public function actualizarDetalle(Request $request, string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        $this->autorizar($orden);
        $this->asegurarEditable($orden);
        abort_unless((int) $detalle->orden_id === (int) $orden->id, 404);
        abort_unless($detalle->estado === 'PENDIENTE', 422, 'Solo se pueden modificar productos que todavía no han sido enviados.');

        $data = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $orden, $detalle, $data): void {
            $cantidad = (int) $data['cantidad'];
            $detalle->update([
                'cantidad' => $cantidad,
                'observaciones' => filled($data['observaciones'] ?? null) ? trim((string) $data['observaciones']) : null,
                'total' => round((float) $detalle->precio_unitario * $cantidad - (float) $detalle->descuento, 2),
            ]);

            $this->recalcularOrden($orden);
            $this->registrarMovimiento($request, 'MODIFICAR_PRODUCTO_ORDEN_LLEVAR', $orden, null, [
                'detalle_id' => $detalle->id,
                'cantidad' => $cantidad,
            ]);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_llevar_actualizado');

        return redirect()
            ->route('admin.ordenes-llevar.edit', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', 'Producto actualizado.');
    }

    public function eliminarDetalle(Request $request, string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        $this->autorizar($orden);
        $this->asegurarEditable($orden);
        abort_unless((int) $detalle->orden_id === (int) $orden->id, 404);
        abort_unless($detalle->estado === 'PENDIENTE', 422, 'Un producto ya enviado debe cancelarse desde el detalle de la orden.');

        DB::transaction(function () use ($request, $orden, $detalle): void {
            $producto = $detalle->producto?->nombre;
            $detalle->delete();
            $this->recalcularOrden($orden);
            $this->registrarMovimiento($request, 'QUITAR_PRODUCTO_ORDEN_LLEVAR', $orden, null, [
                'producto' => $producto,
            ]);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_llevar_eliminado');

        return redirect()
            ->route('admin.ordenes-llevar.edit', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', 'Producto retirado.');
    }

    public function guardarDatosEntrega(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);
        $this->asegurarEditable($orden);

        $data = $request->validate([
            'cliente_nombre' => ['nullable', 'string', 'max:120'],
            'cliente_telefono' => ['nullable', 'string', 'max:30'],
            'calle' => ['required', 'string', 'max:160'],
            'numero' => ['required', 'string', 'max:40'],
            'entre_calles' => ['nullable', 'string', 'max:220'],
            'referencias' => ['nullable', 'string', 'max:1000'],
            'paga_con' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);

        DB::transaction(function () use ($request, $orden, $data): void {
            $orden->update([
                'cliente_nombre' => filled($data['cliente_nombre'] ?? null) ? trim((string) $data['cliente_nombre']) : null,
                'cliente_telefono' => filled($data['cliente_telefono'] ?? null) ? trim((string) $data['cliente_telefono']) : null,
            ]);

            $orden->entrega()->updateOrCreate(
                ['orden_id' => $orden->id],
                [
                    'calle' => trim((string) $data['calle']),
                    'numero' => trim((string) $data['numero']),
                    'entre_calles' => filled($data['entre_calles'] ?? null) ? trim((string) $data['entre_calles']) : null,
                    'referencias' => filled($data['referencias'] ?? null) ? trim((string) $data['referencias']) : null,
                    'paga_con' => filled($data['paga_con'] ?? null) ? round((float) $data['paga_con'], 2) : null,
                ]
            );

            $this->registrarMovimiento($request, 'ACTUALIZAR_DATOS_ENTREGA', $orden, null, [
                'calle' => $data['calle'],
                'numero' => $data['numero'],
                'cliente' => $data['cliente_nombre'] ?? null,
            ]);
        });

        $this->notifyRealtimeForOrder($orden, 'datos_entrega_actualizados');

        return redirect(route('admin.ordenes-llevar.edit', [
            'current_team' => $currentTeam,
            'orden' => $orden,
        ]).'#resumen')->with('status', 'Datos de entrega guardados. Revisa el resumen.');
    }

    public function confirmar(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);
        $this->asegurarEditable($orden);
        $orden->load(['entrega', 'detalles']);

        if (! $orden->entrega || blank($orden->entrega->calle) || blank($orden->entrega->numero)) {
            throw ValidationException::withMessages([
                'direccion' => 'Captura calle y número de casa antes de guardar la orden.',
            ]);
        }

        if ($orden->detalles->where('estado', '!=', 'CANCELADO')->isEmpty()) {
            throw ValidationException::withMessages([
                'productos' => 'Agrega al menos un producto antes de guardar la orden.',
            ]);
        }

        $resultado = DB::transaction(function () use ($request, $orden): array {
            $entrega = OrdenEntrega::query()->where('orden_id', $orden->id)->lockForUpdate()->firstOrFail();
            $primeraConfirmacion = ! $entrega->confirmada_at;

            $entrega->update([
                'confirmada_at' => $entrega->confirmada_at ?? now(),
                'estado_entrega' => 'PENDIENTE',
            ]);

            $resultado = $this->enviarPendientes($orden, $request->user()->id);

            $this->registrarMovimiento(
                $request,
                $primeraConfirmacion ? 'CONFIRMAR_ORDEN_LLEVAR' : 'REENVIAR_PRODUCTOS_ORDEN_LLEVAR',
                $orden,
                null,
                [
                    'productos_enviados' => $resultado['total'],
                    'cocina' => $resultado['cocina'],
                    'barra' => $resultado['barra'],
                ]
            );

            return $resultado;
        });

        $this->broadcastStations($resultado['stations']);
        $this->notifyRealtimeForOrder($orden, 'orden_llevar_confirmada');

        return redirect()
            ->route('admin.ordenes-llevar.index', ['current_team' => $currentTeam])
            ->with('status', "{$orden->folio} guardada y enviada. Cocina: {$resultado['cocina']} / Barra: {$resultado['barra']}.");
    }

    public function enviar(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);
        $this->asegurarEditable($orden);
        abort_unless($orden->entrega?->confirmada_at, 422, 'Primero confirma los datos de entrega.');

        $resultado = DB::transaction(function () use ($request, $orden): array {
            $resultado = $this->enviarPendientes($orden, $request->user()->id);

            if ($resultado['total'] > 0) {
                $this->registrarMovimiento($request, 'ENVIAR_PRODUCTOS_ADICIONALES_LLEVAR', $orden, null, $resultado);
            }

            return $resultado;
        });

        if ($resultado['total'] === 0) {
            return back()->with('error', 'No hay productos nuevos por enviar.');
        }

        $this->broadcastStations($resultado['stations']);
        $this->notifyRealtimeForOrder($orden, 'orden_llevar_enviada');

        return redirect()
            ->route('admin.ordenes-llevar.show', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', "Productos enviados. Cocina: {$resultado['cocina']} / Barra: {$resultado['barra']}.");
    }

    public function marcarLista(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);
        $estado = $this->sincronizarEstadoEntrega($orden);

        if ($estado !== 'LISTA') {
            throw ValidationException::withMessages([
                'estado' => 'La orden solo puede marcarse lista cuando todos sus productos están terminados en cocina y barra.',
            ]);
        }

        $this->notifyRealtimeForOrder($orden, 'orden_llevar_lista');

        return back()->with('status', 'La orden está lista para entrega.');
    }

    public function marcarEnEntrega(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);
        $estado = $this->sincronizarEstadoEntrega($orden);

        if ($estado !== 'LISTA') {
            throw ValidationException::withMessages([
                'estado' => 'El pedido debe estar completamente listo antes de salir a entrega.',
            ]);
        }

        DB::transaction(function () use ($request, $orden): void {
            $orden->entrega()->update([
                'estado_entrega' => 'EN_ENTREGA',
                'en_entrega_at' => now(),
            ]);

            $this->registrarMovimiento($request, 'ORDEN_LLEVAR_EN_ENTREGA', $orden, ['estado_entrega' => 'LISTA'], ['estado_entrega' => 'EN_ENTREGA']);
        });

        $this->notifyRealtimeForOrder($orden, 'orden_llevar_en_entrega');

        return back()->with('status', "{$orden->folio} salió a entrega.");
    }

    public function marcarEntregada(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);
        $estado = $this->sincronizarEstadoEntrega($orden);

        if (! in_array($estado, ['LISTA', 'EN_ENTREGA'], true)) {
            throw ValidationException::withMessages([
                'estado' => 'La orden debe estar lista o en entrega antes de marcarla como entregada.',
            ]);
        }

        DB::transaction(function () use ($request, $orden, $estado): void {
            $orden->entrega()->update([
                'estado_entrega' => 'ENTREGADA',
                'en_entrega_at' => $orden->entrega?->en_entrega_at ?? now(),
                'entregada_at' => now(),
            ]);

            if ($orden->estado !== 'PAGADA') {
                $orden->update(['estado' => 'ENTREGADA']);
            }

            $this->registrarMovimiento($request, 'ORDEN_LLEVAR_ENTREGADA', $orden, ['estado_entrega' => $estado], ['estado_entrega' => 'ENTREGADA']);
        });

        $this->notifyRealtimeForOrder($orden, 'orden_llevar_entregada');

        return back()->with('status', "{$orden->folio} marcada como entregada.");
    }

    public function cancelar(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('ORDENES.CANCELAR'), 403, 'No tienes permiso para cancelar ordenes.');
        $this->autorizar($orden);

        $data = $request->validate([
            'motivo_cancelacion' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        if ($this->pagado($orden) > 0.009) {
            throw ValidationException::withMessages([
                'pago' => 'La orden tiene pagos registrados. Cancela o devuelve el pago desde Caja antes de cancelar el pedido.',
            ]);
        }

        $stationCodes = DB::transaction(function () use ($request, $orden, $data): array {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with(['detalles.stationStatuses.station'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->autorizar($ordenBloqueada);
            $codigos = collect();

            foreach ($ordenBloqueada->detalles->where('estado', '!=', 'CANCELADO') as $detalle) {
                if ($detalle->inventario_descontado_at) {
                    $this->inventario->registrarCancelacionPreparada(
                        $detalle,
                        (int) $detalle->cantidad,
                        $request->user()->id,
                        $data['motivo_cancelacion']
                    );
                } else {
                    $this->inventario->liberarReservasDetalle($detalle, $request->user()->id, $data['motivo_cancelacion']);
                }

                $codigos = $codigos->merge($detalle->stationStatuses->pluck('station.codigo'));
                $this->stations->cancelarDetalle($detalle, $request->user()->id);
                $detalle->update([
                    'estado' => 'CANCELADO',
                    'cancelado_at' => now(),
                    'cancelado_por_id' => $request->user()->id,
                    'motivo_cancelacion' => $data['motivo_cancelacion'],
                ]);
            }

            $ordenBloqueada->update([
                'estado' => 'CANCELADA',
                'cancelada_at' => now(),
                'cancelada_por_id' => $request->user()->id,
                'motivo_cancelacion' => $data['motivo_cancelacion'],
                'saldo_pendiente' => 0,
            ]);

            $ordenBloqueada->entrega()->update([
                'estado_entrega' => 'CANCELADA',
                'cancelada_at' => now(),
            ]);

            $this->registrarMovimiento($request, 'CANCELAR_ORDEN_LLEVAR', $ordenBloqueada, null, [
                'motivo' => $data['motivo_cancelacion'],
            ]);

            return $codigos->filter()->unique()->values()->all();
        });

        $this->broadcastStations($stationCodes);
        $this->notifyRealtimeForOrder($orden, 'orden_llevar_cancelada');

        return redirect()
            ->route('admin.ordenes-llevar.index', ['current_team' => $currentTeam])
            ->with('status', "{$orden->folio} cancelada.");
    }

    public function descartarBorrador(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);

        if ($orden->entrega?->confirmada_at || $orden->detalles()->where('estado', '!=', 'PENDIENTE')->exists() || $this->pagado($orden) > 0.009) {
            throw ValidationException::withMessages([
                'orden' => 'Esta orden ya fue confirmada y no puede descartarse como borrador.',
            ]);
        }

        $folio = $orden->folio;
        $orden->delete();
        SafeRealtime::topic('takeout', 'borrador_descartado');

        return redirect()
            ->route('admin.ordenes-llevar.index', ['current_team' => $currentTeam])
            ->with('status', "Borrador {$folio} descartado.");
    }

    public function imprimirTicket(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizar($orden);
        $estado = $this->sincronizarEstadoEntrega($orden);
        $orden->load(['entrega', 'detalles.producto', 'detalles.modificadores', 'pagos.detalles.metodoPago']);

        if (! in_array($estado, ['LISTA', 'EN_ENTREGA', 'ENTREGADA'], true)) {
            throw ValidationException::withMessages([
                'estado' => 'El ticket del repartidor se imprime cuando el pedido está listo para entrega.',
            ]);
        }

        if (! $orden->entrega || blank($orden->entrega->calle) || blank($orden->entrega->numero)) {
            throw ValidationException::withMessages([
                'direccion' => 'La orden no tiene una dirección completa.',
            ]);
        }

        $ticket = DB::transaction(function () use ($request, $orden): Ticket {
            $original = $orden->tickets()
                ->where('observaciones', 'like', 'TICKET_REPARTIDOR:%')
                ->where('tipo', 'ORIGINAL')
                ->oldest('id')
                ->first();

            $tipo = $original ? 'REIMPRESION' : 'ORIGINAL';
            $ticket = Ticket::query()->create([
                'orden_id' => $orden->id,
                'pago_id' => null,
                'ticket_original_id' => $original?->id,
                'folio' => 'REP-'.now()->format('YmdHis').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
                'tipo' => $tipo,
                'contenido' => $this->contenidoTicketRepartidor($orden),
                'total' => (float) $orden->total,
                'impreso_por_id' => $request->user()->id,
                'impreso_at' => now(),
                'observaciones' => 'TICKET_REPARTIDOR: '.($tipo === 'ORIGINAL' ? 'Impresión original' : 'Reimpresión'),
            ]);

            $orden->entrega()->update([
                'ticket_repartidor_impreso_at' => now(),
                'ticket_repartidor_impreso_por_id' => $request->user()->id,
                'ticket_repartidor_impresiones_count' => DB::raw('ticket_repartidor_impresiones_count + 1'),
            ]);

            $this->registrarMovimiento($request, $tipo === 'ORIGINAL' ? 'IMPRIMIR_TICKET_REPARTIDOR' : 'REIMPRIMIR_TICKET_REPARTIDOR', $orden, null, [
                'ticket_id' => $ticket->id,
                'folio_ticket' => $ticket->folio,
            ]);

            return $ticket;
        });

        return redirect()->route('admin.ordenes-llevar.ticket', [
            'current_team' => $currentTeam,
            'orden' => $orden,
            'ticket' => $ticket,
            'autoprint' => 1,
        ]);
    }

    public function ticket(Request $request, string $currentTeam, Orden $orden, Ticket $ticket): View
    {
        $this->autorizar($orden);
        abort_unless((int) $ticket->orden_id === (int) $orden->id, 404);
        abort_unless(str_starts_with((string) $ticket->observaciones, 'TICKET_REPARTIDOR:'), 404);

        $orden->load(['entrega', 'pagos.detalles.metodoPago']);

        if ($request->boolean('autoprint')) {
            app(PrintAuditService::class)->recordBrowserPrintRequest($request, $ticket, 'ORDEN_LLEVAR_REPARTIDOR');
        }

        return view('admin.ordenes-llevar.ticket', [
            'orden' => $orden,
            'ticket' => $ticket,
            'contenido' => $ticket->contenido ?? [],
        ]);
    }

    private function autorizar(Orden $orden): void
    {
        abort_unless($orden->tipo_servicio === self::TIPO_SERVICIO && $orden->mesa_id === null, 404);
        $orden->loadMissing('entrega');
    }

    private function puedeEditar(Orden $orden): bool
    {
        $orden->loadMissing(['entrega', 'pagos']);
        $estado = $orden->entrega?->estado_entrega;

        return ! in_array($estado, self::ESTADOS_TERMINALES, true)
            && $orden->estado !== 'CANCELADA'
            && $this->pagado($orden) <= 0.009;
    }

    private function asegurarEditable(Orden $orden): void
    {
        if (! $this->puedeEditar($orden)) {
            throw ValidationException::withMessages([
                'orden' => 'La orden ya fue pagada, salió a entrega, fue entregada o está cancelada. Ya no se puede modificar.',
            ]);
        }
    }

    private function categoriasDisponibles(): Collection
    {
        return Categoria::query()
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
                            ->orderBy('orden')
                            ->orderBy('id')])
                        ->orderBy('producto_modificadores.orden'),
                ])
                ->orderBy('nombre')])
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();
    }

    /**
     * @return array{precio_delta: float, resumen: array<int, array<string, mixed>>, detalles: array<int, array<string, mixed>>}
     */
    private function resolverModificadores(Request $request, Producto $producto): array
    {
        $selecciones = is_array($request->input('modificadores')) ? $request->input('modificadores') : [];
        $resumen = [];
        $detalles = [];
        $precioDelta = 0.0;

        foreach ($producto->modificadores as $modificador) {
            $valor = $selecciones[$modificador->id] ?? [];
            $ids = is_array($valor) ? $valor : [$valor];
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            $minimo = max((bool) $modificador->obligatorio ? 1 : 0, (int) $modificador->min_selecciones);
            $maximo = $modificador->max_selecciones ? (int) $modificador->max_selecciones : null;

            if (count($ids) < $minimo) {
                throw ValidationException::withMessages([
                    'modificadores' => "Selecciona {$modificador->nombre} para {$producto->nombre}.",
                ]);
            }

            if ($modificador->tipo_seleccion === 'UNICA' && count($ids) > 1) {
                throw ValidationException::withMessages([
                    'modificadores' => "{$modificador->nombre} solo permite una opción.",
                ]);
            }

            if ($maximo !== null && count($ids) > $maximo) {
                throw ValidationException::withMessages([
                    'modificadores' => "{$modificador->nombre} permite máximo {$maximo} opciones.",
                ]);
            }

            $opciones = $modificador->opciones->keyBy('id');
            foreach ($ids as $id) {
                $opcion = $opciones->get($id);
                if (! $opcion) {
                    throw ValidationException::withMessages([
                        'modificadores' => 'Una de las opciones seleccionadas ya no está disponible.',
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
            'precio_delta' => round($precioDelta, 2),
            'resumen' => $resumen,
            'detalles' => $detalles,
        ];
    }

    /**
     * @return array{total:int,cocina:int,barra:int,stations:array<int,string>}
     */
    private function enviarPendientes(Orden $orden, int $userId): array
    {
        $ordenBloqueada = Orden::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();
        $pendientes = $ordenBloqueada->detalles()
            ->where('estado', 'PENDIENTE')
            ->with(['estacionPreparacion', 'producto.preparationStations'])
            ->lockForUpdate()
            ->get();

        if ($pendientes->isEmpty()) {
            return ['total' => 0, 'cocina' => 0, 'barra' => 0, 'stations' => []];
        }

        $conteoDestinos = $this->stations->contarDestinos($pendientes);
        $this->inventario->reservarDetalles($pendientes, $userId);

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

        if ($ordenBloqueada->estado !== 'PAGADA') {
            $ordenBloqueada->update([
                'estado' => 'ENVIADA',
                'enviada_at' => $ordenBloqueada->enviada_at ?? now(),
            ]);
        }

        $this->recalcularOrden($ordenBloqueada);

        return [
            'total' => (int) $pendientes->sum(fn (OrdenDetalle $detalle) => (int) $detalle->cantidad),
            'cocina' => (int) $conteoDestinos['cocina'],
            'barra' => (int) $conteoDestinos['barra'],
            'stations' => collect($stations)->map(fn ($station) => (string) $station->codigo)->filter()->unique()->values()->all(),
        ];
    }

    private function notifyRealtimeForOrder(Orden $orden, string $motivo): void
    {
        $orden->refresh();
        SafeRealtime::order((int) $orden->id, $motivo);
        SafeRealtime::topic('takeout', $motivo);
    }

    private function broadcastStations(array $stationCodes): void
    {
        foreach (collect($stationCodes)->filter()->unique() as $stationCode) {
            SafeRealtime::kds((string) $stationCode, 'nueva_comanda');
        }

        if (collect($stationCodes)->contains(fn ($code) => strtoupper((string) $code) !== 'BARRA')) {
            SafeRealtime::kds('COCINA', 'nueva_comanda');
            SafeRealtime::kds('ESTACION_1', 'nueva_comanda');
        }

        if (collect($stationCodes)->contains(fn ($code) => strtoupper((string) $code) === 'BARRA')) {
            SafeRealtime::kds('BARRA', 'nueva_comanda');
        }
    }

    private function recalcularOrden(Orden $orden): void
    {
        $orden->load('detalles');
        $detalles = $orden->detalles->where('estado', '!=', 'CANCELADO');
        $subtotal = round((float) $detalles->sum(fn (OrdenDetalle $detalle) => max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento)), 2);
        $total = max(0, round($subtotal - (float) $orden->descuento + (float) $orden->propina, 2));
        $pagado = $this->pagado($orden);

        $orden->update([
            'subtotal' => $subtotal,
            'impuestos' => 0,
            'total' => $total,
            'saldo_pendiente' => max(0, round($total - $pagado, 2)),
        ]);
    }

    private function sincronizarOrdenesActivas(): void
    {
        // Multiple admin tabs can poll at the same time. Only one performs the
        // synchronization pass; the others reuse the result a moment later.
        if (! Cache::add('takeout:sync-active-orders', 1, now()->addSeconds(2))) {
            return;
        }

        Orden::query()
            ->where('tipo_servicio', self::TIPO_SERVICIO)
            ->whereHas('entrega', fn ($q) => $q
                ->whereNotNull('confirmada_at')
                ->whereIn('estado_entrega', ['PENDIENTE', 'EN_PREPARACION', 'LISTA']))
            ->with(['entrega', 'detalles'])
            ->orderBy('id')
            ->chunkById(100, function ($ordenes): void {
                foreach ($ordenes as $orden) {
                    $this->sincronizarEstadoEntrega($orden);
                }
            });
    }

    private function sincronizarEstadoEntrega(Orden $orden): string
    {
        $orden->loadMissing(['entrega', 'detalles']);
        $entrega = $orden->entrega;

        if (! $entrega) {
            return 'PENDIENTE';
        }

        if ($orden->estado === 'CANCELADA' && $entrega->estado_entrega !== 'CANCELADA') {
            $entrega->update(['estado_entrega' => 'CANCELADA', 'cancelada_at' => $entrega->cancelada_at ?? now()]);
            return 'CANCELADA';
        }

        if (in_array($entrega->estado_entrega, self::ESTADOS_TERMINALES, true)) {
            return $entrega->estado_entrega;
        }

        $activos = $orden->detalles->where('estado', '!=', 'CANCELADO');
        $nuevo = 'PENDIENTE';

        if ($entrega->confirmada_at && $activos->isNotEmpty()) {
            $todosListos = $activos->every(fn (OrdenDetalle $detalle) => in_array($detalle->estado, ['LISTO', 'RECOGIDO', 'ENTREGADO'], true));
            $hayActividad = $activos->contains(fn (OrdenDetalle $detalle) => in_array($detalle->estado, ['ACEPTADO', 'PREPARANDO', 'LISTO', 'RECOGIDO', 'ENTREGADO'], true));

            $nuevo = $todosListos ? 'LISTA' : ($hayActividad ? 'EN_PREPARACION' : 'PENDIENTE');
        }

        if ($entrega->estado_entrega !== $nuevo) {
            $entrega->update(['estado_entrega' => $nuevo]);
        }

        return $nuevo;
    }

    private function pagado(Orden $orden): float
    {
        if ($orden->relationLoaded('pagos')) {
            return round((float) $orden->pagos->where('estado', 'REGISTRADO')->sum('total_pagado'), 2);
        }

        return round((float) $orden->pagos()->where('estado', 'REGISTRADO')->sum('total_pagado'), 2);
    }

    private function estadoPago(Orden $orden): string
    {
        return max(0, round((float) $orden->total - $this->pagado($orden), 2)) <= 0.009 && (float) $orden->total > 0
            ? 'PAGADO'
            : 'PENDIENTE';
    }

    /**
     * @return array<string, int>
     */
    private function metricas(): array
    {
        $inicioHoy = today()->startOfDay();
        $finHoy = $inicioHoy->copy()->addDay();

        $row = DB::table('orden_entregas as oe')
            ->join('ordenes as o', 'o.id', '=', 'oe.orden_id')
            ->where('o.tipo_servicio', self::TIPO_SERVICIO)
            ->whereNotNull('oe.confirmada_at')
            ->selectRaw("SUM(CASE WHEN oe.estado_entrega = 'PENDIENTE' THEN 1 ELSE 0 END) AS pendientes")
            ->selectRaw("SUM(CASE WHEN oe.estado_entrega = 'EN_PREPARACION' THEN 1 ELSE 0 END) AS preparacion")
            ->selectRaw("SUM(CASE WHEN oe.estado_entrega = 'LISTA' THEN 1 ELSE 0 END) AS listas")
            ->selectRaw("SUM(CASE WHEN oe.estado_entrega <> 'CANCELADA' AND o.saldo_pendiente > 0.009 THEN 1 ELSE 0 END) AS por_cobrar")
            ->selectRaw("SUM(CASE WHEN oe.estado_entrega = 'ENTREGADA' AND oe.entregada_at >= ? AND oe.entregada_at < ? THEN 1 ELSE 0 END) AS entregadas_hoy", [$inicioHoy, $finHoy])
            ->first();

        return [
            'pendientes' => (int) ($row->pendientes ?? 0),
            'preparacion' => (int) ($row->preparacion ?? 0),
            'listas' => (int) ($row->listas ?? 0),
            'por_cobrar' => (int) ($row->por_cobrar ?? 0),
            'entregadas_hoy' => (int) ($row->entregadas_hoy ?? 0),
        ];
    }

    private function firmaPanel(): string
    {
        // One compact SQL round-trip replaces loading up to 100 orders plus
        // their delivery, detail and payment collections every few seconds.
        $row = DB::selectOne(<<<'SQL'
SELECT
    (SELECT COUNT(*)
       FROM ordenes o
       INNER JOIN orden_entregas oe ON oe.orden_id = o.id
      WHERE o.tipo_servicio = 'SERVICIO_A_DOMICILIO'
        AND oe.confirmada_at IS NOT NULL) AS total_ordenes,
    (SELECT MAX(o.updated_at)
       FROM ordenes o
       INNER JOIN orden_entregas oe ON oe.orden_id = o.id
      WHERE o.tipo_servicio = 'SERVICIO_A_DOMICILIO'
        AND oe.confirmada_at IS NOT NULL) AS orden_updated_at,
    (SELECT MAX(oe.updated_at)
       FROM orden_entregas oe
       INNER JOIN ordenes o ON o.id = oe.orden_id
      WHERE o.tipo_servicio = 'SERVICIO_A_DOMICILIO'
        AND oe.confirmada_at IS NOT NULL) AS entrega_updated_at,
    (SELECT MAX(od.updated_at)
       FROM orden_detalles od
       INNER JOIN ordenes o ON o.id = od.orden_id
       INNER JOIN orden_entregas oe ON oe.orden_id = o.id
      WHERE o.tipo_servicio = 'SERVICIO_A_DOMICILIO'
        AND oe.confirmada_at IS NOT NULL) AS detalle_updated_at,
    (SELECT MAX(p.updated_at)
       FROM pagos p
       INNER JOIN ordenes o ON o.id = p.orden_id
       INNER JOIN orden_entregas oe ON oe.orden_id = o.id
      WHERE o.tipo_servicio = 'SERVICIO_A_DOMICILIO'
        AND oe.confirmada_at IS NOT NULL) AS pago_updated_at
SQL);

        return sha1(json_encode([
            (int) ($row->total_ordenes ?? 0),
            $row->orden_updated_at ?? null,
            $row->entrega_updated_at ?? null,
            $row->detalle_updated_at ?? null,
            $row->pago_updated_at ?? null,
        ], JSON_THROW_ON_ERROR));
    }

    private function contenidoTicketRepartidor(Orden $orden): array
    {
        $orden->loadMissing(['entrega', 'detalles.producto', 'detalles.modificadores', 'pagos.detalles.metodoPago']);
        $pagado = $this->pagado($orden);
        $pagoCompleto = $this->estadoPago($orden) === 'PAGADO';
        $pagaCon = $orden->entrega?->paga_con !== null ? (float) $orden->entrega->paga_con : null;

        return [
            'folio' => $orden->folio,
            'fecha' => now()->format('d/m/Y'),
            'hora' => now()->format('g:i A'),
            'cliente' => $orden->cliente_nombre,
            'telefono' => $orden->cliente_telefono,
            'direccion' => [
                'calle' => $orden->entrega?->calle,
                'numero' => $orden->entrega?->numero,
                'entre_calles' => $orden->entrega?->entre_calles,
                'referencias' => $orden->entrega?->referencias,
            ],
            'items' => $orden->detalles
                ->where('estado', '!=', 'CANCELADO')
                ->map(fn (OrdenDetalle $detalle) => [
                    'cantidad' => (int) $detalle->cantidad,
                    'producto' => $detalle->producto?->nombre,
                    'precio_unitario' => (float) $detalle->precio_unitario,
                    'total' => round((float) $detalle->precio_unitario * (int) $detalle->cantidad - (float) $detalle->descuento, 2),
                    'nota' => $detalle->observaciones,
                    'modificadores' => $detalle->modificadores_resumen ?? [],
                ])->values()->all(),
            'totales' => [
                'subtotal' => (float) $orden->subtotal,
                'descuento' => (float) $orden->descuento,
                'total' => (float) $orden->total,
            ],
            'pago' => [
                'estado' => $pagoCompleto ? 'PAGADO' : 'PENDIENTE',
                'pagado' => $pagado,
                'saldo' => max(0, round((float) $orden->total - $pagado, 2)),
                'paga_con' => $pagaCon,
                'cambio_estimado' => ! $pagoCompleto && $pagaCon !== null ? max(0, round($pagaCon - (float) $orden->total, 2)) : 0,
                'metodos' => $orden->pagos
                    ->where('estado', 'REGISTRADO')
                    ->flatMap(fn ($pago) => $pago->detalles)
                    ->map(fn ($detalle) => [
                        'nombre' => $detalle->metodoPago?->nombre,
                        'monto' => (float) $detalle->monto,
                    ])->values()->all(),
            ],
        ];
    }

    private function registrarMovimiento(Request $request, string $accion, Orden $orden, ?array $anteriores = null, ?array $nuevos = null): void
    {
        MovimientoSistema::query()->create([
            'user_id' => $request->user()?->id,
            'accion' => $accion,
            'modulo' => 'ORDENES_PARA_LLEVAR',
            'registro_tipo' => Orden::class,
            'registro_id' => $orden->id,
            'datos_anteriores' => $anteriores,
            'datos_nuevos' => $nuevos,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
        ]);
    }

    private function limpiarBorradoresAbandonados(): void
    {
        if (! Cache::add('takeout:cleanup-drafts', 1, now()->addMinutes(10))) {
            return;
        }

        Orden::query()
            ->where('tipo_servicio', self::TIPO_SERVICIO)
            ->where('created_at', '<', now()->subDay())
            ->whereHas('entrega', fn ($q) => $q->whereNull('confirmada_at'))
            ->whereDoesntHave('pagos')
            ->whereDoesntHave('detalles', fn ($q) => $q->where('estado', '!=', 'PENDIENTE'))
            ->limit(50)
            ->get()
            ->each(fn (Orden $orden) => $orden->delete());
    }
}
