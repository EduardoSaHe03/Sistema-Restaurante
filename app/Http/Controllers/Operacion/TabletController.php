<?php

namespace App\Http\Controllers\Operacion;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\EstacionPreparacion;
use App\Models\Mesa;
use App\Models\MetodoPago;
use App\Models\MovimientoCaja;
use App\Models\MovimientoSistema;
use App\Models\Notificacion;
use App\Models\OrderItemStationStatus;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Ticket;
use App\Models\User;
use App\Services\InventarioService;
use App\Services\PreparationStationService;
use App\Support\SafeRealtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class TabletController extends Controller
{
    public function __construct(
        private InventarioService $inventario,
        private PreparationStationService $stations,
    )
    {
    }

    public function mesero(Request $request, string $currentTeam): View
    {
        $user = $request->user();
        $esAdministrador = $user->tieneRol('ADMINISTRADOR');

        $areas = Area::query()
            ->where('activa', true)
            ->with(['mesas' => function ($query) use ($user, $esAdministrador) {
                $query
                    ->where('activa', true)
                    ->when(! $esAdministrador, fn ($query) => $query->where(function ($query) use ($user) {
                        $query
                            ->where(function ($query) {
                                $query
                                    ->where('estado', 'DISPONIBLE')
                                    ->whereDoesntHave('ordenes', fn ($orderQuery) => $orderQuery->abiertas());
                            })
                            ->orWhereHas('ordenes', fn ($orderQuery) => $orderQuery
                                ->abiertas()
                                ->where('mesero_id', $user->id));
                    }))
                    ->with(['ordenes' => fn ($orderQuery) => $orderQuery
                        ->abiertas()
                        ->select(['id', 'mesa_id', 'mesero_id', 'estado'])
                        ->withSum([
                            'detalles as pendientes_cantidad' => fn ($detailQuery) => $detailQuery
                                ->where('estado', 'PENDIENTE'),
                        ], 'cantidad')
                        ->with(['mesero:id,name'])
                        ->latest('id')])
                    ->orderBy('numero');
            }])
            ->orderBy('orden')
            ->get();

        return view('tablet.mesero.index', [
            'areas' => $areas,
            'cajaAbierta' => $this->cajaAbierta(),
        ]);
    }

    public function mesa(Request $request, string $currentTeam, Mesa $mesa): View
    {
        $mesa->load('area');

        $orden = $mesa->ordenes()
            ->abiertas()
            ->with([
                'mesero:id,name',
                'detalles.producto:id,categoria_id,estacion_preparacion_id,nombre,precio,imagen_path',
                'detalles.estacionPreparacion:id,codigo,nombre',
                'detalles.modificadores',
            ])
            ->latest('id')
            ->first();

        if ($orden) {
            $productosPendientesIds = $orden->detalles
                ->where('estado', 'PENDIENTE')
                ->pluck('producto_id')
                ->filter()
                ->unique()
                ->values();

            if ($productosPendientesIds->isNotEmpty()) {
                $productosPendientes = Producto::query()
                    ->whereKey($productosPendientesIds)
                    ->with(['modificadores' => fn ($query) => $query
                        ->where('modificadores.activo', true)
                        ->wherePivot('activo', true)
                        ->with(['opciones' => fn ($query) => $query
                            ->where('activo', true)
                            ->orderBy('orden')
                            ->orderBy('id')])
                        ->orderBy('producto_modificadores.orden')])
                    ->get()
                    ->keyBy('id');

                foreach ($orden->detalles as $detalle) {
                    if ($detalle->estado !== 'PENDIENTE' || ! $detalle->producto) {
                        continue;
                    }

                    $productoConOpciones = $productosPendientes->get($detalle->producto_id);

                    if ($productoConOpciones) {
                        $detalle->producto->setRelation('modificadores', $productoConOpciones->modificadores);
                    }
                }
            }
        }

        $this->autorizarMesaParaMesero($request, $mesa, $orden);
        $modoConsulta = $orden
            && ! $request->user()->tieneRol('ADMINISTRADOR')
            && (int) $orden->mesero_id !== (int) $request->user()->id;

        $categorias = $this->categoriasDisponibles();

        return view('tablet.mesero.mesa', [
            'mesa' => $mesa,
            'orden' => $orden,
            'categorias' => $categorias,
            'cajaAbierta' => $this->cajaAbierta(),
            'modoConsulta' => $modoConsulta,
        ]);
    }

    public function servicioRapido(Request $request, string $currentTeam): View
    {
        return $this->vistaServicioRapido($request, null);
    }

    public function servicioRapidoAdmin(Request $request, string $currentTeam): View
    {
        return $this->vistaServicioRapido($request, null, true);
    }

    public function servicioRapidoOrden(Request $request, string $currentTeam, Orden $orden): View
    {
        $this->autorizarOrdenServicioRapido($request, $orden);

        return $this->vistaServicioRapido($request, $orden);
    }

    public function servicioRapidoOrdenAdmin(Request $request, string $currentTeam, Orden $orden): View
    {
        $this->autorizarOrdenServicioRapido($request, $orden);

        return $this->vistaServicioRapido($request, $orden, true);
    }

    public function crearServicioRapido(Request $request, string $currentTeam): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

        $data = $request->validate([
            'cliente_nombre' => ['nullable', 'string', 'max:120'],
            'cliente_telefono' => ['nullable', 'string', 'max:30'],
        ]);

        $orden = Orden::query()->create([
            'folio' => $this->nuevoFolioServicioRapido(),
            'mesa_id' => null,
            'mesero_id' => $request->user()->id,
            'cliente_nombre' => filled($data['cliente_nombre'] ?? null) ? $data['cliente_nombre'] : 'Cliente mostrador',
            'cliente_telefono' => $data['cliente_telefono'] ?? null,
            'tipo_servicio' => 'PARA_LLEVAR',
            'numero_personas' => 1,
            'estado' => 'BORRADOR',
            'subtotal' => 0,
            'impuestos' => 0,
            'total' => 0,
            'saldo_pendiente' => 0,
            'abierta_at' => now(),
            'creado_por_id' => $request->user()->id,
        ]);

        return redirect()
            ->route($request->routeIs('admin.*') ? 'admin.servicio-rapido.orden' : 'mesero.servicio-rapido.orden', ['current_team' => $currentTeam, 'orden' => $orden])
            ->with('status', "Pedido rapido {$orden->folio} creado.");
    }

    public function crearServicioRapidoAdmin(Request $request, string $currentTeam): RedirectResponse
    {
        return $this->crearServicioRapido($request, $currentTeam);
    }

    public function abrirMesa(Request $request, string $currentTeam, Mesa $mesa): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

        $data = $request->validate([
            'numero_personas' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $orden = DB::transaction(function () use ($request, $mesa, $data) {
            $mesaBloqueada = Mesa::query()
                ->whereKey($mesa->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ordenAbierta = $mesa->ordenes()->abiertas()->latest('id')->first();

            if ($ordenAbierta) {
                $this->autorizarMesaParaMesero($request, $mesaBloqueada, $ordenAbierta);

                $mesaBloqueada->update([
                    'estado' => 'OCUPADA',
                    'mesero_id' => $ordenAbierta->mesero_id,
                    'abierta_at' => $mesaBloqueada->abierta_at ?? $ordenAbierta->abierta_at ?? now(),
                ]);

                return $ordenAbierta;
            }

            $this->autorizarMesaParaMesero($request, $mesaBloqueada);

            $orden = Orden::query()->create([
                'folio' => $this->nuevoFolio($mesaBloqueada),
                'mesa_id' => $mesaBloqueada->id,
                'mesero_id' => $request->user()->id,
                'numero_personas' => $data['numero_personas'],
                'tiempo_actual' => 2,
                'estado' => 'BORRADOR',
                'subtotal' => 0,
                'impuestos' => 0,
                'total' => 0,
                'saldo_pendiente' => 0,
                'abierta_at' => now(),
                'creado_por_id' => $request->user()->id,
            ]);

            $mesaBloqueada->update([
                'estado' => 'OCUPADA',
                'mesero_id' => $request->user()->id,
                'abierta_at' => now(),
            ]);

            return $orden;
        });

        $this->notifyRealtimeForOrder($orden, 'mesa_abierta');

        return redirect()
            ->route('mesero.mesa', ['current_team' => $currentTeam, 'mesa' => $mesa]);
    }

    public function agregarProducto(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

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

        abort_unless($orden->mesero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);
        abort_if(in_array($orden->estado, ['PAGADA', 'CANCELADA'], true), 403, 'Esta orden ya esta cerrada.');
        abort_if(
            $orden->estado === 'CUENTA_SOLICITADA' && ! $request->user()->tieneRol('ADMINISTRADOR'),
            403,
            'La cuenta ya fue solicitada. Pide al administrador o cajero reabrir/agregar productos.'
        );
        abort_unless($producto->activo && $producto->disponible, 422, "{$producto->nombre} no esta disponible.");

        $cantidad = (int) $data['cantidad'];
        $orden->refresh();
        $tiempoActual = max(1, min(3, (int) ($orden->tiempo_actual ?? 2)));
        $seleccionesModificadores = $this->resolverModificadoresPorUnidad($request, $producto, $cantidad);
        $observacionesUnidades = $this->resolverObservacionesPorUnidad($request, $cantidad, $data['observaciones'] ?? null);

        DB::transaction(function () use ($orden, $producto, $seleccionesModificadores, $observacionesUnidades, $tiempoActual) {
            $this->crearDetallesPendientesUnitarios($orden, $producto, $seleccionesModificadores, $observacionesUnidades, $tiempoActual);
            $this->recalcularOrden($orden);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_agregado');

        return $this->redirectToOrdenMesero($currentTeam, $orden)
            ->with('status', "{$producto->nombre} agregado.");
    }

    public function actualizarTiempo(Request $request, string $currentTeam, Orden $orden): RedirectResponse|JsonResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

        $data = $request->validate([
            'tiempo' => ['required', 'integer', 'in:1,2,3'],
        ]);

        abort_unless($orden->mesero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);
        abort_if(in_array($orden->estado, ['CUENTA_SOLICITADA', 'PAGADA', 'CANCELADA'], true), 403, 'Esta orden ya no permite cambiar el tiempo.');

        $tiempo = (int) $data['tiempo'];
        $orden->forceFill(['tiempo_actual' => $tiempo])->save();

        $etiqueta = match ($tiempo) {
            2 => 'Segundo tiempo',
            3 => 'Tercer tiempo',
            default => 'Primer tiempo',
        };

        $this->notifyRealtimeForOrder($orden, 'tiempo_actualizado');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'tiempo' => $tiempo,
                'etiqueta' => $etiqueta,
            ]);
        }

        return $this->redirectToOrdenMesero($currentTeam, $orden)
            ->with('status', "Tiempo actualizado: {$etiqueta}.");
    }

    public function actualizarDetalle(Request $request, string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

        $data = $request->validate([
            'accion' => ['nullable', 'in:incrementar,decrementar'],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:99'],
            'observaciones' => ['nullable', 'string', 'max:255'],
            'observaciones_unidades' => ['nullable', 'array'],
            'modificadores' => ['nullable', 'array'],
            'modificadores_unidades' => ['nullable', 'array'],
        ]);
        $actualizarObservaciones = $request->has('observaciones');
        $actualizarOpciones = $request->has('modificadores') || $request->has('modificadores_unidades');

        $this->autorizarDetallePendiente($request, $orden, $detalle);

        DB::transaction(function () use ($request, $orden, $detalle, $data, $actualizarObservaciones, $actualizarOpciones) {
            $ordenBloqueada = Orden::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();
            $detalleBloqueado = OrdenDetalle::query()->whereKey($detalle->id)->lockForUpdate()->firstOrFail();
            $this->autorizarDetallePendiente($request, $ordenBloqueada, $detalleBloqueado);

            $cantidad = (int) $detalleBloqueado->cantidad;
            $nuevaCantidad = match ($data['accion'] ?? null) {
                'incrementar' => $cantidad + 1,
                'decrementar' => $cantidad - 1,
                default => (int) ($data['cantidad'] ?? $cantidad),
            };

            if ($nuevaCantidad <= 0) {
                $detalleBloqueado->delete();
            } elseif ($actualizarOpciones) {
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
                    ->findOrFail($detalleBloqueado->producto_id);

                $seleccionesModificadores = $this->resolverModificadoresPorUnidad($request, $producto, $nuevaCantidad);
                $observacionesUnidades = $this->resolverObservacionesPorUnidad($request, $nuevaCantidad, $data['observaciones'] ?? $detalleBloqueado->observaciones);
                $tiempoServicio = max(1, min(3, (int) ($detalleBloqueado->tiempo_servicio ?? $ordenBloqueada->tiempo_actual ?? 2)));

                $detalleBloqueado->modificadores()->delete();
                $detalleBloqueado->delete();
                $this->crearDetallesPendientesUnitarios($ordenBloqueada, $producto, $seleccionesModificadores, $observacionesUnidades, $tiempoServicio);
            } else {
                $detalleBloqueado->update([
                    'cantidad' => $nuevaCantidad,
                    'observaciones' => $actualizarObservaciones ? ($data['observaciones'] ?? null) : $detalleBloqueado->observaciones,
                    'total' => $this->totalDetalle(
                        (float) $detalleBloqueado->precio_unitario,
                        $nuevaCantidad,
                        (float) $detalleBloqueado->impuesto_porcentaje
                    ),
                ]);
            }

            $this->recalcularOrden($ordenBloqueada);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_actualizado');

        return $this->redirectToOrdenMesero($currentTeam, $orden)
            ->with('status', $actualizarOpciones ? 'Producto reconfigurado.' : ($actualizarObservaciones ? 'Nota actualizada.' : 'Producto actualizado.'));
    }

    public function eliminarDetalle(Request $request, string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

        $this->autorizarDetallePendiente($request, $orden, $detalle);

        DB::transaction(function () use ($request, $orden, $detalle) {
            $ordenBloqueada = Orden::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();
            $detalleBloqueado = OrdenDetalle::query()->whereKey($detalle->id)->lockForUpdate()->firstOrFail();
            $this->autorizarDetallePendiente($request, $ordenBloqueada, $detalleBloqueado);

            $detalleBloqueado->delete();

            $this->recalcularOrden($ordenBloqueada);
        });

        $this->notifyRealtimeForOrder($orden, 'producto_eliminado');

        return $this->redirectToOrdenMesero($currentTeam, $orden);
    }

    public function enviarOrden(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

        abort_unless($orden->mesero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);
        abort_if(in_array($orden->estado, ['CUENTA_SOLICITADA', 'PAGADA', 'CANCELADA'], true), 403, 'Esta orden ya no permite enviar productos.');

        $resultadoEnvio = DB::transaction(function () use ($orden): array {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->lockForUpdate()
                ->firstOrFail();

            $pendientes = $ordenBloqueada->detalles()
                ->where('estado', 'PENDIENTE')
                ->with(['estacionPreparacion', 'producto.preparationStations'])
                ->lockForUpdate()
                ->get();

            if ($pendientes->isEmpty()) {
                return ['total' => 0, 'cocina' => 0, 'barra' => 0];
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
                'tiempo_actual' => 2,
            ]);

            $this->recalcularOrden($ordenBloqueada);

            return [
                'total' => (int) $pendientes->sum(fn (OrdenDetalle $detalle) => (int) $detalle->cantidad),
                'cocina' => $conteoDestinos['cocina'],
                'barra' => $conteoDestinos['barra'],
                'stations' => collect($stations)->map(fn (EstacionPreparacion $station) => $station->codigo)->values()->all(),
            ];
        });

        if ($resultadoEnvio['total'] === 0) {
            return $this->redirectToOrdenMesero($currentTeam, $orden)
                ->with('error', 'No hay productos nuevos por enviar.');
        }

        if ($resultadoEnvio['cocina'] > 0) {
            SafeRealtime::kds('COCINA', 'nueva_comanda');
            SafeRealtime::kds('ESTACION_1', 'nueva_comanda');
        }

        if ($resultadoEnvio['barra'] > 0) {
            SafeRealtime::kds('BARRA', 'nueva_comanda');
        }

        foreach ($resultadoEnvio['stations'] ?? [] as $stationCode) {
            SafeRealtime::kds($stationCode, 'nueva_comanda');
        }

        $this->notifyRealtimeForOrder($orden, 'orden_enviada');

        $mensajeEnvio = "Enviado correctamente a Cocina: {$resultadoEnvio['cocina']} / Barra: {$resultadoEnvio['barra']}.";

        // En consumo dentro del restaurante (mesa fisica o cuenta sin mesa),
        // al terminar de enviar la ronda regresamos al modulo de Mesas.
        // Servicio rapido / para llevar conserva su flujo actual.
        $orden->refresh();

        if ($orden->tipo_servicio !== 'PARA_LLEVAR') {
            return redirect()
                ->route('mesero.index', ['current_team' => $currentTeam])
                ->with('status', $mensajeEnvio);
        }

        return $this->redirectToOrdenMesero($currentTeam, $orden)
            ->with('status', $mensajeEnvio);
    }

    public function repetirUltimaRonda(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

        abort_unless($orden->mesero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);
        abort_if(in_array($orden->estado, ['CUENTA_SOLICITADA', 'PAGADA', 'CANCELADA'], true), 403, 'Esta orden ya no permite repetir productos.');

        $duplicados = DB::transaction(function () use ($orden): int {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ultimoEnvio = (int) $ordenBloqueada->detalles()
                ->where('estado', '!=', 'PENDIENTE')
                ->where('estado', '!=', 'CANCELADO')
                ->max('numero_envio');

            if ($ultimoEnvio <= 0) {
                return 0;
            }

            $detalles = $ordenBloqueada->detalles()
                ->where('numero_envio', $ultimoEnvio)
                ->where('estado', '!=', 'CANCELADO')
                ->with('modificadores')
                ->orderBy('id')
                ->get();

            foreach ($detalles as $detalle) {
                $nuevo = $ordenBloqueada->detalles()->create([
                    'producto_id' => $detalle->producto_id,
                    'estacion_preparacion_id' => $detalle->estacion_preparacion_id,
                    'cantidad' => (int) $detalle->cantidad,
                    'precio_unitario' => (float) $detalle->precio_unitario,
                    'impuesto_porcentaje' => 0,
                    'total' => $this->totalDetalle((float) $detalle->precio_unitario, (int) $detalle->cantidad, 0),
                    'estado' => 'PENDIENTE',
                    'tiempo_servicio' => max(1, min(3, (int) ($ordenBloqueada->tiempo_actual ?? 2))),
                    'observaciones' => $detalle->observaciones,
                    'modificadores_resumen' => $detalle->modificadores_resumen,
                ]);

                foreach ($detalle->modificadores as $modificador) {
                    $nuevo->modificadores()->create([
                        'modificador_id' => $modificador->modificador_id,
                        'modificador_opcion_id' => $modificador->modificador_opcion_id,
                        'nombre_modificador' => $modificador->nombre_modificador,
                        'nombre_opcion' => $modificador->nombre_opcion,
                        'precio_delta' => $modificador->precio_delta,
                        'cantidad' => $modificador->cantidad,
                    ]);
                }

                $nuevo = $nuevo->fresh(['producto.inventarioItem', 'producto.recetas.item', 'modificadores.opcion.inventarioItem']);
                $nuevo->forceFill(array_merge([
                    'inventario_receta_snapshot' => $this->inventario->prepararSnapshotDetalle($nuevo),
                ], $this->inventario->prepararSnapshotFinancieroDetalle($nuevo)))->save();
            }

            $this->recalcularOrden($ordenBloqueada);

            return (int) $detalles->sum(fn (OrdenDetalle $detalle) => (int) $detalle->cantidad);
        });

        if ($duplicados > 0) {
            $this->notifyRealtimeForOrder($orden, 'ronda_repetida');
        }

        return $this->redirectToOrdenMesero($currentTeam, $orden)
            ->with($duplicados > 0 ? 'status' : 'error', $duplicados > 0
                ? "Ultima ronda repetida: {$duplicados} producto(s) agregados para revisar."
                : 'No hay una ronda enviada para repetir.');
    }

    public function solicitarCuenta(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);

        abort_unless($orden->mesero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);

        DB::transaction(function () use ($orden): void {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with(['mesa', 'detalles'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(in_array($ordenBloqueada->estado, ['PAGADA', 'CANCELADA'], true), 403, 'Esta orden ya esta cerrada.');

            if ($ordenBloqueada->detalles->where('estado', 'PENDIENTE')->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'orden' => 'Envia o elimina los productos nuevos antes de solicitar la cuenta.',
                ]);
            }

            $activos = $ordenBloqueada->detalles->where('estado', '!=', 'CANCELADO');
            $enProceso = $activos->whereIn('estado', ['PENDIENTE', 'ENVIADO', 'ACEPTADO', 'PREPARANDO']);

            if ($activos->isEmpty()) {
                throw ValidationException::withMessages([
                    'orden' => 'Agrega productos antes de solicitar la cuenta.',
                ]);
            }

            if ($enProceso->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'orden' => 'Espera a que cocina/barra marque todo como listo antes de solicitar la cuenta.',
                ]);
            }

            $ordenBloqueada->update([
                'estado' => 'CUENTA_SOLICITADA',
                'cuenta_solicitada_at' => now(),
            ]);

            $ordenBloqueada->mesa?->update([
                'estado' => 'CUENTA_SOLICITADA',
            ]);

            $this->notificarCuentaSolicitada($ordenBloqueada);
        });

        $this->notifyRealtimeForOrder($orden, 'cuenta_solicitada');

        return $this->redirectToOrdenMesero($currentTeam, $orden)
            ->with('status', 'Cuenta solicitada. Caja ya puede cobrar la orden.');
    }

    public function cobrarServicioRapido(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->asegurarCajaAbiertaParaMesero($request);
        $this->autorizarOrdenServicioRapido($request, $orden);

        $data = $request->validate([
            'metodo_pago_id' => ['nullable', 'integer', 'exists:metodos_pago,id'],
            'recibido' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'referencia' => ['nullable', 'string', 'max:120'],
        ]);

        $ticket = DB::transaction(function () use ($request, $orden, $data): Ticket {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with(['detalles.producto', 'detalles.estacionPreparacion', 'pagos.detalles'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->autorizarOrdenServicioRapido($request, $ordenBloqueada);

            if ($ordenBloqueada->estado === 'PAGADA') {
                $ticketExistente = $ordenBloqueada->tickets()
                    ->where('tipo', 'ORIGINAL')
                    ->latest('id')
                    ->first();

                if ($ticketExistente) {
                    return $ticketExistente;
                }
            }

            abort_if($ordenBloqueada->estado === 'CANCELADA', 403, 'Este pedido ya esta cancelado.');

            $detallesActivos = $ordenBloqueada->detalles->where('estado', '!=', 'CANCELADO');

            if ($detallesActivos->isEmpty()) {
                throw ValidationException::withMessages([
                    'orden' => 'Agrega productos antes de cobrar e imprimir.',
                ]);
            }

            $this->enviarPendientesBloqueados($ordenBloqueada);
            $ordenBloqueada->refresh()->load(['detalles.producto', 'detalles.estacionPreparacion', 'pagos.detalles']);
            $this->recalcularOrden($ordenBloqueada);
            $ordenBloqueada->refresh()->load(['detalles.producto', 'detalles.estacionPreparacion', 'pagos.detalles']);

            $total = round((float) $ordenBloqueada->total, 2);
            $pagadoAntes = (float) $ordenBloqueada->pagos()->where('estado', 'REGISTRADO')->sum('total_pagado');
            $saldo = max(0, round($total - $pagadoAntes, 2));

            if ($saldo <= 0.009) {
                $ordenBloqueada->update([
                    'estado' => 'PAGADA',
                    'saldo_pendiente' => 0,
                    'cerrada_at' => $ordenBloqueada->cerrada_at ?? now(),
                ]);

                return $ordenBloqueada->tickets()
                    ->where('tipo', 'ORIGINAL')
                    ->latest('id')
                    ->first()
                    ?? $this->crearTicketServicioRapido($ordenBloqueada, null, $request->user()->id);
            }

            $caja = $this->cajaOperativaParaUsuario($request);
            $metodo = $this->metodoPagoServicioRapido($data['metodo_pago_id'] ?? null);
            $recibido = filled($data['recibido'] ?? null) ? (int) $data['recibido'] : (int) ceil($saldo);

            if ($metodo->requiere_referencia && blank($data['referencia'] ?? null)) {
                throw ValidationException::withMessages([
                    'referencia' => "El metodo {$metodo->nombre} requiere referencia.",
                ]);
            }

            if ($recibido + 0.01 < $saldo) {
                throw ValidationException::withMessages([
                    'recibido' => 'El dinero recibido no puede ser menor al total.',
                ]);
            }

            if (strtoupper($metodo->codigo) !== 'EFECTIVO') {
                if ($recibido !== (int) ceil($saldo)) {
                    throw ValidationException::withMessages([
                        'recibido' => 'Para tarjeta o transferencia, el monto pagado debe ser igual al total.',
                    ]);
                }

                $recibido = $saldo;
            }

            $pago = Pago::query()->create([
                'orden_id' => $ordenBloqueada->id,
                'caja_id' => $caja->id,
                'cajero_id' => $request->user()->id,
                'folio' => $this->folioPagoServicioRapido(),
                'estado' => 'REGISTRADO',
                'subtotal' => (float) $ordenBloqueada->subtotal,
                'descuento' => (float) $ordenBloqueada->descuento,
                'propina' => (float) $ordenBloqueada->propina,
                'total_pagado' => $saldo,
                'cambio' => max(0, round($recibido - $saldo, 2)),
                'pagado_at' => now(),
            ]);

            $detallePago = $pago->detalles()->create([
                'metodo_pago_id' => $metodo->id,
                'monto' => $saldo,
                'recibido' => $recibido,
                'cambio' => max(0, round($recibido - $saldo, 2)),
                'referencia' => $data['referencia'] ?? null,
            ]);

            MovimientoCaja::query()->create([
                'caja_id' => $caja->id,
                'pago_id' => $pago->id,
                'orden_id' => $ordenBloqueada->id,
                'user_id' => $request->user()->id,
                'metodo_pago_id' => $detallePago->metodo_pago_id,
                'tipo' => 'VENTA',
                'monto' => $saldo,
                'concepto' => "Pago rapido {$pago->folio} de orden {$ordenBloqueada->folio}",
                'referencia' => $detallePago->referencia,
            ]);

            $ordenBloqueada->update([
                'cajero_id' => $request->user()->id,
                'estado' => 'PAGADA',
                'saldo_pendiente' => 0,
                'cerrada_at' => now(),
            ]);

            return $this->crearTicketServicioRapido($ordenBloqueada->fresh(['detalles.producto', 'pagos.detalles']), $pago->fresh(['detalles.metodoPago']), $request->user()->id);
        });

        $routeName = $request->routeIs('admin.*') ? 'admin.servicio-rapido.ticket' : 'mesero.servicio-rapido.ticket';

        return redirect()
            ->route($routeName, ['current_team' => $currentTeam, 'ticket' => $ticket, 'autoprint' => 1])
            ->with('status', 'Pedido cobrado. Imprimiendo ticket.');
    }

    public function cancelarServicioRapido(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        $this->autorizarOrdenServicioRapido($request, $orden);

        $data = $request->validate([
            'motivo_cancelacion' => ['required', 'string', 'max:255'],
        ]);

        $stationCodes = DB::transaction(function () use ($request, $orden, $data): array {
            $ordenBloqueada = Orden::query()
                ->whereKey($orden->id)
                ->with(['detalles.stationStatuses.station'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->autorizarOrdenServicioRapido($request, $ordenBloqueada);

            if ($ordenBloqueada->estado === 'CANCELADA') {
                throw ValidationException::withMessages([
                    'orden' => 'Este pedido ya esta cancelado.',
                ]);
            }

            abort_if($ordenBloqueada->estado === 'PAGADA', 403, 'Este pedido ya esta pagado.');

            $motivo = trim($data['motivo_cancelacion']);
            $userId = (int) $request->user()->id;
            $stationCodes = [];

            foreach ($ordenBloqueada->detalles->where('estado', '!=', 'CANCELADO') as $detalle) {
                $estadoAnterior = $detalle->estado;
                $stationCodes = array_merge(
                    $stationCodes,
                    $detalle->stationStatuses->pluck('station.codigo')->filter()->all()
                );

                $this->inventario->registrarCancelacionPreparada($detalle, (int) $detalle->cantidad, $userId, $motivo);
                $this->inventario->liberarReservasDetalle($detalle, $userId, $motivo);
                $this->stations->cancelarDetalle($detalle, $userId);

                $detalle->update([
                    'estado' => 'CANCELADO',
                    'cancelado_at' => now(),
                    'cancelado_por_id' => $userId,
                    'motivo_cancelacion' => $motivo,
                ]);

                $detalle->historialEstados()->create([
                    'estado_anterior' => $estadoAnterior,
                    'estado_nuevo' => 'CANCELADO',
                    'user_id' => $userId,
                    'motivo' => $motivo,
                    'metadata' => ['orden_servicio_rapido_cancelada' => true],
                ]);
            }

            $estadoAnteriorOrden = $ordenBloqueada->estado;
            $ordenBloqueada->update([
                'estado' => 'CANCELADA',
                'subtotal' => 0,
                'impuestos' => 0,
                'descuento' => 0,
                'propina' => 0,
                'total' => 0,
                'saldo_pendiente' => 0,
                'cancelada_at' => now(),
                'cancelada_por_id' => $userId,
                'motivo_cancelacion' => $motivo,
            ]);

            $ordenBloqueada->historialEstados()->create([
                'estado_anterior' => $estadoAnteriorOrden,
                'estado_nuevo' => 'CANCELADA',
                'user_id' => $userId,
                'motivo' => $motivo,
                'metadata' => ['servicio_rapido' => true],
            ]);

            $this->registrarMovimiento($request, 'ORDEN_SERVICIO_RAPIDO_CANCELADA', 'SERVICIO_RAPIDO', $ordenBloqueada, ['estado' => $estadoAnteriorOrden], [
                'estado' => 'CANCELADA',
                'motivo' => $motivo,
            ]);

            return collect($stationCodes)->unique()->values()->all();
        });

        foreach ($stationCodes as $stationCode) {
            SafeRealtime::kds($stationCode, 'orden_cancelada');
        }

        $this->broadcastKitchenChange('orden_cancelada');
        SafeRealtime::kds('BARRA', 'orden_cancelada');
        SafeRealtime::kds('SALIDA', 'orden_cancelada');

        return redirect()
            ->route($request->routeIs('admin.*') ? 'admin.servicio-rapido' : 'mesero.servicio-rapido', ['current_team' => $currentTeam])
            ->with('status', "Pedido rapido {$orden->folio} cancelado.");
    }

    public function ticketServicioRapido(Request $request, string $currentTeam, Ticket $ticket): View
    {
        $ticket->load(['orden.mesa', 'orden.mesero', 'pago.detalles.metodoPago']);
        $orden = $ticket->orden;

        abort_unless($orden && $orden->mesa_id === null && $orden->tipo_servicio === 'PARA_LLEVAR', 404);
        abort_unless($orden->mesero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);

        return view('caja.ticket', ['ticket' => $ticket]);
    }

    public function cocina(string $currentTeam): View
    {
        return $this->kds($this->defaultKitchenStation(), 'tablet.kds.cocina');
    }

    public function cocinaEstacion(string $currentTeam, EstacionPreparacion $station): View
    {
        abort_unless($station->activa || $this->authenticatedUser()?->tieneRol('ADMINISTRADOR'), 404);

        return $this->kds($station, 'tablet.kds.cocina');
    }

    public function barra(string $currentTeam): View
    {
        return $this->kds($this->stationByCode('BARRA'), 'tablet.kds.barra');
    }

    public function tomarCocina(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        return $this->tomarEstacion($request, $currentTeam, $orden, $this->defaultKitchenStation(), 'cocina.index');
    }

    public function tomarCocinaEstacion(Request $request, string $currentTeam, EstacionPreparacion $station, Orden $orden): RedirectResponse
    {
        abort_unless($station->activa || $request->user()->tieneRol('ADMINISTRADOR'), 404);
        abort_if(strtoupper((string) $station->codigo) === 'ESTACION_2', 403, 'La Estacion 2 es solo visual y no puede tomar comandas.');

        return $this->tomarEstacion($request, $currentTeam, $orden, $station, 'cocina.estacion');
    }

    public function tomarBarra(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        return $this->tomarEstacion($request, $currentTeam, $orden, $this->stationByCode('BARRA'), 'barra.index');
    }

    public function completarCocina(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        return $this->completarEstacion($request, $currentTeam, $orden, $this->defaultKitchenStation(), 'cocina.index');
    }

    public function completarCocinaEstacion(Request $request, string $currentTeam, EstacionPreparacion $station, Orden $orden): RedirectResponse
    {
        abort_unless($station->activa || $request->user()->tieneRol('ADMINISTRADOR'), 404);
        abort_if(strtoupper((string) $station->codigo) === 'ESTACION_2', 403, 'La Estacion 2 es solo visual y no puede completar comandas.');

        return $this->completarEstacion($request, $currentTeam, $orden, $station, 'cocina.estacion');
    }

    public function completarDetalleCocinaEstacion(Request $request, string $currentTeam, EstacionPreparacion $station, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        abort_unless($station->activa || $request->user()->tieneRol('ADMINISTRADOR'), 404);
        abort_if(strtoupper((string) $station->codigo) !== 'ESTACION_1', 403, 'Solo la Estacion 1 puede completar productos.');
        abort_unless((int) $detalle->orden_id === (int) $orden->id, 404);

        $anterior = $detalle->estado;
        $statuses = $this->stations->marcarDetalleListo($orden, $detalle, $station, $request->user()->id);

        if ($statuses->isNotEmpty()) {
            $this->inventario->descontarDetalles(collect([$detalle->fresh()])->filter(fn (OrdenDetalle $item) => $item->estado === 'LISTO'), $orden, $request->user()->id);
            $this->registrarMovimiento($request, 'PRODUCTO_COMPLETADO', 'KDS', $detalle, ['estado' => $anterior], ['estado' => $detalle->fresh()->estado, 'estacion' => $station->codigo]);
            $this->actualizarEstadoOrdenPreparacion($orden);
            $this->broadcastKitchenChange('producto_completado');
            SafeRealtime::kds('SALIDA', 'producto_listo');
            $this->notifyRealtimeForOrder($orden, 'producto_completado');
        }

        return redirect()
            ->route('cocina.estacion', ['current_team' => $currentTeam, 'station' => $station->id, 'vista' => 'preparacion'])
            ->with($statuses->isNotEmpty() ? 'status' : 'error', $statuses->isNotEmpty() ? 'Producto completado.' : 'El producto ya estaba completado o no pertenece a esta comanda.');
    }

    public function regresarDetalleCocinaEstacion(Request $request, string $currentTeam, EstacionPreparacion $station, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        abort_unless($station->activa || $request->user()->tieneRol('ADMINISTRADOR'), 404);
        abort_if(strtoupper((string) $station->codigo) !== 'ESTACION_1', 403, 'Solo la Estacion 1 puede regresar productos.');
        abort_unless((int) $detalle->orden_id === (int) $orden->id, 404);

        $statuses = $this->stations->regresarDetallePendiente($orden, $detalle, $station, $request->user()->id);

        if ($statuses->isNotEmpty()) {
            $this->registrarMovimiento($request, 'PRODUCTO_REGRESADO_A_PREPARACION', 'KDS', $detalle, ['estado' => 'LISTO'], ['estado' => 'PREPARANDO', 'estacion' => $station->codigo]);
            $this->actualizarEstadoOrdenPreparacion($orden);
            $this->broadcastKitchenChange('producto_regresado');
            $this->notifyRealtimeForOrder($orden, 'producto_regresado');
        }

        return redirect()
            ->route('cocina.estacion', ['current_team' => $currentTeam, 'station' => $station->id, 'vista' => 'preparacion'])
            ->with($statuses->isNotEmpty() ? 'status' : 'error', $statuses->isNotEmpty() ? 'Producto regresado a preparacion.' : 'No se pudo regresar el producto.');
    }

    public function salidaCocina(string $currentTeam): View
    {
        $detalles = OrdenDetalle::query()
            ->where('estado', 'LISTO')
            ->whereHas('orden', fn ($query) => $query->where('tipo_servicio', '!=', 'SERVICIO_A_DOMICILIO'))
            ->with(['orden.mesa.area', 'orden.mesero', 'producto', 'estacionPreparacion', 'modificadores'])
            ->orderBy('listo_at')
            ->orderBy('id')
            ->get()
            ->groupBy('orden_id');

        return view('tablet.kds.salida', [
            'grupos' => $detalles,
            'codigoEstacion' => 'SALIDA',
        ]);
    }

    public function entregarDetalleSalida(Request $request, string $currentTeam, Orden $orden, OrdenDetalle $detalle): RedirectResponse
    {
        abort_unless((int) $detalle->orden_id === (int) $orden->id, 404);
        abort_if($orden->tipo_servicio === 'SERVICIO_A_DOMICILIO', 422, 'Las órdenes a domicilio se entregan desde el panel del administrador.');

        $entregado = $this->stations->marcarEntregado($orden, $detalle, $request->user()->id);

        if ($entregado) {
            $this->registrarMovimiento($request, 'PRODUCTO_ENTREGADO', 'SALIDA_COCINA', $detalle, ['estado' => 'LISTO'], ['estado' => 'ENTREGADO']);
            SafeRealtime::kds('SALIDA', 'producto_entregado');
            $this->notifyRealtimeForOrder($orden, 'producto_entregado');
        }

        return redirect()
            ->route('salida-cocina.index', ['current_team' => $currentTeam])
            ->with($entregado ? 'status' : 'error', $entregado ? 'Producto marcado como entregado.' : 'El producto ya no esta listo para entrega.');
    }

    public function completarBarra(Request $request, string $currentTeam, Orden $orden): RedirectResponse
    {
        return $this->completarEstacion($request, $currentTeam, $orden, $this->stationByCode('BARRA'), 'barra.index');
    }

    private function kds(EstacionPreparacion $station, string $view): View
    {
        $visibleStationIds = $this->stations->visibleStationIds($station);
        $soloVisual = strtoupper((string) $station->codigo) === 'ESTACION_2';
        $activeStatuses = $soloVisual
            ? ['EN_PREPARACION', 'CON_PROBLEMA']
            : ['NUEVO', 'EN_PREPARACION', 'CON_PROBLEMA'];

        $detalles = OrderItemStationStatus::query()
            ->whereIn('preparation_station_id', $visibleStationIds)
            ->where(function ($query) use ($activeStatuses) {
                $query->whereIn('status', $activeStatuses)
                    ->orWhere(function ($cancelledQuery) {
                        $cancelledQuery
                            ->where('status', 'CANCELADO')
                            ->where('updated_at', '>=', now()->subMinutes(30));
                    })
                    ->orWhere(function ($readyQuery) {
                        $readyQuery
                            ->where('status', 'LISTO')
                            ->where(function ($timeQuery) {
                                $timeQuery->where('ready_at', '>=', now()->subHours(2))
                                    ->orWhere('updated_at', '>=', now()->subHours(2));
                            });
                    });
            })
            ->with(['station', 'ordenDetalle.orden.mesa.area', 'ordenDetalle.orden.mesero', 'ordenDetalle.producto', 'ordenDetalle.modificadores'])
            ->orderBy('received_at')
            ->orderBy('id')
            ->get()
            ->map(function (OrderItemStationStatus $status) {
                $detalle = $status->ordenDetalle;
                $detalle->setAttribute('station_status', $status);
                $detalle->setAttribute('estado', match ($status->status) {
                    'NUEVO' => 'ENVIADO',
                    'CANCELADO' => 'CANCELADO',
                    'LISTO' => 'LISTO',
                    default => 'PREPARANDO',
                });
                $detalle->setAttribute('enviado_at', $status->received_at ?? $detalle->enviado_at);
                $detalle->setAttribute('aceptado_at', $status->started_at ?? $detalle->aceptado_at);
                $detalle->setAttribute('preparacion_iniciada_at', $status->started_at ?? $detalle->preparacion_iniciada_at);
                $detalle->setAttribute('listo_at', $status->ready_at ?? $detalle->listo_at);

                return $detalle;
            })
            ->unique('id')
            ->values()
            ->groupBy(fn (OrdenDetalle $detalle) => $detalle->orden_id.'-'.$detalle->numero_envio);

        return view($view, [
            'grupos' => $detalles,
            'codigoEstacion' => $station->codigo,
            'estacion' => $station,
            'stationRouteParam' => $station->id,
            'soloVisual' => $soloVisual,
            'tiempoObjetivoMinutos' => strtoupper((string) $station->codigo) === 'BARRA' ? 8 : 15,
        ]);
    }

    private function tomarEstacion(
        Request $request,
        string $currentTeam,
        Orden $orden,
        EstacionPreparacion $station,
        string $routeName
    ): RedirectResponse {
        $detalles = $this->stations
            ->marcarTomado($orden, $station, $request->integer('numero_envio'), $request->user()->id)
            ->pluck('ordenDetalle')
            ->filter();
        $tomados = $detalles->count();

        if ($tomados > 0 && ! in_array($orden->estado, ['PAGADA', 'CANCELADA'], true)) {
            $orden->update(['estado' => 'EN_PREPARACION']);
        }

        if ($tomados > 0) {
            $this->registrarMovimiento($request, 'COMANDA_ACEPTADA', 'KDS', $orden, ['estado' => $orden->getOriginal('estado')], ['estado' => 'EN_PREPARACION', 'estacion' => $station->codigo]);
            $this->broadcastKitchenChange('comanda_tomada');
            $this->notifyRealtimeForOrder($orden, 'comanda_tomada');
        }

        return redirect()
            ->route($routeName, $this->stationRouteParams($currentTeam, $routeName, $station, ['vista' => 'nuevas']))
            ->with($tomados > 0 ? 'status' : 'error', $tomados > 0
                ? "Orden {$orden->folio} tomada."
                : "Orden {$orden->folio} no tiene productos nuevos para tomar.");
    }

    private function completarEstacion(
        Request $request,
        string $currentTeam,
        Orden $orden,
        EstacionPreparacion $station,
        string $routeName
    ): RedirectResponse {
        DB::transaction(function () use ($request, $orden, $station) {
            $detalles = $this->stations
                ->marcarListo($orden, $station, $request->integer('numero_envio'), $request->user()->id)
                ->pluck('ordenDetalle')
                ->filter();

            $this->inventario->descontarDetalles(
                $detalles->filter(fn (OrdenDetalle $detalle) => $detalle->estado === 'LISTO'),
                $orden,
                $request->user()->id
            );

            if ($detalles->isNotEmpty() && $orden->mesero_id) {
                Notificacion::query()->create([
                    'user_id' => $orden->mesero_id,
                    'orden_id' => $orden->id,
                    'tipo' => 'PRODUCTO_LISTO',
                    'titulo' => 'Productos listos',
                    'mensaje' => "{$detalles->count()} producto(s) listos para ".$this->referenciaOrden($orden).'.',
                    'metadata' => [
                        'estacion' => $station->codigo,
                        'numero_envio' => $request->integer('numero_envio'),
                    ],
                ]);
            }

            $orden->load('detalles');

            $detallesActivos = $orden->detalles->where('estado', '!=', 'CANCELADO');
            $todosListos = $detallesActivos->isNotEmpty()
                && $detallesActivos->every(fn (OrdenDetalle $detalle) => in_array($detalle->estado, ['LISTO', 'RECOGIDO', 'ENTREGADO'], true));

            if (! in_array($orden->estado, ['PAGADA', 'CANCELADA'], true)) {
                $orden->update([
                    'estado' => $todosListos ? 'LISTA' : 'PARCIALMENTE_LISTA',
                ]);
            }

            if ($detalles->isNotEmpty()) {
                $this->registrarMovimiento($request, $todosListos ? 'COMANDA_COMPLETADA' : 'PRODUCTOS_COMPLETADOS', 'KDS', $orden, null, [
                    'estado' => $orden->fresh()->estado,
                    'estacion' => $station->codigo,
                    'numero_envio' => $request->integer('numero_envio'),
                    'productos' => $detalles->pluck('id')->values()->all(),
                ]);
            }
        });

        $this->broadcastKitchenChange('comanda_completada');
        SafeRealtime::kds('SALIDA', 'productos_listos');
        $this->notifyRealtimeForOrder($orden, 'comanda_completada');

        return redirect()
            ->route($routeName, $this->stationRouteParams($currentTeam, $routeName, $station, ['vista' => 'preparacion']))
            ->with('status', "Orden {$orden->folio} marcada como completada.");
    }

    private function defaultKitchenStation(): EstacionPreparacion
    {
        return EstacionPreparacion::query()
            ->where('activa', true)
            ->whereIn('codigo', ['ESTACION_1', 'COCINA'])
            ->orderByRaw("CASE codigo WHEN 'ESTACION_1' THEN 0 WHEN 'COCINA' THEN 1 ELSE 2 END")
            ->first()
            ?? EstacionPreparacion::query()->where('activa', true)->orderBy('orden')->firstOrFail();
    }

    private function actualizarEstadoOrdenPreparacion(Orden $orden): void
    {
        $orden->load('detalles');

        $detallesActivos = $orden->detalles->where('estado', '!=', 'CANCELADO');
        $hayListos = $detallesActivos->contains(fn (OrdenDetalle $detalle) => in_array($detalle->estado, ['LISTO', 'RECOGIDO', 'ENTREGADO'], true));

        if (! in_array($orden->estado, ['PAGADA', 'CANCELADA'], true)) {
            $orden->update([
                'estado' => $hayListos ? 'PARCIALMENTE_LISTA' : 'EN_PREPARACION',
            ]);
        }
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

    private function broadcastKitchenChange(string $motivo): void
    {
        SafeRealtime::kds('ESTACION_1', $motivo);
        SafeRealtime::kds('ESTACION_2', $motivo);
        SafeRealtime::kds('COCINA', $motivo);
    }

    private function registrarMovimiento(Request $request, string $accion, string $modulo, object $registro, ?array $anteriores = null, ?array $nuevos = null): void
    {
        // La auditoria es importante, pero nunca debe bloquear la operacion del restaurante.
        // Si la tabla de auditoria tiene un problema temporal, registramos el aviso en el log
        // y permitimos que Cocina/Barra/Mesas sigan trabajando.
        try {
            MovimientoSistema::query()->create([
                'user_id' => $request->user()?->id,
                'accion' => $accion,
                'modulo' => $modulo,
                'registro_tipo' => get_class($registro),
                'registro_id' => $registro->id ?? null,
                'datos_anteriores' => $anteriores,
                'datos_nuevos' => $nuevos,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('No se pudo registrar auditoria operativa; la accion principal continua.', [
                'accion' => $accion,
                'modulo' => $modulo,
                'registro_id' => $registro->id ?? null,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function stationByCode(string $code): EstacionPreparacion
    {
        return EstacionPreparacion::query()
            ->where('codigo', strtoupper($code))
            ->where('activa', true)
            ->first()
            ?? $this->defaultKitchenStation();
    }

    private function stationRouteParams(string $currentTeam, string $routeName, EstacionPreparacion $station, array $extra = []): array
    {
        $params = ['current_team' => $currentTeam];

        if ($routeName === 'cocina.estacion') {
            $params['station'] = $station->id;
        }

        return $params + $extra;
    }

    private function nuevoFolio(Mesa $mesa): string
    {
        return 'ORD-'.now()->format('Ymd-His').'-'.$mesa->id;
    }

    private function nuevoFolioServicioRapido(): string
    {
        return 'SR-'.now()->format('Ymd-His').'-'.random_int(100, 999);
    }

    private function folioPagoServicioRapido(): string
    {
        return 'PAG-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }

    private function folioTicketServicioRapido(): string
    {
        return 'TCK-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }

    private function vistaServicioRapido(Request $request, ?Orden $orden, bool $adminShell = false): View
    {
        $user = $request->user();
        $esAdministrador = $user->tieneRol('ADMINISTRADOR');

        $ordenes = Orden::query()
            ->abiertas()
            ->whereNull('mesa_id')
            ->where('tipo_servicio', 'PARA_LLEVAR')
            ->when(! $esAdministrador, fn ($query) => $query->where('mesero_id', $user->id))
            ->with(['detalles.producto', 'detalles.estacionPreparacion'])
            ->latest('id')
            ->get();

        $ordenSeleccionada = $orden
            ? $orden->load(['detalles.producto', 'detalles.estacionPreparacion', 'detalles.modificadores'])
            : $ordenes->first();

        if ($ordenSeleccionada) {
            $this->autorizarOrdenServicioRapido($request, $ordenSeleccionada);
        }

        return view('tablet.mesero.servicio-rapido', [
            'ordenes' => $ordenes,
            'orden' => $ordenSeleccionada,
            'categorias' => $this->categoriasDisponibles(),
            'cajaAbierta' => $this->cajaAbierta(),
            'metodosPago' => MetodoPago::query()->where('activo', true)->orderBy('orden')->orderBy('nombre')->get(),
            'adminShell' => $adminShell,
        ]);
    }

    private function enviarPendientesBloqueados(Orden $orden): int
    {
        $pendientes = $orden->detalles()
            ->where('estado', 'PENDIENTE')
            ->with(['estacionPreparacion', 'producto.preparationStations'])
            ->lockForUpdate()
            ->get();

        if ($pendientes->isEmpty()) {
            return 0;
        }

        $this->inventario->reservarDetalles($pendientes, Auth::id());

        $numeroEnvio = ((int) $orden->detalles()
            ->where('estado', '!=', 'PENDIENTE')
            ->max('numero_envio')) + 1;
        $esAmpliacion = filled($orden->enviada_at);

        foreach ($pendientes as $detalle) {
            $detalle->update([
                'estado' => 'ENVIADO',
                'enviado_at' => now(),
                'es_ampliacion' => $esAmpliacion,
                'numero_envio' => $numeroEnvio,
            ]);
        }

        $orden->update([
            'estado' => 'ENVIADA',
            'enviada_at' => $orden->enviada_at ?? now(),
        ]);

        foreach ($this->stations->crearEstadosParaDetalles($pendientes) as $station) {
            SafeRealtime::kds($station->codigo, 'nueva_comanda');
        }

        return $pendientes->count();
    }

    private function cajaOperativaParaUsuario(Request $request): Caja
    {
        $caja = Caja::query()
            ->abiertas()
            ->where('cajero_id', $request->user()->id)
            ->latest('id')
            ->first()
            ?? Caja::query()->abiertas()->latest('id')->first();

        if (! $caja) {
            throw ValidationException::withMessages([
                'caja' => 'Abre caja antes de cobrar pedidos rapidos.',
            ]);
        }

        return $caja;
    }

    private function metodoPagoServicioRapido(?int $metodoPagoId): MetodoPago
    {
        if ($metodoPagoId) {
            $metodo = MetodoPago::query()
                ->whereKey($metodoPagoId)
                ->where('activo', true)
                ->first();

            if ($metodo) {
                return $metodo;
            }
        }

        $metodo = MetodoPago::query()
            ->where('activo', true)
            ->where('codigo', 'EFECTIVO')
            ->first()
            ?? MetodoPago::query()->where('activo', true)->orderBy('orden')->orderBy('id')->first();

        if (! $metodo) {
            throw ValidationException::withMessages([
                'metodo_pago_id' => 'No hay metodos de pago activos.',
            ]);
        }

        return $metodo;
    }

    private function crearTicketServicioRapido(Orden $orden, ?Pago $pago, int $userId): Ticket
    {
        $orden->loadMissing(['detalles.producto', 'mesa', 'mesero']);
        $pago?->loadMissing('detalles.metodoPago');

        return Ticket::query()->create([
            'orden_id' => $orden->id,
            'pago_id' => $pago?->id,
            'folio' => $this->folioTicketServicioRapido(),
            'tipo' => 'ORIGINAL',
            'contenido' => $this->contenidoTicketServicioRapido($orden, $pago),
            'total' => (float) $orden->total,
            'impreso_por_id' => $userId,
            'impreso_at' => now(),
            'observaciones' => 'Servicio rapido cobrado al momento',
        ]);
    }

    private function contenidoTicketServicioRapido(Orden $orden, ?Pago $pago): array
    {
        return [
            'orden' => [
                'folio' => $orden->folio,
                'mesa' => null,
                'mesero' => $orden->mesero?->name,
                'cliente' => $orden->cliente_nombre,
                'fecha' => now()->format('Y-m-d H:i:s'),
            ],
            'items' => $this->agruparDetallesTicket($orden->detalles)->map(function ($linea): array {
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
                'pagado_en_ticket' => (float) ($pago?->total_pagado ?? $orden->total),
                'cambio' => (float) ($pago?->cambio ?? 0),
                'saldo_pendiente' => (float) $orden->saldo_pendiente,
            ],
        ];
    }

    private function agruparDetallesTicket(Collection $detalles): Collection
    {
        return $detalles
            ->where('estado', '!=', 'CANCELADO')
            ->groupBy(fn (OrdenDetalle $detalle) => implode('|', [
                $detalle->producto_id,
                number_format((float) $detalle->precio_unitario, 2, '.', ''),
                md5(\json_encode($detalle->modificadores_resumen ?? [])),
                md5((string) ($detalle->observaciones ?? '')),
            ]))
            ->map(function (Collection $grupo) {
                return (object) [
                    'detalle' => $grupo->first(),
                    'cantidad' => $grupo->sum(fn (OrdenDetalle $detalle) => (int) $detalle->cantidad),
                    'total' => $grupo->sum(fn (OrdenDetalle $detalle) => (float) $detalle->precio_unitario * (int) $detalle->cantidad),
                ];
            })
            ->values();
    }

    private function categoriasDisponibles()
    {
        return Categoria::query()
            ->where('activa', true)
            ->select(['id', 'nombre', 'orden', 'activa'])
            ->with(['productos' => fn ($query) => $query
                ->disponibles()
                ->select([
                    'id',
                    'categoria_id',
                    'estacion_preparacion_id',
                    'nombre',
                    'precio',
                    'imagen_path',
                ])
                ->with(['estacionPreparacion:id,codigo,nombre'])
                ->withCount(['modificadores as modificadores_activos_count' => fn ($modifierQuery) => $modifierQuery
                    ->where('modificadores.activo', true)
                    ->where('producto_modificadores.activo', true)])
                ->orderBy('nombre')])
            ->orderBy('orden')
            ->get();
    }

    public function productoOpciones(Request $request, string $currentTeam, Producto $producto): JsonResponse
    {
        abort_unless($producto->activo && $producto->disponible, 404);

        $producto->load(['modificadores' => fn ($query) => $query
            ->where('modificadores.activo', true)
            ->wherePivot('activo', true)
            ->with(['opciones' => fn ($query) => $query
                ->where('activo', true)
                ->orderBy('orden')
                ->orderBy('id')])
            ->orderBy('producto_modificadores.orden')]);

        return response()->json([
            'producto_id' => $producto->id,
            'modificadores' => $producto->modificadores
                ->map(fn ($modificador) => [
                    'id' => $modificador->id,
                    'nombre' => $modificador->nombre,
                    'tipo' => $modificador->tipo_seleccion,
                    'obligatorio' => (bool) $modificador->obligatorio,
                    'min' => (int) $modificador->min_selecciones,
                    'max' => $modificador->max_selecciones ? (int) $modificador->max_selecciones : null,
                    'opciones' => $modificador->opciones
                        ->map(fn ($opcion) => [
                            'id' => $opcion->id,
                            'nombre' => $opcion->nombre,
                            'precio_delta' => (float) $opcion->precio_delta,
                        ])
                        ->values(),
                ])
                ->values(),
        ]);
    }

    private function autorizarOrdenServicioRapido(Request $request, Orden $orden): void
    {
        abort_unless($orden->mesa_id === null && $orden->tipo_servicio === 'PARA_LLEVAR', 404);
        abort_unless($orden->mesero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);
    }

    private function redirectToOrdenMesero(string $currentTeam, Orden $orden): RedirectResponse
    {
        if ($orden->mesa_id) {
            return redirect()->route('mesero.mesa', [
                'current_team' => $currentTeam,
                'mesa' => $orden->mesa_id,
            ]);
        }

        return redirect()->route($this->authenticatedUser()?->tieneRol('ADMINISTRADOR') ? 'admin.servicio-rapido.orden' : 'mesero.servicio-rapido.orden', [
            'current_team' => $currentTeam,
            'orden' => $orden,
        ]);
    }

    private function autorizarDetallePendiente(Request $request, Orden $orden, OrdenDetalle $detalle): void
    {
        abort_unless($orden->mesero_id === $request->user()->id || $request->user()->tieneRol('ADMINISTRADOR'), 403);
        abort_unless($detalle->orden_id === $orden->id, 404);
        abort_unless($detalle->estado === 'PENDIENTE', 403, 'Solo se pueden modificar productos nuevos antes de enviarlos.');
    }

    private function autorizarMesaParaMesero(Request $request, Mesa $mesa, ?Orden $orden = null): void
    {
        if ($request->user()->tieneRol('ADMINISTRADOR')) {
            return;
        }

        if ($orden) {
            abort_unless(
                (int) $orden->mesero_id === (int) $request->user()->id,
                403,
                'Esta mesa esta ocupada por otro mesero.'
            );

            return;
        }

        abort_unless(
            $mesa->estado === 'DISPONIBLE'
                && ($mesa->mesero_id === null || $mesa->mesero_id === $request->user()->id),
            403,
            'Solo puedes abrir mesas disponibles.'
        );
    }

    private function notificarCuentaSolicitada(Orden $orden): void
    {
        $usuarios = User::query()
            ->whereHas('role', fn ($query) => $query->whereIn('codigo', ['CAJERO', 'SUPERVISOR', 'ADMINISTRADOR']))
            ->get();

        foreach ($usuarios as $usuario) {
            Notificacion::query()->create([
                'user_id' => $usuario->id,
                'orden_id' => $orden->id,
                'tipo' => 'CUENTA_SOLICITADA',
                'titulo' => 'Cuenta solicitada',
                'mensaje' => $this->referenciaOrden($orden).' solicito cuenta.',
                'metadata' => [
                    'mesa_id' => $orden->mesa_id,
                    'tipo_servicio' => $orden->tipo_servicio,
                ],
            ]);
        }
    }

    private function referenciaOrden(Orden $orden): string
    {
        return $orden->referenciaOperacion();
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

    /**
     * @param  array<int, array{precio_delta: float, resumen: array<int, array<string, mixed>>, detalles: array<int, array<string, mixed>>}>  $seleccionesModificadores
     * @param  array<int, string|null>  $observacionesUnidades
     */
    private function crearDetallesPendientesUnitarios(
        Orden $orden,
        Producto $producto,
        array $seleccionesModificadores,
        array $observacionesUnidades,
        int $tiempoServicio
    ): void {
        foreach ($seleccionesModificadores as $index => $seleccionModificadores) {
            $precio = (float) $producto->precio + $seleccionModificadores['precio_delta'];
            $observaciones = $observacionesUnidades[$index] ?? null;

            $detalle = $orden->detalles()->create([
                'producto_id' => $producto->id,
                'estacion_preparacion_id' => $producto->estacion_preparacion_id,
                'cantidad' => 1,
                'precio_unitario' => $precio,
                'impuesto_porcentaje' => 0,
                'total' => $this->totalDetalle($precio, 1, (float) $producto->impuesto_porcentaje),
                'estado' => 'PENDIENTE',
                'tiempo_servicio' => $tiempoServicio,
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

    private function totalDetalle(float $precio, float $cantidad, float $impuestoPorcentaje): float
    {
        return $precio * $cantidad;
    }

    private function cajaAbierta(): bool
    {
        return Caja::query()->abiertas()->exists();
    }

    private function asegurarCajaAbiertaParaMesero(Request $request): void
    {
        if (! $request->user()->tieneRol('MESERO') || $this->cajaAbierta()) {
            return;
        }

        throw ValidationException::withMessages([
            'caja' => 'La caja esta cerrada. Abre caja antes de tomar o modificar ordenes.',
        ]);
    }

    private function recalcularOrden(Orden $orden): void
    {
        $orden->load('detalles');

        $detalles = $orden->detalles->where('estado', '!=', 'CANCELADO');
        $subtotal = $detalles->sum(fn (OrdenDetalle $detalle) => max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento));
        $impuestos = 0;
        $total = max(0, $subtotal + $impuestos - (float) $orden->descuento + (float) $orden->propina);

        $orden->update([
            'subtotal' => $subtotal,
            'impuestos' => $impuestos,
            'total' => $total,
            'saldo_pendiente' => max(0, $total - (float) $orden->pagos()->where('estado', 'REGISTRADO')->sum('total_pagado')),
        ]);
    }
    private function authenticatedUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

}
