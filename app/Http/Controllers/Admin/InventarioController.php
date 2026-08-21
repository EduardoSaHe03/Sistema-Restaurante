<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventarioAlias;
use App\Models\InventarioCategoria;
use App\Models\InventarioCompra;
use App\Models\InventarioCompraDetalle;
use App\Models\InventarioConteo;
use App\Models\InventarioConteoDetalle;
use App\Models\InventarioDocumento;
use App\Models\InventarioDocumentoLinea;
use App\Models\InventarioItem;
use App\Models\InventarioLote;
use App\Models\InventarioMerma;
use App\Models\InventarioMovimiento;
use App\Models\InventarioUbicacion;
use App\Models\InventarioUnidad;
use App\Models\Producto;
use App\Models\ProveedorRestaurante;
use App\Models\Team;
use App\Services\InventoryDocumentRecognitionService;
use App\Services\InventoryReadinessService;
use App\Services\InventarioService;
use App\Services\RecipeCostService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InventarioController extends Controller
{
    private InventarioService $inventario;

    private RecipeCostService $costeo;

    private InventoryDocumentRecognitionService $documentRecognition;

    private InventoryReadinessService $inventoryReadiness;

    public function __construct(
        InventarioService $inventario,
        RecipeCostService $costeo,
        InventoryDocumentRecognitionService $documentRecognition,
        InventoryReadinessService $inventoryReadiness
    )
    {
        $this->inventario = $inventario;
        $this->costeo = $costeo;
        $this->documentRecognition = $documentRecognition;
        $this->inventoryReadiness = $inventoryReadiness;
    }

    public function index(Request $request, string $currentTeam): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $categoria = trim((string) $request->query('categoria', ''));
        $estado = trim((string) $request->query('estado', ''));
        $desde = $this->parseDate((string) $request->query('desde', ''), now()->subDays(30)->startOfDay(), false);
        $hasta = $this->parseDate((string) $request->query('hasta', ''), now()->endOfDay(), true);

        if ($hasta->lessThan($desde)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        $itemsQuery = InventarioItem::query()
            ->with([
                'proveedores' => fn ($query) => $query->orderByDesc('inventario_item_proveedor.es_preferido')->orderBy('nombre'),
                'productos' => fn ($query) => $query->orderBy('nombre'),
                'recetas.producto' => fn ($query) => $query->orderBy('nombre'),
                'categoriaInventario',
                'unidadBase',
                'ubicacionInventario',
            ]);

        if ($busqueda !== '') {
            $itemsQuery->where(function ($query) use ($busqueda) {
                $query
                    ->where('codigo', 'like', "%{$busqueda}%")
                    ->orWhere('nombre', 'like', "%{$busqueda}%")
                    ->orWhere('categoria', 'like', "%{$busqueda}%")
                    ->orWhere('ubicacion', 'like', "%{$busqueda}%")
                    ->orWhereHas('proveedores', fn ($proveedorQuery) => $proveedorQuery->where('nombre', 'like', "%{$busqueda}%"));
            });
        }

        if ($categoria !== '') {
            $itemsQuery->where('categoria', $categoria);
        }

        if ($estado === 'bajo') {
            $itemsQuery->whereRaw('(stock_actual - COALESCE(stock_reservado, 0)) <= stock_minimo');
        } elseif ($estado === 'activo') {
            $itemsQuery->where('activo', true);
        } elseif ($estado === 'inactivo') {
            $itemsQuery->where('activo', false);
        }

        $items = $itemsQuery->orderBy('nombre')->paginate(10)->withQueryString();
        $itemsCatalogo = InventarioItem::query()->activos()->orderBy('categoria')->orderBy('nombre')->get();
        $proveedores = ProveedorRestaurante::query()->orderBy('nombre')->get();
        $productos = Producto::query()
            ->with(['inventarioItem', 'categoria', 'recetas.item'])
            ->orderBy('nombre')
            ->get();
        $categorias = InventarioItem::query()->select('categoria')->distinct()->orderBy('categoria')->pluck('categoria')->filter()->values();

        $stockCritico = InventarioItem::query()
            ->activos()
            ->whereRaw('(stock_actual - COALESCE(stock_reservado, 0)) <= stock_minimo')
            ->orderBy('stock_actual')
            ->limit(12)
            ->get();

        $listaCompras = InventarioItem::query()
            ->activos()
            ->whereRaw('(stock_actual - COALESCE(stock_reservado, 0)) <= stock_minimo')
            ->orderBy('nombre')
            ->get()
            ->filter(fn (InventarioItem $item) => (float) $item->cantidad_compra_sugerida > 0)
            ->values();

        $ultimosMovimientos = InventarioMovimiento::query()
            ->with(['item', 'user'])
            ->latest('movido_at')
            ->limit(16)
            ->get();

        $comprasRecientes = InventarioCompra::query()
            ->with(['proveedor', 'detalles.item'])
            ->latest('comprado_at')
            ->limit(8)
            ->get();

        $mermasRecientes = InventarioMerma::query()
            ->with(['item', 'user'])
            ->latest('registrada_at')
            ->limit(8)
            ->get();

        $conteosRecientes = InventarioConteo::query()
            ->with('user')
            ->latest('contado_at')
            ->limit(6)
            ->get();
        $ultimoConteo = InventarioConteo::query()->latest('contado_at')->first();

        $caducidadesProximas = InventarioCompraDetalle::query()
            ->with(['item', 'compra.proveedor'])
            ->whereNotNull('fecha_caducidad')
            ->whereDate('fecha_caducidad', '>=', today())
            ->whereDate('fecha_caducidad', '<=', today()->addDays(21))
            ->orderBy('fecha_caducidad')
            ->limit(10)
            ->get();

        $reporteConsumo = $this->reporteConsumo($desde, $hasta);

        $metricas = [
            'items' => InventarioItem::query()->count(),
            'bajo_stock' => InventarioItem::query()->whereRaw('(stock_actual - COALESCE(stock_reservado, 0)) <= stock_minimo')->count(),
            'proveedores' => ProveedorRestaurante::query()->where('activo', true)->count(),
            'valor' => (float) (InventarioItem::query()->selectRaw('COALESCE(SUM(stock_actual * COALESCE(costo_unitario, 0)), 0) as total')->value('total') ?? 0),
            'compra_sugerida' => $listaCompras->count(),
            'dinero_compra_sugerida' => (float) $listaCompras->sum(fn (InventarioItem $item) => (float) $item->cantidad_compra_sugerida * (float) $item->costo_unitario),
            'merma_periodo' => (float) InventarioMerma::query()->whereBetween('registrada_at', [$desde, $hasta])->sum('importe'),
            'recetas' => Producto::query()->has('recetas')->count(),
            'sin_receta' => Producto::query()->where('activo', true)->doesntHave('recetas')->whereNull('inventario_item_id')->count(),
            'caducan_pronto' => $caducidadesProximas->count(),
            'dias_sin_conteo' => $ultimoConteo?->contado_at ? (int) $ultimoConteo->contado_at->diffInDays(now()) : null,
        ];

        return view('admin.inventario-existencias', [
            'busqueda' => $busqueda,
            'categoriaSeleccionada' => $categoria,
            'estadoSeleccionado' => $estado,
            'desde' => $desde,
            'hasta' => $hasta,
            'items' => $items,
            'itemsCatalogo' => $itemsCatalogo,
            'proveedores' => $proveedores,
            'productos' => $productos,
            'categorias' => $categorias,
            'metricas' => $metricas,
            'stockCritico' => $stockCritico,
            'listaCompras' => $listaCompras,
            'ultimosMovimientos' => $ultimosMovimientos,
            'comprasRecientes' => $comprasRecientes,
            'mermasRecientes' => $mermasRecientes,
            'conteosRecientes' => $conteosRecientes,
            'caducidadesProximas' => $caducidadesProximas,
            'reporteConsumo' => $reporteConsumo,
        ]);
    }

    public function proveedores(Request $request, string $currentTeam): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $estado = trim((string) $request->query('estado', ''));

        $proveedores = ProveedorRestaurante::query()
            ->with(['inventarioItems' => fn ($query) => $query->orderBy('nombre')])
            ->withCount('inventarioItems')
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->where(function ($query) use ($busqueda) {
                    $query
                        ->where('nombre', 'like', "%{$busqueda}%")
                        ->orWhere('categoria', 'like', "%{$busqueda}%")
                        ->orWhere('contacto', 'like', "%{$busqueda}%")
                        ->orWhere('telefono', 'like', "%{$busqueda}%")
                        ->orWhere('correo', 'like', "%{$busqueda}%")
                        ->orWhereHas('inventarioItems', fn ($itemQuery) => $itemQuery->where('nombre', 'like', "%{$busqueda}%"));
                });
            })
            ->when($estado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($estado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        return view('admin.inventario-proveedores', [
            'busqueda' => $busqueda,
            'estadoSeleccionado' => $estado,
            'proveedores' => $proveedores,
            'itemsCatalogo' => InventarioItem::query()->orderBy('nombre')->get(),
            'unidades' => $this->unidadesMedida(),
        ]);
    }

    public function ticketInventario(Request $request, string $currentTeam): View
    {
        $stockCritico = InventarioItem::query()
            ->activos()
            ->whereRaw('(stock_actual - COALESCE(stock_reservado, 0)) <= stock_minimo')
            ->orderBy('stock_actual')
            ->limit(16)
            ->get();

        $ultimosMovimientos = InventarioMovimiento::query()
            ->with('item')
            ->latest('movido_at')
            ->limit(10)
            ->get();

        $valorInventario = (float) (InventarioItem::query()
            ->selectRaw('COALESCE(SUM(stock_actual * COALESCE(costo_unitario, 0)), 0) as total')
            ->value('total') ?? 0);

        return view('admin.ticket-generico', [
            'titulo' => 'INVENTARIO',
            'subtitulo' => 'Resumen administrativo',
            'meta' => [
                'Fecha' => now()->format('d/m/Y H:i'),
                'Items' => number_format(InventarioItem::query()->count()),
                'Activos' => number_format(InventarioItem::query()->activos()->count()),
                'Valor' => '$'.number_format($valorInventario, 2),
                'Generado por' => $request->user()?->name ?? 'Sistema',
            ],
            'secciones' => [
                [
                    'titulo' => 'Comprar hoy',
                    'filas' => $stockCritico
                        ->map(fn (InventarioItem $item) => [
                            $item->nombre,
                            number_format((float) $item->stock_disponible, 2).' '.$item->unidad_medida,
                        ])
                        ->values()
                        ->all(),
                ],
                [
                    'titulo' => 'Movimientos recientes',
                    'filas' => $ultimosMovimientos
                        ->map(fn (InventarioMovimiento $movimiento) => [
                            ($movimiento->item?->nombre ?? 'Insumo').' '.$movimiento->tipo,
                            number_format((float) $movimiento->cantidad, 2),
                        ])
                        ->values()
                        ->all(),
                ],
            ],
            'pie' => 'Reporte de control; no modifica existencias.',
            'autoprint' => $request->boolean('autoprint', true),
        ]);
    }

    public function insumos(Request $request, string $currentTeam): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $categoria = trim((string) $request->query('categoria', ''));
        $estado = trim((string) $request->query('estado', ''));

        $itemsQuery = InventarioItem::query()
            ->with(['proveedores' => fn ($query) => $query
                ->orderByDesc('inventario_item_proveedor.es_preferido')
                ->orderBy('nombre'), 'categoriaInventario', 'unidadBase', 'unidadCompraPreferida', 'ubicacionInventario', 'aliases']);

        if ($busqueda !== '') {
            $itemsQuery->where(function ($query) use ($busqueda) {
                $query
                    ->where('codigo', 'like', "%{$busqueda}%")
                    ->orWhere('nombre', 'like', "%{$busqueda}%")
                    ->orWhere('categoria', 'like', "%{$busqueda}%")
                    ->orWhere('ubicacion', 'like', "%{$busqueda}%")
                    ->orWhereHas('proveedores', fn ($proveedorQuery) => $proveedorQuery->where('nombre', 'like', "%{$busqueda}%"));
            });
        }

        if ($categoria !== '') {
            $itemsQuery->where('categoria', $categoria);
        }

        if ($estado === 'bajo') {
            $itemsQuery->whereRaw('(stock_actual - COALESCE(stock_reservado, 0)) <= stock_minimo');
        } elseif ($estado === 'activo') {
            $itemsQuery->where('activo', true);
        } elseif ($estado === 'inactivo') {
            $itemsQuery->where('activo', false);
        }

        return view('admin.inventario-insumos', [
            'busqueda' => $busqueda,
            'categoriaSeleccionada' => $categoria,
            'estadoSeleccionado' => $estado,
            'items' => $itemsQuery->orderBy('nombre')->paginate(12)->withQueryString(),
            'proveedores' => ProveedorRestaurante::query()->orderBy('nombre')->get(),
            'categorias' => InventarioItem::query()->select('categoria')->distinct()->orderBy('categoria')->pluck('categoria')->filter()->values(),
            'categoriasSugeridas' => $this->categoriasSugeridas(),
            'unidades' => $this->unidadesMedida(),
            'categoriasInventario' => InventarioCategoria::query()->activas()->orderBy('nombre')->get(),
            'unidadesInventario' => InventarioUnidad::query()->activas()->orderBy('dimension')->orderBy('nombre')->get(),
            'ubicacionesInventario' => InventarioUbicacion::query()->activas()->orderBy('tipo')->orderBy('nombre')->get(),
        ]);
    }

    public function recetas(Request $request, string $currentTeam): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $estado = trim((string) $request->query('estado', ''));

        $productosQuery = Producto::query()
            ->with(['categoria', 'estacionPreparacion', 'inventarioItem', 'recetas.item'])
            ->when($busqueda !== '', function ($query) use ($busqueda) {
                $query->where(function ($query) use ($busqueda) {
                    $query
                        ->where('nombre', 'like', "%{$busqueda}%")
                        ->orWhere('codigo_interno', 'like', "%{$busqueda}%")
                        ->orWhereHas('categoria', fn ($categoriaQuery) => $categoriaQuery->where('nombre', 'like', "%{$busqueda}%"));
                });
            })
            ->when($estado === 'con_receta', fn ($query) => $query->has('recetas'))
            ->when($estado === 'sin_receta', fn ($query) => $query->doesntHave('recetas')->whereNull('inventario_item_id'))
            ->when($estado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($estado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->orderBy('nombre');

        $productos = $productosQuery->paginate(8)->withQueryString();
        $recipeStatuses = $productos->getCollection()->mapWithKeys(fn (Producto $producto) => [
            $producto->id => $this->inventoryReadiness->recipeStatus($producto),
        ]);

        return view('admin.inventario-recetas', [
            'busqueda' => $busqueda,
            'estadoSeleccionado' => $estado,
            'productos' => $productos,
            'recipeStatuses' => $recipeStatuses,
            'itemsCatalogo' => InventarioItem::query()->activos()->orderBy('categoria')->orderBy('nombre')->get(),
            'unidades' => $this->unidadesMedida(),
        ]);
    }

    public function compras(Request $request, string $currentTeam): View
    {
        $proveedorId = (int) $request->query('proveedor_id', 0);
        $desde = $this->parseDate((string) $request->query('desde', ''), now()->subDays(30)->startOfDay(), false);
        $hasta = $this->parseDate((string) $request->query('hasta', ''), now()->endOfDay(), true);

        if ($hasta->lessThan($desde)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        $compras = InventarioCompra::query()
            ->with(['proveedor', 'ubicacion', 'user', 'detalles.item'])
            ->whereBetween('comprado_at', [$desde->toDateString(), $hasta->toDateString()])
            ->when($proveedorId > 0, fn ($query) => $query->where('proveedor_restaurante_id', $proveedorId))
            ->latest('comprado_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.inventario-compras', [
            'proveedorSeleccionado' => $proveedorId,
            'desde' => $desde,
            'hasta' => $hasta,
            'compras' => $compras,
            'proveedores' => ProveedorRestaurante::query()->orderBy('nombre')->get(),
            'itemsCatalogo' => InventarioItem::query()->activos()->orderBy('categoria')->orderBy('nombre')->get(),
            'ubicacionesInventario' => InventarioUbicacion::query()->activas()->orderBy('tipo')->orderBy('nombre')->get(),
        ]);
    }

    public function sugerencias(Request $request, string $currentTeam): View
    {
        $diasAnalisis = max(3, min(90, (int) $request->query('analisis', 21)));
        $diasCobertura = max(1, min(15, (int) $request->query('cobertura', 2)));
        $seguridadPorcentaje = max(0, min(50, (float) $request->query('seguridad', config('inventario.lista_compras.seguridad_porcentaje', 15))));

        return view('admin.inventario-sugerencias', [
            'diasAnalisis' => $diasAnalisis,
            'diasCobertura' => $diasCobertura,
            'seguridadPorcentaje' => $seguridadPorcentaje,
            'sugerencias' => $this->sugerenciasCompra($diasAnalisis, $diasCobertura, $seguridadPorcentaje),
            'stockCritico' => InventarioItem::query()
                ->activos()
                ->whereRaw('(stock_actual - COALESCE(stock_reservado, 0)) <= stock_minimo')
                ->orderBy('stock_actual')
                ->limit(16)
                ->get(),
        ]);
    }

    public function ticketSugerencias(Request $request, string $currentTeam): View
    {
        $diasAnalisis = max(3, min(90, (int) $request->query('analisis', 21)));
        $diasCobertura = max(1, min(15, (int) $request->query('cobertura', 2)));
        $seguridadPorcentaje = max(0, min(50, (float) $request->query('seguridad', config('inventario.lista_compras.seguridad_porcentaje', 15))));
        $sugerencias = $this->sugerenciasCompra($diasAnalisis, $diasCobertura, $seguridadPorcentaje);
        $porProveedor = $sugerencias->groupBy(fn ($linea) => $linea->proveedor?->nombre ?? 'Sin proveedor');

        return view('admin.ticket-generico', [
            'titulo' => 'LISTA DE COMPRAS',
            'subtitulo' => 'Cobertura '.$diasCobertura.' dias',
            'meta' => [
                'Fecha' => now()->format('d/m/Y H:i'),
                'Analisis' => $diasAnalisis.' dias',
                'Seguridad' => number_format($seguridadPorcentaje, 2).'%',
                'Productos' => number_format($sugerencias->count()),
                'Total est.' => '$'.number_format($sugerencias->sum(fn ($linea) => (float) $linea->costo_estimado), 2),
                'Generado por' => $request->user()?->name ?? 'Sistema',
            ],
            'secciones' => $porProveedor
                ->map(function (Collection $lineas, string $proveedor): array {
                    return [
                        'titulo' => $proveedor,
                        'filas' => $lineas
                            ->map(fn ($linea) => [
                                '[ ] '.$linea->item->nombre,
                                number_format((float) $linea->cantidad_a_comprar_redondeada, 2).' '.$linea->item->unidad_medida,
                            ])
                            ->values()
                            ->all(),
                    ];
                })
                ->values()
                ->all(),
            'pie' => 'Las compras pendientes ya reducen esta sugerencia.',
            'autoprint' => $request->boolean('autoprint', true),
        ]);
    }

    public function conteos(Request $request, string $currentTeam): View
    {
        $desde = $this->parseDate((string) $request->query('desde', ''), now()->subDays(30)->startOfDay(), false);
        $hasta = $this->parseDate((string) $request->query('hasta', ''), now()->endOfDay(), true);

        if ($hasta->lessThan($desde)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        return view('admin.inventario-conteos', [
            'desde' => $desde,
            'hasta' => $hasta,
            'itemsCatalogo' => InventarioItem::query()->activos()->orderBy('categoria')->orderBy('nombre')->get(),
            'conteos' => InventarioConteo::query()
                ->with(['user', 'detalles.item'])
                ->whereBetween('contado_at', [$desde, $hasta])
                ->latest('contado_at')
                ->paginate(6)
                ->withQueryString(),
            'mermas' => InventarioMerma::query()
                ->with(['item', 'user'])
                ->whereBetween('registrada_at', [$desde, $hasta])
                ->latest('registrada_at')
                ->limit(12)
                ->get(),
            'movimientosAjuste' => InventarioMovimiento::query()
                ->with(['item', 'user'])
                ->whereIn('tipo', ['MERMA', 'AJUSTE_POSITIVO', 'AJUSTE_NEGATIVO'])
                ->whereBetween('movido_at', [$desde, $hasta])
                ->latest('movido_at')
                ->limit(16)
                ->get(),
            'motivosMerma' => $this->motivosMerma(),
        ]);
    }

    public function descargarSugerencias(Request $request, string $currentTeam, string $formato)
    {
        $diasAnalisis = max(3, min(90, (int) $request->query('analisis', 21)));
        $diasCobertura = max(1, min(15, (int) $request->query('cobertura', 2)));
        $seguridadPorcentaje = max(0, min(50, (float) $request->query('seguridad', config('inventario.lista_compras.seguridad_porcentaje', 15))));
        $sugerencias = $this->sugerenciasCompra($diasAnalisis, $diasCobertura, $seguridadPorcentaje);
        $filename = 'lista-compras-'.now()->format('Ymd-His').($formato === 'ticket' ? '.txt' : '.csv');

        if ($formato === 'ticket') {
            $contenido = collect([
                'Restaurante Restaurante Demo',
                'LISTA DE COMPRAS',
                'Fecha: '.now()->format('Y-m-d H:i'),
                'Cobertura: '.$diasCobertura.' dias',
                str_repeat('-', 32),
            ])->merge($sugerencias->map(function ($linea) {
                return implode(PHP_EOL, [
                    $linea->item->nombre,
                    'Comprar: '.number_format((float) $linea->cantidad_a_comprar_redondeada, 2).' '.$linea->item->unidad_medida,
                    'Proveedor: '.($linea->proveedor?->nombre ?? 'Sin proveedor'),
                    'Costo est.: $'.number_format((float) $linea->costo_estimado, 2),
                    '[ ] Comprado',
                    str_repeat('-', 32),
                ]);
            }))->push('Generado por: '.($request->user()?->name ?? 'Sistema'))->implode(PHP_EOL);

            return response($contenido, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        abort_unless(in_array($formato, ['csv', 'excel', 'pdf'], true), 404);

        return response()->streamDownload(function () use ($sugerencias) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Producto', 'Categoria', 'Unidad', 'Demanda proyectada', 'Seguridad', 'Existencia actual', 'Compras pendientes', 'Mermas proyectadas', 'Cantidad neta', 'Cantidad sugerida', 'Presentacion', 'Paquetes', 'Proveedor', 'Promedio diario', 'Ultimo costo', 'Costo estimado', 'Tendencia', 'Motivo']);

            foreach ($sugerencias as $linea) {
                $ultimoCosto = (float) ($linea->item->ultimo_costo_unitario ?? $linea->item->costo_unitario ?? 0);
                fputcsv($out, [
                    $this->csvSafeCell($linea->item->nombre),
                    $this->csvSafeCell($linea->item->categoria),
                    $this->csvSafeCell($linea->item->unidad_medida),
                    (float) $linea->demanda_proyectada,
                    (float) $linea->inventario_seguridad,
                    (float) $linea->stock_actual,
                    (float) $linea->compras_pendientes,
                    (float) $linea->merma_proyectada,
                    (float) $linea->cantidad_recomendada,
                    (float) $linea->cantidad_a_comprar_redondeada,
                    $this->csvSafeCell($linea->presentacion_compra),
                    (float) $linea->paquetes_a_comprar,
                    $this->csvSafeCell($linea->proveedor?->nombre ?? ''),
                    (float) $linea->promedio_diario,
                    $ultimoCosto,
                    (float) $linea->costo_estimado,
                    $this->csvSafeCell($linea->tendencia),
                    $this->csvSafeCell($linea->motivo),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function descargarConteo(Request $request, string $currentTeam, InventarioConteo $conteo, string $formato)
    {
        $conteo->load(['user', 'detalles.item']);
        $filename = 'diferencias-inventario-'.$conteo->folio.($formato === 'ticket' ? '.txt' : '.csv');

        if ($formato === 'ticket') {
            $contenido = collect([
                'Restaurante Restaurante Demo',
                'DIFERENCIAS INVENTARIO',
                'Folio: '.$conteo->folio,
                'Fecha: '.$conteo->contado_at?->format('Y-m-d H:i'),
                str_repeat('-', 32),
            ])->merge($conteo->detalles->map(function ($detalle) {
                return implode(PHP_EOL, [
                    $detalle->item?->nombre,
                    'Sistema: '.number_format((float) $detalle->stock_sistema, 2),
                    'Fisico: '.number_format((float) $detalle->stock_fisico, 2),
                    'Dif.: '.number_format((float) $detalle->diferencia, 2),
                    'Valor: $'.number_format((float) $detalle->importe_diferencia, 2),
                    str_repeat('-', 32),
                ]);
            }))->push('Conto: '.($conteo->user?->name ?? 'Sistema'))->implode(PHP_EOL);

            return response($contenido, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        abort_unless(in_array($formato, ['csv', 'excel', 'pdf'], true), 404);

        return response()->streamDownload(function () use ($conteo) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Producto', 'Categoria', 'Unidad', 'Sistema', 'Fisico', 'Diferencia', 'Costo unitario', 'Valor diferencia', 'Motivo']);

            foreach ($conteo->detalles as $detalle) {
                fputcsv($out, [
                    $this->csvSafeCell($detalle->item?->nombre),
                    $this->csvSafeCell($detalle->item?->categoria),
                    $this->csvSafeCell($detalle->item?->unidad_medida),
                    (float) $detalle->stock_sistema,
                    (float) $detalle->stock_fisico,
                    (float) $detalle->diferencia,
                    (float) $detalle->costo_unitario,
                    (float) $detalle->importe_diferencia,
                    $this->csvSafeCell($detalle->notas),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function storeItem(Request $request, string $currentTeam): RedirectResponse
    {
        $data = $request->validate($this->itemRules(includeStock: true));
        $data['codigo'] = strtoupper((string) $data['codigo']);
        $data['stock_maximo'] = (float) ($data['stock_maximo'] ?? 0);
        // The DB column is NOT NULL. An empty optional form field is converted to null
        // by Laravel, so normalize it before the INSERT instead of sending NULL.
        $data['merma_normal_porcentaje'] = (float) ($data['merma_normal_porcentaje'] ?? 0);
        $data['activo'] = $request->boolean('activo', true);
        $data['permite_fraccion'] = $request->boolean('permite_fraccion', true);
        $this->aplicarCatalogosInventario($data);
        $data['categoria'] = strtoupper((string) ($data['categoria'] ?? 'GENERAL'));
        $stockInicial = round((float) ($data['stock_actual'] ?? 0), 4);
        $data['stock_actual'] = 0;

        DB::transaction(function () use ($request, $data, $stockInicial): void {
            $item = InventarioItem::query()->create($data);

            if ($stockInicial > 0) {
                $this->inventario->mover($item, 'AJUSTE_INICIAL', $stockInicial, [
                    'user_id' => $request->user()->id,
                    'referencia' => 'INICIAL-'.$item->codigo,
                    'concepto' => 'Stock inicial de alta de insumo',
                    'costo_unitario' => (float) ($data['costo_unitario'] ?? 0),
                    'metadata' => ['motivo' => 'Alta inicial'],
                ]);
            }
        });

        return back()->with('status', 'Producto de inventario registrado correctamente.');
    }

    public function updateItem(Request $request, string $currentTeam, InventarioItem $item): RedirectResponse
    {
        $data = $request->validate($this->itemRules($item->id, includeStock: false));
        $data['codigo'] = strtoupper((string) $data['codigo']);
        $data['stock_maximo'] = (float) ($data['stock_maximo'] ?? 0);
        // Keep the same invariant on updates: blank merma means 0%, never NULL.
        $data['merma_normal_porcentaje'] = (float) ($data['merma_normal_porcentaje'] ?? 0);
        $data['activo'] = $request->boolean('activo');
        $data['permite_fraccion'] = $request->boolean('permite_fraccion');
        $this->aplicarCatalogosInventario($data);
        $data['categoria'] = strtoupper((string) ($data['categoria'] ?? 'GENERAL'));

        $item->update($data);

        return back()->with('status', 'Producto de inventario actualizado.');
    }

    public function storeAlias(Request $request, string $currentTeam, InventarioItem $item): RedirectResponse
    {
        $data = $request->validate([
            'alias' => [
                'required',
                'string',
                'max:140',
                Rule::unique('inventario_aliases', 'alias')
                    ->where('inventario_item_id', $item->id)
                    ->whereNull('proveedor_restaurante_id'),
            ],
            'prioridad' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $item->aliases()->create([
            'alias' => trim($data['alias']),
            'prioridad' => (int) ($data['prioridad'] ?? 50),
            'activo' => true,
        ]);

        return back()->with('status', 'Alias agregado para reconocimiento de tickets.');
    }

    public function destroyAlias(string $currentTeam, InventarioItem $item, InventarioAlias $alias): RedirectResponse
    {
        abort_unless((int) $alias->inventario_item_id === (int) $item->id, 404);

        $alias->delete();

        return back()->with('status', 'Alias eliminado.');
    }

    public function storeProveedor(Request $request, string $currentTeam): RedirectResponse
    {
        $data = $request->validate($this->proveedorRules());
        $data['activo'] = $request->boolean('activo', true);

        ProveedorRestaurante::query()->create($data);

        return back()->with('status', 'Proveedor registrado correctamente.');
    }

    public function updateProveedor(Request $request, string $currentTeam, ProveedorRestaurante $proveedor): RedirectResponse
    {
        $data = $request->validate($this->proveedorRules());
        $data['activo'] = $request->boolean('activo');

        $proveedor->update($data);

        return back()->with('status', 'Proveedor actualizado.');
    }

    public function asociarProveedor(Request $request, string $currentTeam, InventarioItem $item): RedirectResponse
    {
        $data = $request->validate([
            'proveedor_restaurante_id' => ['required', 'exists:proveedores_restaurante,id'],
            'precio_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'unidad_compra' => ['nullable', 'string', 'max:60'],
            'cantidad_presentacion' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'unidad_presentacion' => ['nullable', 'string', 'max:40'],
            'tiempo_entrega_dias' => ['nullable', 'integer', 'min:0', 'max:365'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'es_preferido' => ['nullable', 'boolean'],
            'activo' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $request, $item): void {
            if ($request->boolean('es_preferido')) {
                $item->proveedores()->newPivotStatement()
                    ->where('inventario_item_id', $item->id)
                    ->update(['es_preferido' => false]);
            }

            $item->proveedores()->syncWithoutDetaching([
                (int) $data['proveedor_restaurante_id'] => [
                    'precio_unitario' => $data['precio_unitario'] ?? null,
                    'unidad_compra' => $data['unidad_compra'] ?? null,
                    'cantidad_presentacion' => $data['cantidad_presentacion'] ?? null,
                    'unidad_presentacion' => $data['unidad_presentacion'] ?? null,
                    'tiempo_entrega_dias' => $data['tiempo_entrega_dias'] ?? null,
                    'notas' => $data['notas'] ?? null,
                    'es_preferido' => $request->boolean('es_preferido'),
                    'activo' => $request->boolean('activo', true),
                    'updated_at' => now(),
                ],
            ]);
        });

        return back()->with('status', 'Proveedor asociado al producto.');
    }

    public function desasociarProveedor(string $currentTeam, InventarioItem $item, ProveedorRestaurante $proveedor): RedirectResponse
    {
        $item->proveedores()->detach($proveedor->id);

        return back()->with('status', 'Proveedor quitado del producto.');
    }

    public function vincularProducto(Request $request, string $currentTeam, Producto $producto): RedirectResponse
    {
        $data = $request->validate([
            'inventario_item_id' => ['nullable', 'exists:inventario_items,id'],
            'cantidad_inventario' => ['required', 'numeric', 'min:0', 'max:999999'],
        ]);

        $producto->update([
            'inventario_item_id' => $data['inventario_item_id'] ?: null,
            'cantidad_inventario' => (float) $data['cantidad_inventario'],
        ]);

        $this->costeo->actualizarProducto($producto, $request->user()->id, 'Consumo simple actualizado');

        return back()->with('status', 'Consumo simple del producto actualizado.');
    }

    public function guardarRecetaProducto(Request $request, string $currentTeam, Producto $producto): RedirectResponse
    {
        $data = $request->validate([
            'recetas' => ['nullable', 'array', 'max:30'],
            'recetas.*.inventario_item_id' => ['nullable', 'integer', 'exists:inventario_items,id'],
            'recetas.*.cantidad' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'recetas.*.unidad_medida' => ['nullable', 'string', 'max:40'],
            'recetas.*.merma_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'recetas.*.notas' => ['nullable', 'string', 'max:500'],
            'recetas.*.activo' => ['nullable', 'boolean'],
        ]);

        $lineas = collect($data['recetas'] ?? [])
            ->filter(fn (array $linea) => filled($linea['inventario_item_id'] ?? null) && (float) ($linea['cantidad'] ?? 0) > 0)
            ->groupBy(fn (array $linea) => (int) $linea['inventario_item_id'])
            ->map(function (Collection $grupo) {
                $primera = $grupo->first();

                return [
                    'inventario_item_id' => (int) $primera['inventario_item_id'],
                    'cantidad' => round($grupo->sum(fn (array $linea) => (float) ($linea['cantidad'] ?? 0)), 4),
                    'unidad_medida' => filled($primera['unidad_medida'] ?? null) ? (string) $primera['unidad_medida'] : null,
                    'merma_porcentaje' => (float) ($primera['merma_porcentaje'] ?? 0),
                    'notas' => $grupo->pluck('notas')->filter()->implode(' | ') ?: null,
                    'activo' => (bool) ($primera['activo'] ?? true),
                ];
            })
            ->values();

        DB::transaction(function () use ($producto, $lineas): void {
            $producto->recetas()->delete();

            foreach ($lineas as $linea) {
                $item = InventarioItem::query()->find($linea['inventario_item_id']);

                $producto->recetas()->create([
                    'inventario_item_id' => $linea['inventario_item_id'],
                    'cantidad' => $linea['cantidad'],
                    'unidad_medida' => $linea['unidad_medida'] ?: $item?->unidad_medida,
                    'merma_porcentaje' => $linea['merma_porcentaje'],
                    'notas' => $linea['notas'],
                    'activo' => $linea['activo'],
                ]);
            }
        });

        $this->costeo->actualizarProducto($producto, $request->user()->id, 'Receta actualizada');

        return back()->with('status', $lineas->isEmpty()
            ? "Receta de {$producto->nombre} limpiada. Usara consumo simple si lo tiene."
            : "Receta de {$producto->nombre} guardada.");
    }

    public function registrarCompra(Request $request, string $currentTeam): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('INVENTARIO.COMPRAS.REGISTRAR'), 403, 'No tienes permiso para registrar compras de inventario.');
        $data = $request->validate([
            'request_uuid' => ['required', 'uuid'],
            'proveedor_restaurante_id' => ['nullable', 'exists:proveedores_restaurante,id'],
            'inventario_ubicacion_id' => ['nullable', 'exists:inventario_ubicaciones,id'],
            'factura' => ['nullable', 'string', 'max:80'],
            'forma_pago' => ['nullable', 'string', 'max:40'],
            'comprado_at' => ['required', 'date'],
            'recibido_at' => ['nullable', 'date'],
            'impuestos' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'descuentos' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:20'],
            'detalles.*.inventario_item_id' => ['nullable', 'integer', 'exists:inventario_items,id'],
            'detalles.*.cantidad' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_capturada' => ['nullable', 'string', 'max:20'],
            'detalles.*.indicar_contenido' => ['nullable', 'boolean'],
            'detalles.*.contenido_por_pieza' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_contenido' => ['nullable', 'string', 'max:20'],
            'detalles.*.costo_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_compra' => ['nullable', 'string', 'max:60'],
            'detalles.*.cantidad_presentacion' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_presentacion' => ['nullable', 'string', 'max:40'],
            'detalles.*.lote' => ['nullable', 'string', 'max:80'],
            'detalles.*.fecha_caducidad' => ['nullable', 'date'],
        ]);

        $lineas = collect($data['detalles'])
            ->filter(fn (array $linea) => filled($linea['inventario_item_id'] ?? null) && (float) ($linea['cantidad'] ?? 0) > 0)
            ->values();

        if ($lineas->isEmpty()) {
            throw ValidationException::withMessages([
                'detalles' => 'Agrega al menos un insumo con cantidad mayor a cero.',
            ]);
        }

        if (filled($data['factura'] ?? null)) {
            $duplicada = InventarioCompra::query()
                ->where('factura', $data['factura'])
                ->when(
                    filled($data['proveedor_restaurante_id'] ?? null),
                    fn ($query) => $query->where('proveedor_restaurante_id', $data['proveedor_restaurante_id'])
                )
                ->where('estado', '!=', 'CANCELADA')
                ->exists();

            if ($duplicada) {
                throw ValidationException::withMessages([
                    'factura' => 'Parece que este ticket ya fue registrado. Revisa la compra antes de continuar.',
                ]);
            }
        }

        $teamId = $this->teamId($request, $currentTeam);

        [$compra, $recalculados] = $this->guardarCompraConfirmada($request, $data, $lineas, null, $teamId);

        return back()->with('status', $recalculados > 0
            ? "Compra registrada, stock actualizado y {$recalculados} producto(s) costeados."
            : 'Compra registrada y stock actualizado.');
    }

    public function subirDocumentoCompra(Request $request, string $currentTeam): RedirectResponse
    {
        $data = $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'proveedor_restaurante_id' => ['nullable', 'exists:proveedores_restaurante,id'],
            'inventario_ubicacion_id' => ['nullable', 'exists:inventario_ubicaciones,id'],
        ]);

        $documento = $this->crearDocumentoDesdeFoto($request, 'COMPRA', $data);
        $resultado = $this->documentRecognition->analizarCompra($documento);
        $this->guardarLineasDocumento($documento, $resultado);

        return redirect()
            ->route('admin.inventario.compras.documentos.show', ['current_team' => $currentTeam, 'documento' => $documento])
            ->with('status', 'Foto cargada. Primero revisa que se visualice bien y confirma los renglones.');
    }

    public function revisarDocumentoCompra(Request $request, string $currentTeam, InventarioDocumento $documento): View
    {
        $this->validarDocumento($documento, 'COMPRA');

        return view('admin.inventario-documento-compra', [
            'documento' => $documento->load(['lineas.item', 'proveedor', 'ubicacion']),
            'proveedores' => ProveedorRestaurante::query()->orderBy('nombre')->get(),
            'itemsCatalogo' => InventarioItem::query()->activos()->orderBy('categoria')->orderBy('nombre')->get(),
            'ubicacionesInventario' => InventarioUbicacion::query()->activas()->orderBy('tipo')->orderBy('nombre')->get(),
        ]);
    }

    public function confirmarDocumentoCompra(Request $request, string $currentTeam, InventarioDocumento $documento): RedirectResponse
    {
        abort_if($documento->tipo !== 'COMPRA', 404);

        $data = $request->validate([
            'proveedor_restaurante_id' => ['nullable', 'exists:proveedores_restaurante,id'],
            'inventario_ubicacion_id' => ['nullable', 'exists:inventario_ubicaciones,id'],
            'factura' => ['nullable', 'string', 'max:80'],
            'forma_pago' => ['nullable', 'string', 'max:40'],
            'comprado_at' => ['required', 'date'],
            'recibido_at' => ['nullable', 'date'],
            'impuestos' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'descuentos' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:40'],
            'detalles.*.inventario_item_id' => ['nullable', 'integer', 'exists:inventario_items,id'],
            'detalles.*.cantidad' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_capturada' => ['nullable', 'string', 'max:20'],
            'detalles.*.indicar_contenido' => ['nullable', 'boolean'],
            'detalles.*.contenido_por_pieza' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_contenido' => ['nullable', 'string', 'max:20'],
            'detalles.*.costo_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_compra' => ['nullable', 'string', 'max:60'],
            'detalles.*.cantidad_presentacion' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_presentacion' => ['nullable', 'string', 'max:40'],
            'detalles.*.lote' => ['nullable', 'string', 'max:80'],
            'detalles.*.fecha_caducidad' => ['nullable', 'date'],
        ]);

        $lineas = collect($data['detalles'])
            ->filter(fn (array $linea) => filled($linea['inventario_item_id'] ?? null) && (float) ($linea['cantidad'] ?? 0) > 0)
            ->values();

        if ($lineas->isEmpty()) {
            throw ValidationException::withMessages(['detalles' => 'Confirma al menos un insumo valido antes de guardar.']);
        }

        $teamId = $this->teamId($request, $currentTeam);

        [$compra, $recalculados] = $this->guardarCompraConfirmada($request, $data, $lineas, $documento, $teamId);

        return redirect()
            ->route('admin.inventario.compras', ['current_team' => $currentTeam])
            ->with('status', "Foto confirmada. Compra {$compra->folio} guardada, gasto registrado y stock actualizado.");
    }

    public function registrarMerma(Request $request, string $currentTeam): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('INVENTARIO.AJUSTAR'), 403, 'No tienes permiso para registrar mermas.');
        $data = $request->validate([
            'inventario_item_id' => ['required', 'exists:inventario_items,id'],
            'cantidad' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'motivo' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $item = InventarioItem::query()
                ->whereKey((int) $data['inventario_item_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $cantidad = round((float) $data['cantidad'], 4);

            if ($cantidad > (float) $item->stock_actual + 0.0001) {
                throw ValidationException::withMessages([
                    'cantidad' => "No puedes registrar una merma mayor al stock actual de {$item->nombre}.",
                ]);
            }

            $costo = (float) ($item->costo_unitario ?? 0);
            $merma = InventarioMerma::query()->create([
                'inventario_item_id' => $item->id,
                'user_id' => $request->user()->id,
                'cantidad' => $cantidad,
                'costo_unitario' => $costo,
                'importe' => round($cantidad * $costo, 2),
                'motivo' => $data['motivo'],
                'descripcion' => $data['descripcion'] ?? null,
                'registrada_at' => now(),
            ]);

            $this->inventario->mover($item, 'MERMA', -$cantidad, [
                'user_id' => $request->user()->id,
                'inventario_merma_id' => $merma->id,
                'referencia' => 'MERMA-'.$merma->id,
                'concepto' => $data['motivo'],
                'metadata' => ['descripcion' => $data['descripcion'] ?? null],
            ]);
        });

        return back()->with('status', 'Merma registrada y descontada del inventario.');
    }

    public function registrarConteo(Request $request, string $currentTeam): RedirectResponse
    {
        $data = $request->validate([
            'request_uuid' => ['required', 'uuid'],
            'tipo' => ['nullable', Rule::in(['NORMAL', 'INICIAL_PRODUCCION'])],
            'notas' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.inventario_item_id' => ['required', 'integer', 'exists:inventario_items,id'],
            'detalles.*.stock_fisico' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_capturada' => ['nullable', 'string', 'max:20'],
            'detalles.*.indicar_contenido' => ['nullable', 'boolean'],
            'detalles.*.contenido_por_pieza' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_contenido' => ['nullable', 'string', 'max:20'],
            'detalles.*.notas' => ['nullable', 'string', 'max:500'],
        ]);

        $lineas = collect($data['detalles'])
            ->filter(fn (array $linea) => $linea['stock_fisico'] !== null && $linea['stock_fisico'] !== '')
            ->values();

        if ($lineas->isEmpty()) {
            throw ValidationException::withMessages([
                'detalles' => 'Captura al menos un stock fisico para aplicar conteo.',
            ]);
        }

        $teamId = $this->teamId($request, $currentTeam);
        $tipoConteo = $data['tipo'] ?? 'NORMAL';

        if ($tipoConteo === 'INICIAL_PRODUCCION' && InventarioConteo::query()->where('team_id', $teamId)->where('tipo', 'INICIAL_PRODUCCION')->exists()) {
            throw ValidationException::withMessages([
                'tipo' => 'El conteo inicial de produccion ya existe. No se puede duplicar.',
            ]);
        }

        $conteoExistente = null;

        DB::transaction(function () use ($request, $data, $lineas, $teamId, $tipoConteo, &$conteoExistente): void {
            $conteoExistente = InventarioConteo::query()
                ->where('team_id', $teamId)
                ->where('request_uuid', $data['request_uuid'])
                ->with('detalles')
                ->lockForUpdate()
                ->first();

            if ($conteoExistente) {
                $this->asegurarMismoConteoSolicitado($conteoExistente, $lineas);

                return;
            }

            $conteo = InventarioConteo::query()->create([
                'team_id' => $teamId,
                'user_id' => $request->user()->id,
                'folio' => $this->folio('CNT'),
                'request_uuid' => $data['request_uuid'],
                'tipo' => $tipoConteo,
                'protegido' => $tipoConteo === 'INICIAL_PRODUCCION',
                'estado' => 'PENDIENTE_AUTORIZACION',
                'contado_at' => now(),
                'notas' => $data['notas'] ?? null,
            ]);

            $lineasOrdenadas = $lineas
                ->sortBy(fn (array $linea) => [(int) $linea['inventario_item_id']])
                ->values();
            $items = $this->bloquearItemsParaLineas($lineasOrdenadas);

            foreach ($lineasOrdenadas as $linea) {
                $item = $items->get((int) $linea['inventario_item_id']);

                if (! $item) {
                    throw ValidationException::withMessages([
                        'detalles' => 'Uno de los insumos del conteo ya no existe.',
                    ]);
                }

                $captura = $this->prepararCapturaInventario($linea, $item, 'stock_fisico');
                $stockSistema = (float) $item->stock_actual;
                $stockFisico = $captura['cantidad_convertida'];
                $diferencia = round($stockFisico - $stockSistema, 4);
                $costo = (float) ($item->costo_unitario ?? 0);

                $detalle = $conteo->detalles()->create([
                    'inventario_item_id' => $item->id,
                    'stock_sistema' => $stockSistema,
                    'stock_fisico' => $stockFisico,
                    'diferencia' => $diferencia,
                    'costo_unitario' => $costo,
                    'importe_diferencia' => round(abs($diferencia) * $costo, 2),
                    'notas' => $linea['notas'] ?? null,
                    'metadata' => $this->metadataDetalleConteo($captura, $stockSistema, $stockFisico, $diferencia),
                ]);

            }
        });

        return back()->with('status', $conteoExistente
            ? "Conteo {$conteoExistente->folio} ya estaba registrado. No se duplico."
            : 'Conteo guardado. Los ajustes quedan pendientes de autorizacion.');
    }

    public function autorizarConteo(Request $request, string $currentTeam, InventarioConteo $conteo): RedirectResponse
    {
        abort_unless($request->user()?->tienePermiso('INVENTARIO.AJUSTAR'), 403, 'No tienes permiso para autorizar ajustes de inventario.');

        $yaAplicado = false;

        DB::transaction(function () use ($request, $conteo, &$yaAplicado): void {
            $conteo = InventarioConteo::query()
                ->whereKey($conteo->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($conteo->estado === 'APLICADO') {
                $yaAplicado = true;
                return;
            }

            $detalles = $conteo->detalles()
                ->with('item')
                ->orderBy('inventario_item_id')
                ->orderBy('id')
                ->get();

            $items = $this->bloquearItemsParaDetalles($detalles);

            foreach ($detalles as $detalle) {
                $item = $items->get((int) $detalle->inventario_item_id);

                if (! $item) {
                    continue;
                }

                $this->aplicarAjusteConteo($item, $conteo, $detalle, $request, [
                    'user_id' => $request->user()->id,
                    'concepto' => $conteo->tipo === 'INICIAL_PRODUCCION'
                        ? 'Ajuste por conteo inicial de produccion'
                        : 'Ajuste autorizado por conteo fisico',
                    'metadata' => [
                        'notas' => $detalle->notas,
                        'tipo_conteo' => $conteo->tipo ?? 'NORMAL',
                        'protegido' => (bool) ($conteo->protegido ?? false),
                    ],
                ]);
            }

            $conteo->update(['estado' => 'APLICADO']);
        });

        return back()->with('status', $yaAplicado
            ? "Conteo {$conteo->folio} ya estaba aplicado. No se duplico."
            : "Conteo {$conteo->folio} autorizado y aplicado.");
    }

    public function subirDocumentoConteo(Request $request, string $currentTeam): RedirectResponse
    {
        $data = $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);

        $documento = $this->crearDocumentoDesdeFoto($request, 'CONTEO', $data);
        $resultado = $this->documentRecognition->analizarConteo($documento);
        $this->guardarLineasDocumento($documento, $resultado);

        return redirect()
            ->route('admin.inventario.conteos.documentos.show', ['current_team' => $currentTeam, 'documento' => $documento])
            ->with('status', 'Foto de conteo cargada. Revisa que se vea bien antes de aplicar diferencias.');
    }

    public function revisarDocumentoConteo(Request $request, string $currentTeam, InventarioDocumento $documento): View
    {
        $this->validarDocumento($documento, 'CONTEO');

        return view('admin.inventario-documento-conteo', [
            'documento' => $documento->load(['lineas.item']),
            'itemsCatalogo' => InventarioItem::query()->activos()->orderBy('categoria')->orderBy('nombre')->get(),
            'sugerencias' => $this->sugerenciasCompra(7, 3),
        ]);
    }

    public function confirmarDocumentoConteo(Request $request, string $currentTeam, InventarioDocumento $documento): RedirectResponse
    {
        abort_if($documento->tipo !== 'CONTEO', 404);

        $data = $request->validate([
            'notas' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:80'],
            'detalles.*.inventario_item_id' => ['nullable', 'integer', 'exists:inventario_items,id'],
            'detalles.*.stock_fisico' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_capturada' => ['nullable', 'string', 'max:20'],
            'detalles.*.indicar_contenido' => ['nullable', 'boolean'],
            'detalles.*.contenido_por_pieza' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'detalles.*.unidad_contenido' => ['nullable', 'string', 'max:20'],
            'detalles.*.notas' => ['nullable', 'string', 'max:500'],
        ]);

        $lineas = collect($data['detalles'])
            ->filter(fn (array $linea) => filled($linea['inventario_item_id'] ?? null) && $linea['stock_fisico'] !== null && $linea['stock_fisico'] !== '')
            ->values();

        if ($lineas->isEmpty()) {
            throw ValidationException::withMessages(['detalles' => 'Confirma al menos un insumo con inventario fisico.']);
        }

        $yaConfirmado = false;

        $teamId = $this->teamId($request, $currentTeam);

        DB::transaction(function () use ($request, $data, $lineas, $documento, $teamId, &$yaConfirmado): void {
            $documentoBloqueado = InventarioDocumento::query()
                ->whereKey($documento->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($documentoBloqueado->tipo !== 'CONTEO', 404);

            if ($documentoBloqueado->estado === 'CONFIRMADO') {
                $yaConfirmado = true;
                return;
            }

            $lineasOrdenadas = $lineas
                ->sortBy(fn (array $linea) => [(int) $linea['inventario_item_id']])
                ->values();
            $items = $this->bloquearItemsParaLineas($lineasOrdenadas);

            $conteo = InventarioConteo::query()->create([
                'team_id' => $teamId,
                'user_id' => $request->user()->id,
                'folio' => $this->folio('CNT'),
                'estado' => 'APLICADO',
                'contado_at' => now(),
                'notas' => trim(($data['notas'] ?? '')."\nDocumento: ".$documentoBloqueado->nombre_original),
            ]);

            foreach ($lineasOrdenadas as $linea) {
                $item = $items->get((int) $linea['inventario_item_id']);

                if (! $item) {
                    throw ValidationException::withMessages([
                        'detalles' => 'Uno de los insumos del conteo ya no existe.',
                    ]);
                }

                $captura = $this->prepararCapturaInventario($linea, $item, 'stock_fisico');
                $stockSistema = (float) $item->stock_actual;
                $stockFisico = $captura['cantidad_convertida'];
                $diferencia = round($stockFisico - $stockSistema, 4);
                $costo = (float) ($item->costo_unitario ?? 0);

                $detalle = $conteo->detalles()->create([
                    'inventario_item_id' => $item->id,
                    'stock_sistema' => $stockSistema,
                    'stock_fisico' => $stockFisico,
                    'diferencia' => $diferencia,
                    'costo_unitario' => $costo,
                    'importe_diferencia' => round(abs($diferencia) * $costo, 2),
                    'notas' => $linea['notas'] ?? 'Capturado desde foto',
                    'metadata' => $this->metadataDetalleConteo($captura, $stockSistema, $stockFisico, $diferencia),
                ]);

                $this->aplicarAjusteConteo($item, $conteo, $detalle, $request, [
                    'user_id' => $request->user()->id,
                    'concepto' => 'Ajuste por conteo fisico desde foto',
                    'metadata' => ['documento_id' => $documentoBloqueado->id, 'notas' => $linea['notas'] ?? null],
                ]);
            }

            $documentoBloqueado->update([
                'estado' => 'CONFIRMADO',
                'confirmado_at' => now(),
                'metadata' => array_merge($documentoBloqueado->metadata ?? [], ['inventario_conteo_id' => $conteo->id]),
            ]);
        });

        return redirect()
            ->route('admin.inventario.conteos', ['current_team' => $currentTeam])
            ->with('status', $yaConfirmado
                ? 'Conteo desde foto ya estaba aplicado. No se duplico.'
                : 'Conteo desde foto aplicado. Ya puedes revisar diferencias y recomendaciones de compra.');
    }

    public function verDocumento(Request $request, string $currentTeam, InventarioDocumento $documento): BinaryFileResponse
    {
        $this->validarDocumento($documento, $documento->tipo);

        $path = Storage::disk('local')->path($documento->ruta_archivo);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => $documento->mime_type ?: 'application/octet-stream',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function crearDocumentoDesdeFoto(Request $request, string $tipo, array $data): InventarioDocumento
    {
        $archivo = $request->file('foto');
        $ruta = $archivo->store('inventario-documentos/'.strtolower($tipo).'/'.now()->format('Y/m'), 'local');
        $path = Storage::disk('local')->path($ruta);

        return InventarioDocumento::query()->create([
            'user_id' => $request->user()->id,
            'proveedor_restaurante_id' => $data['proveedor_restaurante_id'] ?? null,
            'inventario_ubicacion_id' => $data['inventario_ubicacion_id'] ?? null,
            'tipo' => $tipo,
            'estado' => 'REVISION',
            'nombre_original' => $archivo->getClientOriginalName(),
            'ruta_archivo' => $ruta,
            'mime_type' => $archivo->getMimeType(),
            'tamano' => $archivo->getSize() ?: 0,
            'hash_archivo' => is_file($path) ? hash_file('sha256', $path) : null,
            'metadata' => ['subido_desde' => 'admin_inventario'],
        ]);
    }

    /**
     * @param  array{texto:string,lineas:array<int,array<string,mixed>>,avisos:array<int,string>,confianza:int}  $resultado
     */
    private function guardarLineasDocumento(InventarioDocumento $documento, array $resultado): void
    {
        DB::transaction(function () use ($documento, $resultado): void {
            $documento->update([
                'texto_detectado' => $resultado['texto'],
                'metadata' => array_merge($documento->metadata ?? [], [
                    'avisos' => $resultado['avisos'],
                    'confianza' => $resultado['confianza'],
                ]),
            ]);

            $documento->lineas()->delete();

            foreach ($resultado['lineas'] as $linea) {
                if (! $this->lineaDocumentoValida($linea)) {
                    continue;
                }

                $documento->lineas()->create($linea);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $linea
     */
    private function lineaDocumentoValida(array $linea): bool
    {
        $descripcion = trim((string) ($linea['descripcion_original'] ?? ''));
        $costo = (float) ($linea['costo_unitario'] ?? 0);
        $subtotal = (float) ($linea['subtotal'] ?? 0);
        $cantidad = (float) ($linea['cantidad'] ?? $linea['stock_fisico'] ?? 0);

        if ($descripcion !== '' && preg_match('/\d{7,}/', $descripcion) === 1) {
            return false;
        }

        if ($costo > 999999 || $subtotal > 999999 || $cantidad > 999999) {
            return false;
        }

        return $descripcion !== '' || filled($linea['inventario_item_id'] ?? null);
    }

    private function validarDocumento(InventarioDocumento $documento, string $tipo): void
    {
        abort_if($documento->tipo !== $tipo, 404);
        abort_if($documento->estado === 'CONFIRMADO', 403, 'Este documento ya fue confirmado.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, array<string, mixed>>  $lineas
     * @return array{0:InventarioCompra,1:int}
     */
    private function guardarCompraConfirmada(Request $request, array $data, Collection $lineas, ?InventarioDocumento $documento = null, ?int $teamId = null): array
    {
        $insumosAfectados = collect();
        $compraCreada = null;
        $idempotente = false;

        DB::transaction(function () use ($request, $data, $lineas, $insumosAfectados, $documento, $teamId, &$compraCreada, &$idempotente): void {
            $documentoBloqueado = null;

            if ($documento) {
                $documentoBloqueado = InventarioDocumento::query()
                    ->whereKey($documento->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_if($documentoBloqueado->tipo !== 'COMPRA', 404);

                if ($documentoBloqueado->estado === 'CONFIRMADO') {
                    $compraId = $documentoBloqueado->metadata['inventario_compra_id'] ?? null;
                    $compraCreada = $compraId
                        ? InventarioCompra::query()->findOrFail((int) $compraId)
                        : InventarioCompra::query()
                            ->where('notas', 'like', '%Documento: '.$documentoBloqueado->nombre_original.'%')
                            ->latest('id')
                            ->firstOrFail();
                    $idempotente = true;

                    return;
                }
            } else {
                $compraExistente = InventarioCompra::query()
                    ->where('team_id', $teamId)
                    ->where('request_uuid', $data['request_uuid'])
                    ->with('detalles')
                    ->lockForUpdate()
                    ->first();

                if ($compraExistente) {
                    $this->asegurarMismaCompraSolicitada($compraExistente, $lineas);

                    $compraCreada = $compraExistente;
                    $idempotente = true;

                    return;
                }
            }

            $lineasOrdenadas = $lineas
                ->sortBy(fn (array $linea) => [(int) $linea['inventario_item_id'], (float) ($linea['cantidad'] ?? 0)])
                ->values();
            $items = $this->bloquearItemsParaLineas($lineasOrdenadas);
            $lineasPreparadas = $this->prepararLineasCompra($lineasOrdenadas, $items);

            if ($lineasPreparadas->isEmpty()) {
                throw ValidationException::withMessages([
                    'detalles' => 'Agrega al menos un insumo valido con cantidad de stock mayor a cero.',
                ]);
            }

            $compra = InventarioCompra::query()->create([
                'proveedor_restaurante_id' => $data['proveedor_restaurante_id'] ?? null,
                'inventario_ubicacion_id' => $data['inventario_ubicacion_id'] ?? null,
                'team_id' => $teamId,
                'user_id' => $request->user()->id,
                'folio' => $this->folio('CMP'),
                'request_uuid' => $data['request_uuid'] ?? null,
                'factura' => $data['factura'] ?? null,
                'forma_pago' => $data['forma_pago'] ?? null,
                'estado' => 'REGISTRADA',
                'subtotal' => 0,
                'impuestos' => (float) ($data['impuestos'] ?? 0),
                'descuentos' => (float) ($data['descuentos'] ?? 0),
                'total' => 0,
                'comprado_at' => Carbon::parse($data['comprado_at'])->toDateString(),
                'recibido_at' => filled($data['recibido_at'] ?? null) ? Carbon::parse($data['recibido_at']) : null,
                'notas' => trim(($data['notas'] ?? '').($documentoBloqueado ? "\nDocumento: {$documentoBloqueado->nombre_original}" : '')),
            ]);

            $total = 0.0;

            foreach ($lineasPreparadas as $linea) {
                $item = $linea['item'];
                $insumosAfectados->push($item->id);
                $cantidadCompra = $linea['cantidad_compra'];
                $cantidadPresentacion = $linea['cantidad_presentacion'];
                $unidadPresentacion = $linea['unidad_presentacion'];
                $cantidadStock = $linea['cantidad_stock'];
                $costoCompra = $linea['costo_compra'];
                $subtotal = $linea['subtotal'];
                $costoStock = $linea['costo_stock'];
                $total += $subtotal;

                $detalle = $compra->detalles()->create([
                    'inventario_item_id' => $item->id,
                    'cantidad_compra' => $cantidadCompra,
                    'unidad_compra' => $linea['unidad_compra'] ?? $linea['unidad'] ?? null,
                    'cantidad_presentacion' => $cantidadPresentacion,
                    'unidad_presentacion' => $unidadPresentacion,
                    'cantidad_stock' => $cantidadStock,
                    'cantidad' => $cantidadStock,
                    'costo_unitario' => $costoStock,
                    'subtotal' => $subtotal,
                    'lote' => $linea['lote'] ?? null,
                    'fecha_caducidad' => $linea['fecha_caducidad'] ?? null,
                    'metadata' => [
                        'documento_id' => $documento?->id,
                        'cantidad_compra' => $cantidadCompra,
                        'unidad_compra' => $linea['unidad_compra'] ?? $linea['unidad'] ?? null,
                        'costo_por_presentacion' => $costoCompra,
                        'cantidad_presentacion' => $cantidadPresentacion,
                        'unidad_presentacion' => $unidadPresentacion,
                        'cantidad_stock' => $cantidadStock,
                        'unidad_stock' => $item->unidad_medida,
                        'captura_simplificada' => $linea['captura'],
                    ],
                ]);

                $this->inventario->mover($item, 'ENTRADA_COMPRA', $cantidadStock, [
                    'user_id' => $request->user()->id,
                    'inventario_ubicacion_id' => $data['inventario_ubicacion_id'] ?? $item->inventario_ubicacion_id ?? null,
                    'proveedor_restaurante_id' => $data['proveedor_restaurante_id'] ?? null,
                    'inventario_compra_id' => $compra->id,
                    'referencia' => $compra->folio,
                    'concepto' => $documentoBloqueado ? 'Compra registrada desde foto' : 'Compra registrada',
                    'costo_unitario' => $costoStock,
                    'movido_at' => Carbon::parse($data['comprado_at'])->endOfDay(),
                    'metadata' => [
                        'documento_id' => $documento?->id,
                        'detalle_id' => $detalle->id,
                        'factura' => $data['factura'] ?? null,
                        'lote' => $linea['lote'] ?? null,
                        'fecha_caducidad' => $linea['fecha_caducidad'] ?? null,
                        'captura_simplificada' => $linea['captura'],
                    ],
                ]);

                InventarioLote::query()->create([
                    'inventario_item_id' => $item->id,
                    'inventario_compra_detalle_id' => $detalle->id,
                    'inventario_ubicacion_id' => $data['inventario_ubicacion_id'] ?? $item->inventario_ubicacion_id ?? null,
                    'lote' => $linea['lote'] ?? null,
                    'cantidad_recibida' => $cantidadStock,
                    'cantidad_restante' => $cantidadStock,
                    'costo_unitario' => $costoStock,
                    'fecha_caducidad' => $linea['fecha_caducidad'] ?? null,
                    'estado' => 'ACTIVO',
                ]);
            }

            $impuestos = (float) ($data['impuestos'] ?? 0);
            $descuentos = (float) ($data['descuentos'] ?? 0);

            $compra->update([
                'subtotal' => round($total, 2),
                'total' => round($total + $impuestos - $descuentos, 2),
            ]);

            if ($documentoBloqueado) {
                $documentoBloqueado->update([
                    'estado' => 'CONFIRMADO',
                    'confirmado_at' => now(),
                    'proveedor_restaurante_id' => $data['proveedor_restaurante_id'] ?? null,
                    'inventario_ubicacion_id' => $data['inventario_ubicacion_id'] ?? null,
                    'metadata' => array_merge($documentoBloqueado->metadata ?? [], ['inventario_compra_id' => $compra->id]),
                ]);
            }

            $compraCreada = $compra;
        });

        $recalculados = $idempotente
            ? 0
            : $this->costeo->recalcularPorInsumos(
                $insumosAfectados,
                $request->user()->id,
                $documento ? 'Compra desde foto' : 'Compra registrada'
            );

        return [$compraCreada, $recalculados];
    }

    private function teamId(Request $request, string $currentTeam): ?int
    {
        $team = $request->route('current_team');

        if ($team instanceof Team) {
            return $team->id;
        }

        return Team::query()->where('slug', $currentTeam)->value('id')
            ?? $request->user()?->current_team_id;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lineas
     */
    private function asegurarMismaCompraSolicitada(InventarioCompra $compra, Collection $lineas): void
    {
        $actual = $compra->detalles
            ->map(fn (InventarioCompraDetalle $detalle) => [
                'inventario_item_id' => (int) $detalle->inventario_item_id,
                'cantidad' => round((float) ($detalle->metadata['captura_simplificada']['cantidad_capturada'] ?? $detalle->cantidad_compra), 4),
                'unidad_capturada' => $detalle->metadata['captura_simplificada']['unidad_capturada'] ?? $detalle->unidad_compra,
                'contenido_por_pieza' => $detalle->metadata['captura_simplificada']['contenido_por_pieza'] ?? null,
                'unidad_contenido' => $detalle->metadata['captura_simplificada']['unidad_contenido'] ?? null,
                'costo_unitario' => $detalle->cantidad_compra > 0
                    ? round((float) $detalle->subtotal / (float) $detalle->cantidad_compra, 4)
                    : 0.0,
            ])
            ->sortBy(fn (array $linea) => [$linea['inventario_item_id'], $linea['cantidad'], $linea['unidad_capturada'], $linea['contenido_por_pieza'], $linea['unidad_contenido'], $linea['costo_unitario']])
            ->values()
            ->all();

        $unidadesBase = InventarioItem::query()
            ->whereIn('id', $lineas->pluck('inventario_item_id')->map(fn ($id) => (int) $id)->all())
            ->pluck('unidad_medida', 'id');

        $solicitado = $lineas
            ->map(fn (array $linea) => [
                'inventario_item_id' => (int) $linea['inventario_item_id'],
                'cantidad' => round((float) $linea['cantidad'], 4),
                'unidad_capturada' => $this->normalizarUnidadCaptura($linea['unidad_capturada'] ?? $linea['unidad_compra'] ?? $linea['unidad'] ?? $unidadesBase[(int) $linea['inventario_item_id']] ?? null),
                'contenido_por_pieza' => filter_var($linea['indicar_contenido'] ?? false, FILTER_VALIDATE_BOOL) ? round((float) ($linea['contenido_por_pieza'] ?? 0), 4) : null,
                'unidad_contenido' => filter_var($linea['indicar_contenido'] ?? false, FILTER_VALIDATE_BOOL) ? $this->normalizarUnidadCaptura($linea['unidad_contenido'] ?? null) : null,
                'costo_unitario' => round((float) ($linea['costo_unitario'] ?? 0), 4),
            ])
            ->sortBy(fn (array $linea) => [$linea['inventario_item_id'], $linea['cantidad'], $linea['unidad_capturada'], $linea['contenido_por_pieza'], $linea['unidad_contenido'], $linea['costo_unitario']])
            ->values()
            ->all();

        if ($actual !== $solicitado) {
            throw ValidationException::withMessages([
                'request_uuid' => 'Esta clave de operacion ya fue usada con otra compra.',
            ]);
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lineas
     */
    private function asegurarMismoConteoSolicitado(InventarioConteo $conteo, Collection $lineas): void
    {
        $actual = $conteo->detalles
            ->map(fn ($detalle) => [
                'inventario_item_id' => (int) $detalle->inventario_item_id,
                'stock_fisico' => round((float) ($detalle->metadata['cantidad_capturada'] ?? $detalle->stock_fisico), 4),
                'unidad_capturada' => $detalle->metadata['unidad_capturada'] ?? null,
                'contenido_por_pieza' => $detalle->metadata['contenido_por_pieza'] ?? null,
                'unidad_contenido' => $detalle->metadata['unidad_contenido'] ?? null,
            ])
            ->sortBy(fn (array $linea) => [$linea['inventario_item_id'], $linea['stock_fisico'], $linea['unidad_capturada'], $linea['contenido_por_pieza'], $linea['unidad_contenido']])
            ->values()
            ->all();

        $unidadesBase = InventarioItem::query()
            ->whereIn('id', $lineas->pluck('inventario_item_id')->map(fn ($id) => (int) $id)->all())
            ->pluck('unidad_medida', 'id');

        $solicitado = $lineas
            ->map(fn (array $linea) => [
                'inventario_item_id' => (int) $linea['inventario_item_id'],
                'stock_fisico' => round((float) $linea['stock_fisico'], 4),
                'unidad_capturada' => $this->normalizarUnidadCaptura($linea['unidad_capturada'] ?? $linea['unidad'] ?? $unidadesBase[(int) $linea['inventario_item_id']] ?? null),
                'contenido_por_pieza' => filter_var($linea['indicar_contenido'] ?? false, FILTER_VALIDATE_BOOL) ? round((float) ($linea['contenido_por_pieza'] ?? 0), 4) : null,
                'unidad_contenido' => filter_var($linea['indicar_contenido'] ?? false, FILTER_VALIDATE_BOOL) ? $this->normalizarUnidadCaptura($linea['unidad_contenido'] ?? null) : null,
            ])
            ->sortBy(fn (array $linea) => [$linea['inventario_item_id'], $linea['stock_fisico'], $linea['unidad_capturada'], $linea['contenido_por_pieza'], $linea['unidad_contenido']])
            ->values()
            ->all();

        if ($actual !== $solicitado) {
            throw ValidationException::withMessages([
                'request_uuid' => 'Esta clave de operacion ya fue usada con otro conteo.',
            ]);
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lineas
     * @return Collection<int, InventarioItem>
     */
    private function bloquearItemsParaLineas(Collection $lineas): Collection
    {
        $itemIds = $lineas
            ->pluck('inventario_item_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();

        if ($itemIds->isEmpty()) {
            return collect();
        }

        return InventarioItem::query()
            ->whereIn('id', $itemIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    private function bloquearItemsParaDetalles(Collection $detalles): Collection
    {
        $itemIds = $detalles
            ->pluck('inventario_item_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();

        if ($itemIds->isEmpty()) {
            return collect();
        }

        return InventarioItem::query()
            ->whereIn('id', $itemIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function aplicarAjusteConteo(InventarioItem $item, InventarioConteo $conteo, InventarioConteoDetalle $detalle, Request $request, array $data): void
    {
        $itemBloqueado = InventarioItem::query()
            ->whereKey($item->id)
            ->lockForUpdate()
            ->firstOrFail();

        $stockAnterior = (float) $itemBloqueado->stock_actual;
        $stockFisico = round((float) $detalle->stock_fisico, 4);
        $ajusteExacto = round($stockFisico - $stockAnterior, 4);

        if (abs($ajusteExacto) < 0.0001) {
            return;
        }

        $tipoDiferencia = $ajusteExacto > 0 ? 'sobrante' : 'faltante';
        $captura = is_array($detalle->metadata) ? $detalle->metadata : [];

        $itemBloqueado->update([
            'stock_actual' => $stockFisico,
        ]);

        InventarioMovimiento::query()->create([
            'inventario_item_id' => $itemBloqueado->id,
            'inventario_ubicacion_id' => $itemBloqueado->inventario_ubicacion_id ?? null,
            'user_id' => $data['user_id'] ?? $request->user()?->id,
            'inventario_conteo_id' => $conteo->id,
            'tipo' => $ajusteExacto > 0 ? 'AJUSTE_POSITIVO' : 'AJUSTE_NEGATIVO',
            'referencia' => $conteo->folio,
            'concepto' => $data['concepto'] ?? "Ajuste por {$tipoDiferencia} en conteo fisico",
            'cantidad' => $ajusteExacto,
            'stock_antes' => $stockAnterior,
            'stock_despues' => $stockFisico,
            'costo_unitario' => (float) ($itemBloqueado->costo_unitario ?? 0),
            'importe' => round(abs($ajusteExacto) * (float) ($itemBloqueado->costo_unitario ?? 0), 2),
            'metadata' => array_merge($data['metadata'] ?? [], [
                'inventario_conteo_detalle_id' => $detalle->id,
                'tipo_diferencia' => $tipoDiferencia,
                'stock_anterior' => $stockAnterior,
                'cantidad_fisica' => $stockFisico,
                'unidad_base' => $captura['unidad_base'] ?? $itemBloqueado->unidad_medida,
                'cantidad_fisica_capturada' => $captura['cantidad_capturada'] ?? null,
                'unidad_capturada' => $captura['unidad_capturada'] ?? null,
                'contenido_por_pieza' => $captura['contenido_por_pieza'] ?? null,
                'unidad_contenido' => $captura['unidad_contenido'] ?? null,
                'diferencia_conteo' => (float) $detalle->diferencia,
            ]),
            'movido_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $captura
     * @return array<string, mixed>
     */
    private function metadataDetalleConteo(array $captura, float $stockAnterior, float $stockFisico, float $diferencia): array
    {
        $tipoDiferencia = abs($diferencia) < 0.0001 ? null : ($diferencia > 0 ? 'sobrante' : 'faltante');

        return array_merge($captura, [
            'stock_anterior' => round($stockAnterior, 4),
            'cantidad_convertida' => round($stockFisico, 4),
            'diferencia' => round($diferencia, 4),
            'tipo_diferencia' => $tipoDiferencia,
        ]);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lineas
     * @param  Collection<int, InventarioItem>  $items
     * @return Collection<int, array<string, mixed>>
     */
    private function prepararLineasCompra(Collection $lineas, Collection $items): Collection
    {
        return $lineas->map(function (array $linea) use ($items): array {
            $item = $items->get((int) $linea['inventario_item_id']);

            if (! $item) {
                throw ValidationException::withMessages([
                    'detalles' => 'Uno de los insumos de la compra ya no existe.',
                ]);
            }

            $captura = $this->prepararCapturaInventario($linea, $item, 'cantidad');
            $cantidadCompra = $captura['cantidad_capturada'];
            $cantidadPresentacion = $captura['cantidad_presentacion'];
            $unidadPresentacion = $captura['unidad_presentacion'];
            $cantidadStock = $captura['cantidad_convertida'];

            if ($cantidadStock <= 0) {
                throw ValidationException::withMessages([
                    'detalles' => "La cantidad de {$item->nombre} debe ser mayor a cero.",
                ]);
            }

            $costoCapturado = array_key_exists('costo_unitario', $linea) && $linea['costo_unitario'] !== null && $linea['costo_unitario'] !== '';
            $costoCompra = $costoCapturado
                ? round((float) $linea['costo_unitario'], 4)
                : round((float) ($item->costo_unitario ?? 0), 4);
            $subtotal = $costoCapturado ? round($cantidadCompra * $costoCompra, 2) : 0.0;

            return $linea + [
                'item' => $item,
                'captura' => $captura,
                'cantidad_compra' => $cantidadCompra,
                'cantidad_presentacion' => $cantidadPresentacion,
                'unidad_presentacion' => $unidadPresentacion,
                'cantidad_stock' => $cantidadStock,
                'costo_compra' => $costoCompra,
                'subtotal' => $subtotal,
                'costo_stock' => $costoCapturado && $cantidadStock > 0 ? round($subtotal / $cantidadStock, 4) : $costoCompra,
            ];
        })->values();
    }

    /**
     * @param  array<string, mixed>  $linea
     * @return array<string, mixed>
     */
    private function prepararCapturaInventario(array $linea, InventarioItem $item, string $campoCantidad): array
    {
        $cantidad = round((float) ($linea[$campoCantidad] ?? 0), 4);

        if ($cantidad <= 0) {
            throw ValidationException::withMessages([
                $campoCantidad => 'La cantidad debe ser mayor a cero.',
            ]);
        }

        $unidadCapturada = $this->normalizarUnidadCaptura($linea['unidad_capturada'] ?? $linea['unidad_compra'] ?? $linea['unidad_presentacion'] ?? $linea['unidad'] ?? $item->unidad_medida);

        if (! in_array($unidadCapturada, ['kilogramos', 'gramos', 'litros', 'mililitros', 'piezas'], true)) {
            throw ValidationException::withMessages([
                'unidad_medida' => 'Usa una unidad valida: kg, g, litro, ml o pieza.',
            ]);
        }

        $indicarContenido = filter_var($linea['indicar_contenido'] ?? false, FILTER_VALIDATE_BOOL);
        $contenidoPorPieza = null;
        $unidadContenido = null;
        $cantidadAConvertir = $cantidad;
        $unidadAConvertir = $unidadCapturada;
        $configuracion = null;

        if ($unidadCapturada === 'piezas') {
            $configuracion = $this->presentacionConfigurada($item);

            if ($indicarContenido) {
                $contenidoPorPieza = round((float) ($linea['contenido_por_pieza'] ?? 0), 4);
                $unidadContenido = $this->normalizarUnidadCaptura($linea['unidad_contenido'] ?? null);

                if ($contenidoPorPieza <= 0 || ! in_array($unidadContenido, ['kilogramos', 'gramos', 'litros', 'mililitros'], true)) {
                    throw ValidationException::withMessages([
                        'contenido_por_pieza' => 'Indica el contenido por pieza y su unidad.',
                    ]);
                }
            } elseif ($configuracion) {
                $contenidoPorPieza = $configuracion['contenido_por_pieza'];
                $unidadContenido = $configuracion['unidad_contenido'];
            }

            if ($contenidoPorPieza !== null && $unidadContenido !== null) {
                $cantidadAConvertir = round($cantidad * $contenidoPorPieza, 4);
                $unidadAConvertir = $unidadContenido;
            }
        } else {
            $indicarContenido = false;
        }

        $cantidadConvertida = $this->inventario->convertirUnidad($cantidadAConvertir, $unidadAConvertir, $item->unidad_medida);

        return [
            'cantidad_capturada' => $cantidad,
            'unidad_capturada' => $unidadCapturada,
            'cantidad_piezas' => $unidadCapturada === 'piezas' ? $cantidad : null,
            'indicar_contenido' => $indicarContenido,
            'contenido_por_pieza' => $unidadCapturada === 'piezas' ? $contenidoPorPieza : null,
            'unidad_contenido' => $unidadCapturada === 'piezas' ? $unidadContenido : null,
            'cantidad_presentacion' => $unidadCapturada === 'piezas' && $contenidoPorPieza !== null ? $contenidoPorPieza : 1.0,
            'unidad_presentacion' => $unidadCapturada === 'piezas' && $unidadContenido !== null ? $unidadContenido : $unidadCapturada,
            'cantidad_convertida' => $cantidadConvertida,
            'unidad_base' => $item->unidad_medida,
            'presentacion_configurada' => $configuracion !== null && ! $indicarContenido,
        ];
    }

    private function normalizarUnidadCaptura(mixed $unidad): string
    {
        return match (strtolower(trim((string) $unidad))) {
            'kg', 'kilogramo', 'kilogramos' => 'kilogramos',
            'g', 'gramo', 'gramos' => 'gramos',
            'l', 'litro', 'litros' => 'litros',
            'ml', 'mililitro', 'mililitros' => 'mililitros',
            'pieza', 'piezas', 'pz', 'pza' => 'piezas',
            default => strtolower(trim((string) $unidad)),
        };
    }

    /**
     * @return array{contenido_por_pieza: float, unidad_contenido: string}|null
     */
    private function presentacionConfigurada(InventarioItem $item): ?array
    {
        $proveedor = $item->proveedores()
            ->wherePivot('activo', true)
            ->whereNotNull('inventario_item_proveedor.cantidad_presentacion')
            ->whereNotNull('inventario_item_proveedor.unidad_presentacion')
            ->orderByDesc('inventario_item_proveedor.es_preferido')
            ->first();

        if (! $proveedor || (float) $proveedor->pivot->cantidad_presentacion <= 0) {
            return null;
        }

        $unidad = $this->normalizarUnidadCaptura($proveedor->pivot->unidad_presentacion);

        if (! in_array($unidad, ['kilogramos', 'gramos', 'litros', 'mililitros'], true)) {
            return null;
        }

        return [
            'contenido_por_pieza' => round((float) $proveedor->pivot->cantidad_presentacion, 4),
            'unidad_contenido' => $unidad,
        ];
    }

    private function itemRules(?int $ignoreId = null, bool $includeStock = true): array
    {
        $rules = [
            'codigo' => ['required', 'string', 'max:40', Rule::unique('inventario_items', 'codigo')->ignore($ignoreId)],
            'nombre' => ['required', 'string', 'max:140'],
            'inventario_categoria_id' => ['nullable', 'integer', 'exists:inventario_categorias,id'],
            'categoria' => ['nullable', 'string', 'max:80'],
            'unidad_base_id' => ['nullable', 'integer', 'exists:inventario_unidades,id'],
            'unidad_compra_preferida_id' => ['nullable', 'integer', 'exists:inventario_unidades,id'],
            'unidad_medida' => ['nullable', 'string', 'max:40'],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'stock_maximo' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'costo_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'ultimo_costo_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'merma_normal_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'dias_caducidad' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'permite_fraccion' => ['nullable', 'boolean'],
            'inventario_ubicacion_id' => ['nullable', 'integer', 'exists:inventario_ubicaciones,id'],
            'ubicacion' => ['nullable', 'string', 'max:120'],
            'activo' => ['nullable', 'boolean'],
        ];

        if ($includeStock) {
            $rules['stock_actual'] = ['required', 'numeric', 'min:0', 'max:999999999'];
        }

        return $rules;
    }

    private function sugerenciasCompra(int $diasAnalisis, int $diasCobertura, ?float $seguridadPorcentaje = null): Collection
    {
        $configuracion = $this->configuracionListaCompras();
        $seguridadPorcentaje ??= (float) $configuracion['seguridad_porcentaje'];
        $ventanas = $this->ventanasPonderadasCompra($diasAnalisis, $configuracion);
        $consumos = $this->movimientosPonderadosPorItem(['SALIDA_VENTA'], $ventanas);
        $mermas = $this->movimientosPonderadosPorItem(['MERMA'], $ventanas);
        $comprasPendientes = $this->comprasPendientesPorItem();

        return InventarioItem::query()
            ->activos()
            ->with(['proveedores' => fn ($query) => $query
                ->wherePivot('activo', true)
                ->orderByDesc('inventario_item_proveedor.es_preferido')
                ->orderBy('nombre')])
            ->orderBy('nombre')
            ->get()
            ->map(function (InventarioItem $item) use ($consumos, $mermas, $comprasPendientes, $diasCobertura, $seguridadPorcentaje, $configuracion, $ventanas) {
                $consumo = $consumos->get($item->id, [
                    'total' => 0.0,
                    'promedio_ponderado' => 0.0,
                    'ventanas' => [],
                ]);
                $merma = $mermas->get($item->id, [
                    'total' => 0.0,
                    'promedio_ponderado' => 0.0,
                    'ventanas' => [],
                ]);

                $consumoTotal = (float) $consumo['total'];
                $promedioPonderado = (float) $consumo['promedio_ponderado'];
                $factorTendencia = $this->factorTendenciaCompra($consumo['ventanas'], $configuracion);
                $promedioDiario = round($promedioPonderado * $factorTendencia, 4);
                $promedioMerma = round((float) $merma['promedio_ponderado'], 4);
                $stockActual = (float) $item->stock_disponible;
                $stockMinimo = (float) $item->stock_minimo;
                $stockMaximo = (float) $item->stock_maximo;
                $pendiente = (float) ($comprasPendientes->get($item->id) ?? 0);
                $demandaProyectada = round($promedioDiario * $diasCobertura, 4);
                $mermaProyectada = round($promedioMerma * $diasCobertura, 4);
                $seguridad = round(($demandaProyectada + $mermaProyectada) * ($seguridadPorcentaje / 100), 4);
                $requerido = round($demandaProyectada + $mermaProyectada + $seguridad, 4);
                $cantidadNeta = round($requerido - $stockActual - $pendiente, 4);
                $recomendado = max(0, $cantidadNeta);

                if ($stockActual <= $stockMinimo && $recomendado <= 0 && $stockMinimo > 0) {
                    $recomendado = max(0, round($stockMinimo - $stockActual - $pendiente, 4));
                }

                if ($stockMaximo > 0) {
                    $capacidadRestante = max(0, round($stockMaximo - $stockActual - $pendiente, 4));
                    $recomendado = min($recomendado, $capacidadRestante);
                }

                $diasDisponibles = $promedioDiario > 0
                    ? round($stockActual / $promedioDiario, 1)
                    : null;

                $proveedor = $item->proveedores->first();
                $presentacion = $this->presentacionCompraSugerida($item, $proveedor, $recomendado);
                $prioridad = $this->prioridadListaCompra($diasDisponibles, $recomendado, $stockActual, $stockMinimo);
                $tendencia = $this->nombreTendencia($factorTendencia);
                $ultimoCosto = (float) ($proveedor?->pivot?->precio_unitario ?? $item->ultimo_costo_unitario ?? $item->costo_unitario ?? 0);
                $costoEstimado = round($presentacion['cantidad_a_comprar'] * $ultimoCosto, 2);
                $noDisponible = [];
                if ($item->costo_unitario === null && $proveedor?->pivot?->precio_unitario === null) {
                    $noDisponible[] = 'costo pendiente';
                }
                if ($stockMinimo <= 0 && $stockMaximo <= 0 && $promedioDiario <= 0) {
                    $noDisponible[] = 'sin minimo/maximo ni consumo real';
                }
                if (! $proveedor) {
                    $noDisponible[] = 'sin proveedor';
                } elseif ((float) ($proveedor->pivot?->cantidad_presentacion ?? 0) <= 0 || blank($proveedor->pivot?->unidad_presentacion)) {
                    $noDisponible[] = 'sin presentacion de compra';
                }
                $motivo = $this->motivoSugerenciaCompra(
                    $item,
                    $demandaProyectada,
                    $seguridad,
                    $stockActual,
                    $pendiente,
                    $diasDisponibles,
                    $tendencia
                );

                return (object) [
                    'item' => $item,
                    'proveedor' => $proveedor,
                    'consumo_total' => $consumoTotal,
                    'consumo_por_ventana' => $consumo['ventanas'],
                    'promedio_diario' => $promedioDiario,
                    'promedio_diario_base' => round($promedioPonderado, 4),
                    'factor_tendencia' => $factorTendencia,
                    'tendencia' => $tendencia,
                    'ventanas_ponderadas' => $ventanas,
                    'demanda_proyectada' => $demandaProyectada,
                    'merma_promedio_diario' => $promedioMerma,
                    'merma_proyectada' => $mermaProyectada,
                    'inventario_seguridad' => $seguridad,
                    'porcentaje_seguridad' => $seguridadPorcentaje,
                    'cantidad_requerida' => $requerido,
                    'stock_actual' => $stockActual,
                    'compras_pendientes' => $pendiente,
                    'cantidad_neta' => $cantidadNeta,
                    'consumo_objetivo' => $demandaProyectada,
                    'dias_disponibles' => $diasDisponibles,
                    'cantidad_recomendada' => $recomendado,
                    'cantidad_a_comprar_redondeada' => $presentacion['cantidad_a_comprar'],
                    'paquetes_a_comprar' => $presentacion['paquetes_a_comprar'],
                    'presentacion_compra' => $presentacion['presentacion_compra'],
                    'sobrante_estimado' => $presentacion['sobrante_estimado'],
                    'costo_estimado' => $costoEstimado,
                    'sugerencia_disponible' => $noDisponible === [],
                    'sugerencia_no_disponible_motivos' => $noDisponible,
                    'motivo' => $motivo,
                    'prioridad' => $prioridad,
                ];
            })
            ->filter(fn ($linea) => $linea->prioridad > 0 || (float) $linea->cantidad_recomendada > 0)
            ->sortBy([
                ['prioridad', 'desc'],
                ['dias_disponibles', 'asc'],
                ['item.nombre', 'asc'],
            ])
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function configuracionListaCompras(): array
    {
        return array_merge([
            'seguridad_porcentaje' => 15,
            'ventana_dias' => 7,
            'ponderaciones' => [0.50, 0.30, 0.20],
            'factor_tendencia_alza' => 1.18,
            'factor_tendencia_baja' => 0.95,
            'umbral_tendencia_porcentaje' => 10,
        ], config('inventario.lista_compras', []));
    }

    /**
     * @param  array<string, mixed>  $configuracion
     * @return Collection<int, array{inicio: CarbonInterface, fin: CarbonInterface, dias: int, peso: float, etiqueta: string, indice: int}>
     */
    private function ventanasPonderadasCompra(int $diasAnalisis, array $configuracion): Collection
    {
        $pesos = collect($configuracion['ponderaciones'] ?? [0.50, 0.30, 0.20])
            ->map(fn ($peso) => max(0, (float) $peso))
            ->filter(fn ($peso) => $peso > 0)
            ->values();
        $totalPeso = max(0.0001, (float) $pesos->sum());
        $ventanaDias = max(1, (int) ceil($diasAnalisis / max(1, $pesos->count())));

        return $pesos->map(function (float $peso, int $indice) use ($totalPeso, $ventanaDias) {
            $inicioOffset = $indice * $ventanaDias;
            $finOffset = ($indice + 1) * $ventanaDias;

            return [
                'inicio' => now()->subDays($finOffset)->startOfDay(),
                'fin' => $indice === 0 ? now()->endOfDay() : now()->subDays($inicioOffset)->endOfDay(),
                'dias' => $ventanaDias,
                'peso' => round($peso / $totalPeso, 4),
                'etiqueta' => $indice === 0 ? 'ultimos_'.$ventanaDias.'_dias' : 'dias_'.($inicioOffset + 1).'_a_'.$finOffset,
                'indice' => $indice,
            ];
        })->values();
    }

    /**
     * @param  array<int, string>  $tipos
     * @param  Collection<int, array{inicio: CarbonInterface, fin: CarbonInterface, dias: int, peso: float, etiqueta: string, indice: int}>  $ventanas
     * @return Collection<int, array{total: float, promedio_ponderado: float, ventanas: array<int, array<string, mixed>>}>
     */
    private function movimientosPonderadosPorItem(array $tipos, Collection $ventanas): Collection
    {
        $acumulados = collect();

        foreach ($ventanas as $ventana) {
            InventarioMovimiento::query()
                ->selectRaw('inventario_item_id, SUM(ABS(cantidad)) as cantidad')
                ->whereIn('tipo', $tipos)
                ->whereBetween('movido_at', [$ventana['inicio'], $ventana['fin']])
                ->groupBy('inventario_item_id')
                ->get()
                ->each(function ($movimiento) use ($acumulados, $ventana): void {
                    $itemId = (int) $movimiento->inventario_item_id;
                    $cantidad = (float) $movimiento->cantidad;
                    $promedio = round($cantidad / max(1, (int) $ventana['dias']), 4);
                    $actual = $acumulados->get($itemId, [
                        'total' => 0.0,
                        'promedio_ponderado' => 0.0,
                        'ventanas' => [],
                    ]);

                    $actual['total'] = round($actual['total'] + $cantidad, 4);
                    $actual['promedio_ponderado'] = round($actual['promedio_ponderado'] + ($promedio * (float) $ventana['peso']), 4);
                    $actual['ventanas'][] = [
                        'etiqueta' => $ventana['etiqueta'],
                        'indice' => (int) $ventana['indice'],
                        'cantidad' => round($cantidad, 4),
                        'promedio_diario' => $promedio,
                        'peso' => (float) $ventana['peso'],
                    ];
                    $acumulados->put($itemId, $actual);
                });
        }

        return $acumulados;
    }

    private function comprasPendientesPorItem(): Collection
    {
        return InventarioDocumentoLinea::query()
            ->with(['item', 'documento'])
            ->whereNotNull('inventario_item_id')
            ->whereHas('documento', fn ($query) => $query
                ->where('tipo', 'COMPRA')
                ->whereNotIn('estado', ['CONFIRMADO', 'CANCELADO', 'CANCELADA']))
            ->get()
            ->filter(fn (InventarioDocumentoLinea $linea) => $linea->item !== null && (float) $linea->cantidad > 0)
            ->groupBy('inventario_item_id')
            ->map(function (Collection $lineas) {
                return round($lineas->sum(function (InventarioDocumentoLinea $linea) {
                    return $this->cantidadPendienteConvertida($linea) ?? 0.0;
                }), 4);
            });
    }

    private function cantidadPendienteConvertida(InventarioDocumentoLinea $linea): ?float
    {
        if (! $linea->item || (float) $linea->cantidad <= 0) {
            return null;
        }

        $unidadCapturada = $this->normalizarUnidadCaptura($linea->unidad ?: $linea->item->unidad_medida);
        $unidadPresentacion = $this->normalizarUnidadCaptura($linea->unidad_presentacion);
        $presentacionEsContenido = $unidadCapturada === 'piezas'
            && (float) $linea->cantidad_presentacion > 0
            && in_array($unidadPresentacion, ['kilogramos', 'gramos', 'litros', 'mililitros'], true);

        try {
            $captura = $this->prepararCapturaInventario([
                'cantidad' => (float) $linea->cantidad,
                'unidad_capturada' => $unidadCapturada,
                'indicar_contenido' => $presentacionEsContenido,
                'contenido_por_pieza' => $linea->cantidad_presentacion,
                'unidad_contenido' => $unidadPresentacion,
            ], $linea->item, 'cantidad');
        } catch (ValidationException) {
            return null;
        }

        return (float) $captura['cantidad_convertida'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $ventanas
     */
    private function factorTendenciaCompra(array $ventanas, array $configuracion): float
    {
        $porIndice = collect($ventanas)->keyBy('indice');
        $reciente = (float) ($porIndice->get(0)['promedio_diario'] ?? 0);
        $anterior = (float) ($porIndice->get(1)['promedio_diario'] ?? 0);
        $umbral = ((float) ($configuracion['umbral_tendencia_porcentaje'] ?? 10)) / 100;

        if ($anterior <= 0 && $reciente > 0) {
            return (float) ($configuracion['factor_tendencia_alza'] ?? 1.18);
        }

        if ($anterior <= 0) {
            return 1.0;
        }

        $variacion = ($reciente - $anterior) / $anterior;

        if ($variacion >= $umbral) {
            return (float) ($configuracion['factor_tendencia_alza'] ?? 1.18);
        }

        if ($variacion <= -$umbral) {
            return (float) ($configuracion['factor_tendencia_baja'] ?? 0.95);
        }

        return 1.0;
    }

    private function nombreTendencia(float $factor): string
    {
        return $factor > 1.0001 ? 'Aumentando' : ($factor < 0.9999 ? 'Disminuyendo' : 'Estable');
    }

    private function prioridadListaCompra(?float $diasDisponibles, float $recomendado, float $stockActual, float $stockMinimo): int
    {
        if ($stockActual <= $stockMinimo || ($diasDisponibles !== null && $diasDisponibles < 1)) {
            return 3;
        }

        if ($diasDisponibles !== null && $diasDisponibles <= 2) {
            return 2;
        }

        if ($diasDisponibles !== null && $diasDisponibles <= 4) {
            return 1;
        }

        return $recomendado > 0 ? 1 : 0;
    }

    private function presentacionCompraSugerida(InventarioItem $item, ?ProveedorRestaurante $proveedor, float $cantidadNeta): array
    {
        $cantidadNeta = max(0, round($cantidadNeta, 4));
        $cantidadPresentacion = (float) ($proveedor?->pivot?->cantidad_presentacion ?? 0);
        $unidadPresentacion = $proveedor?->pivot?->unidad_presentacion;
        $unidadCompra = $proveedor?->pivot?->unidad_compra ?: $item->unidad_medida;
        $cantidadPorPaquete = 0.0;

        if ($cantidadPresentacion > 0 && filled($unidadPresentacion)) {
            try {
                $cantidadPorPaquete = $this->inventario->convertirUnidad($cantidadPresentacion, $this->normalizarUnidadCaptura($unidadPresentacion), $item->unidad_medida);
            } catch (ValidationException) {
                $cantidadPorPaquete = 0.0;
            }
        }

        if ($cantidadPorPaquete <= 0) {
            return [
                'cantidad_a_comprar' => $cantidadNeta,
                'paquetes_a_comprar' => $cantidadNeta > 0 ? $cantidadNeta : 0,
                'presentacion_compra' => $unidadCompra,
                'sobrante_estimado' => 0.0,
            ];
        }

        $paquetes = $cantidadNeta > 0 ? (int) ceil($cantidadNeta / $cantidadPorPaquete) : 0;
        $cantidadCompra = round($paquetes * $cantidadPorPaquete, 4);

        return [
            'cantidad_a_comprar' => $cantidadCompra,
            'paquetes_a_comprar' => $paquetes,
            'presentacion_compra' => trim($unidadCompra.' de '.number_format($cantidadPresentacion, 2).' '.$unidadPresentacion),
            'sobrante_estimado' => round(max(0, $cantidadCompra - $cantidadNeta), 4),
        ];
    }

    private function motivoSugerenciaCompra(
        InventarioItem $item,
        float $demandaProyectada,
        float $seguridad,
        float $stockActual,
        float $pendiente,
        ?float $diasDisponibles,
        string $tendencia
    ): string {
        $cobertura = $diasDisponibles === null ? 'sin consumo reciente medible' : number_format($diasDisponibles, 1).' dias de cobertura';

        return "Se recomienda comprar {$item->nombre} porque la demanda proyectada es ".
            number_format($demandaProyectada, 2).' '.$item->unidad_medida.
            ', la tendencia esta '.$tendencia.
            ', la existencia disponible es '.number_format($stockActual, 2).
            ', hay '.number_format($pendiente, 2).' en documentos pendientes y la seguridad agrega '.
            number_format($seguridad, 2)." ({$cobertura}).";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function aplicarCatalogosInventario(array &$data): void
    {
        if (! empty($data['inventario_categoria_id'])) {
            $categoria = InventarioCategoria::query()->find((int) $data['inventario_categoria_id']);

            if ($categoria) {
                $data['categoria'] = strtoupper($categoria->nombre);
            }
        } else {
            $categoriaNombre = strtoupper((string) ($data['categoria'] ?? 'GENERAL'));
            $categoria = InventarioCategoria::query()->firstOrCreate(
                ['nombre' => $categoriaNombre],
                ['activa' => true]
            );
            $data['inventario_categoria_id'] = $categoria->id;
            $data['categoria'] = $categoriaNombre;
        }

        if (! empty($data['unidad_base_id'])) {
            $unidad = InventarioUnidad::query()->find((int) $data['unidad_base_id']);

            if ($unidad) {
                $data['unidad_medida'] = $unidad->codigo;
            }
        } else {
            $unidad = InventarioUnidad::query()->where('codigo', $data['unidad_medida'] ?? 'piezas')->first();
            $data['unidad_base_id'] = $unidad?->id;
        }

        if (empty($data['unidad_compra_preferida_id'])) {
            $data['unidad_compra_preferida_id'] = $data['unidad_base_id'] ?? null;
        }

        if (! empty($data['inventario_ubicacion_id'])) {
            $ubicacion = InventarioUbicacion::query()->find((int) $data['inventario_ubicacion_id']);

            if ($ubicacion) {
                $data['ubicacion'] = $ubicacion->nombre;
            }
        } elseif (filled($data['ubicacion'] ?? null)) {
            $ubicacion = InventarioUbicacion::query()->firstOrCreate(
                ['nombre' => (string) $data['ubicacion']],
                ['tipo' => 'GENERAL', 'activa' => true]
            );
            $data['inventario_ubicacion_id'] = $ubicacion->id;
        }
    }

    private function csvSafeCell(mixed $value): string
    {
        $value = (string) ($value ?? '');
        $trimmed = ltrim($value);

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function unidadesMedida(): array
    {
        $unidades = InventarioUnidad::query()
            ->activas()
            ->orderBy('dimension')
            ->orderBy('nombre')
            ->pluck('nombre', 'codigo')
            ->all();

        return $unidades !== [] ? $unidades : [
            'kilogramos' => 'Kilogramos',
            'gramos' => 'Gramos',
            'litros' => 'Litros',
            'mililitros' => 'Mililitros',
            'onzas' => 'Onzas',
            'piezas' => 'Piezas',
            'cajas' => 'Cajas',
            'paquetes' => 'Paquetes',
        ];
    }

    private function categoriasSugeridas(): array
    {
        $categorias = InventarioCategoria::query()
            ->activas()
            ->orderBy('nombre')
            ->pluck('nombre')
            ->all();

        return $categorias !== [] ? $categorias : ['CARNES', 'MARISCOS', 'REFRESCOS', 'CERVEZAS', 'VERDURAS', 'LACTEOS', 'FRUTAS', 'LICORES', 'INSUMOS', 'LIMPIEZA', 'GENERAL'];
    }

    private function motivosMerma(): array
    {
        return ['Caducidad', 'Producto danado', 'Error de captura', 'Consumo no registrado', 'Cortesia', 'Robo o perdida', 'Ajuste de unidad de medida'];
    }

    private function proveedorRules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:140'],
            'categoria' => ['nullable', 'string', 'max:80'],
            'contacto' => ['nullable', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'correo' => ['nullable', 'email', 'max:120'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'activo' => ['nullable', 'boolean'],
        ];
    }

    private function parseDate(string $value, CarbonInterface $fallback, bool $endOfDay): CarbonInterface
    {
        try {
            $date = trim($value) !== '' ? Carbon::parse($value) : $fallback;
        } catch (\Throwable) {
            $date = $fallback;
        }

        return $endOfDay ? $date->copy()->endOfDay() : $date->copy()->startOfDay();
    }

    private function reporteConsumo(CarbonInterface $desde, CarbonInterface $hasta): Collection
    {
        $ventas = InventarioMovimiento::query()
            ->selectRaw('inventario_item_id, SUM(ABS(cantidad)) as cantidad, SUM(importe) as importe')
            ->where('tipo', 'SALIDA_VENTA')
            ->whereBetween('movido_at', [$desde, $hasta])
            ->groupBy('inventario_item_id')
            ->get()
            ->keyBy('inventario_item_id');

        $mermas = InventarioMovimiento::query()
            ->selectRaw('inventario_item_id, SUM(ABS(cantidad)) as cantidad, SUM(importe) as importe')
            ->whereIn('tipo', ['MERMA', 'AJUSTE_NEGATIVO'])
            ->whereBetween('movido_at', [$desde, $hasta])
            ->groupBy('inventario_item_id')
            ->get()
            ->keyBy('inventario_item_id');

        $ids = $ventas->keys()->merge($mermas->keys())->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return InventarioItem::query()
            ->whereIn('id', $ids)
            ->orderBy('nombre')
            ->get()
            ->map(function (InventarioItem $item) use ($ventas, $mermas) {
                $venta = $ventas->get($item->id);
                $merma = $mermas->get($item->id);

                return (object) [
                    'item' => $item,
                    'venta_cantidad' => (float) ($venta->cantidad ?? 0),
                    'venta_importe' => (float) ($venta->importe ?? 0),
                    'merma_cantidad' => (float) ($merma->cantidad ?? 0),
                    'merma_importe' => (float) ($merma->importe ?? 0),
                ];
            });
    }

    private function folio(string $prefijo): string
    {
        return $prefijo.'-'.now()->format('Ymd-His').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }
}
