<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\PagoDetalle;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReporteVentasController extends Controller
{
    public function ventas(Request $request, string $currentTeam): View
    {
        abort_unless($request->user()?->tienePermiso('REPORTES.VER'), 403, 'No tienes permiso para consultar reportes de ventas.');

        return view('admin.reporte-ventas', $this->datosVentas($request));
    }

    public function ventasTicket(Request $request, string $currentTeam): View
    {
        abort_unless($request->user()?->tienePermiso('REPORTES.VER'), 403, 'No tienes permiso para imprimir reportes de ventas.');

        $datos = $this->datosVentas($request, 12);

        return view('admin.ticket-generico', [
            'titulo' => 'REPORTE DE VENTAS',
            'subtitulo' => $datos['fechaInicio'].' al '.$datos['fechaFin'],
            'meta' => [
                'Fecha' => now()->format('d/m/Y H:i'),
                'Pagos' => number_format((int) $datos['totalPagos']),
                'Generado por' => $request->user()?->name ?? 'Sistema',
            ],
            'secciones' => [
                [
                    'titulo' => 'Resumen',
                    'filas' => [
                        ['Total ganado', '$'.number_format((float) $datos['totalGanado'], 2)],
                        ['Cortesias', '$'.number_format((float) $datos['totalCortesia'], 2)],
                        ['Ticket prom.', '$'.number_format((float) $datos['ticketPromedio'], 2)],
                    ],
                ],
                [
                    'titulo' => 'Metodos',
                    'filas' => $datos['resumenMetodos']
                        ->map(fn ($metodo) => [
                            $metodo->nombre.' ('.(int) $metodo->operaciones.')',
                            '$'.number_format((float) $metodo->total, 2),
                        ])
                        ->values()
                        ->all(),
                ],
                [
                    'titulo' => 'Ultimos pagos',
                    'filas' => $datos['pagos']
                        ->map(fn (Pago $pago) => [
                            trim(($pago->pagado_at?->format('d/m H:i') ?? '').' '.$pago->folio),
                            '$'.number_format((float) $pago->total_pagado, 2),
                        ])
                        ->values()
                        ->all(),
                ],
            ],
            'pie' => 'No incluye cortesias en total ganado.',
            'autoprint' => $request->boolean('autoprint', true),
        ]);
    }

    private function datosVentas(Request $request, ?int $limitePagos = null): array
    {
        $inicio = $this->fechaInicio($request->query('fecha_inicio'));
        $fin = $this->fechaFin($request->query('fecha_fin'));

        if ($inicio->greaterThan($fin)) {
            [$inicio, $fin] = [$fin->copy()->startOfDay(), $inicio->copy()->endOfDay()];
        }

        $resumenMetodos = PagoDetalle::query()
            ->select([
                'metodos_pago.codigo',
                'metodos_pago.nombre',
                DB::raw('COUNT(DISTINCT pagos.id) AS operaciones'),
                DB::raw('SUM(pago_detalles.monto) AS total'),
            ])
            ->join('pagos', 'pagos.id', '=', 'pago_detalles.pago_id')
            ->join('metodos_pago', 'metodos_pago.id', '=', 'pago_detalles.metodo_pago_id')
            ->where('pagos.estado', 'REGISTRADO')
            ->whereBetween('pagos.pagado_at', [$inicio, $fin])
            ->groupBy('metodos_pago.codigo', 'metodos_pago.nombre')
            ->orderByRaw("CASE metodos_pago.codigo WHEN 'EFECTIVO' THEN 1 WHEN 'TRANSFERENCIA' THEN 2 WHEN 'TARJETA' THEN 3 WHEN 'PAGO_MIXTO' THEN 4 WHEN 'CORTESIA' THEN 5 ELSE 99 END")
            ->orderBy('metodos_pago.nombre')
            ->get();

        $totalCortesia = (float) $resumenMetodos
            ->where('codigo', 'CORTESIA')
            ->sum(fn ($item) => (float) $item->total);

        $totalGanado = (float) $resumenMetodos
            ->reject(fn ($item) => $item->codigo === 'CORTESIA')
            ->sum(fn ($item) => (float) $item->total);

        $pagosQuery = Pago::query()
            ->with(['orden.mesa', 'orden.mesero', 'cajero', 'detalles.metodoPago'])
            ->where('estado', 'REGISTRADO')
            ->whereBetween('pagado_at', [$inicio, $fin])
            ->latest('pagado_at')
            ->latest('id');

        $totalPagos = (clone $pagosQuery)->count();
        $pagos = $limitePagos
            ? $pagosQuery->limit($limitePagos)->get()
            : $pagosQuery->paginate(20)->withQueryString();

        $ticketPromedio = $totalPagos > 0
            ? $totalGanado / max(1, $totalPagos)
            : 0;

        return [
            'fechaInicio' => $inicio->toDateString(),
            'fechaFin' => $fin->toDateString(),
            'resumenMetodos' => $resumenMetodos,
            'pagos' => $pagos,
            'totalPagos' => $totalPagos,
            'totalGanado' => $totalGanado,
            'totalCortesia' => $totalCortesia,
            'ticketPromedio' => $ticketPromedio,
        ];
    }

    private function fechaInicio(mixed $fecha): CarbonInterface
    {
        return ($this->fechaDesdeInput($fecha) ?? now())->startOfDay();
    }

    private function fechaFin(mixed $fecha): CarbonInterface
    {
        return ($this->fechaDesdeInput($fecha) ?? now())->endOfDay();
    }

    private function fechaDesdeInput(mixed $fecha): ?Carbon
    {
        if (blank($fecha)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', (string) $fecha);
        } catch (\Throwable) {
            return null;
        }
    }
}
