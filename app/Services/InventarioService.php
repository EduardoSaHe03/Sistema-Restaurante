<?php

namespace App\Services;

use App\Models\ConfiguracionRestaurante;
use App\Models\InventarioItem;
use App\Models\InventarioMerma;
use App\Models\InventarioMovimiento;
use App\Models\InventarioReserva;
use App\Models\InventarioUnidad;
use App\Models\MovimientoSistema;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    public function mover(InventarioItem $item, string $tipo, float $cantidad, array $data = []): InventarioMovimiento
    {
        return DB::transaction(function () use ($item, $tipo, $cantidad, $data): InventarioMovimiento {
            $itemBloqueado = InventarioItem::query()
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $stockAntes = (float) $itemBloqueado->stock_actual;
            $stockDespues = round($stockAntes + $cantidad, 4);

            if ($stockDespues < -0.0001 && $this->bloquearStockNegativo()) {
                throw ValidationException::withMessages([
                    'inventario' => "Stock insuficiente de {$itemBloqueado->nombre}. Disponible: {$stockAntes} {$itemBloqueado->unidad_medida}.",
                ]);
            }

            $costoUnitario = array_key_exists('costo_unitario', $data)
                ? (float) $data['costo_unitario']
                : (float) ($itemBloqueado->costo_unitario ?? 0);
            $movidoAt = $data['movido_at'] ?? now();
            $costoPromedio = $this->costoPromedioDespuesDeMovimiento($itemBloqueado, $tipo, $cantidad, $costoUnitario);

            $itemBloqueado->update([
                'stock_actual' => $stockDespues,
                'costo_unitario' => $costoPromedio,
                'ultimo_costo_unitario' => $cantidad > 0 && $costoUnitario > 0 ? $costoUnitario : $itemBloqueado->ultimo_costo_unitario,
                'ultima_compra_at' => $tipo === 'ENTRADA_COMPRA' ? $movidoAt : $itemBloqueado->ultima_compra_at,
                'ultima_salida_at' => $cantidad < 0 && $tipo !== 'MERMA' ? $movidoAt : $itemBloqueado->ultima_salida_at,
                'ultima_merma_at' => $tipo === 'MERMA' ? $movidoAt : $itemBloqueado->ultima_merma_at,
            ]);

            return InventarioMovimiento::query()->create([
                'inventario_item_id' => $itemBloqueado->id,
                'inventario_ubicacion_id' => $data['inventario_ubicacion_id'] ?? $itemBloqueado->inventario_ubicacion_id ?? null,
                'user_id' => $data['user_id'] ?? null,
                'orden_id' => $data['orden_id'] ?? null,
                'orden_detalle_id' => $data['orden_detalle_id'] ?? null,
                'proveedor_restaurante_id' => $data['proveedor_restaurante_id'] ?? null,
                'inventario_compra_id' => $data['inventario_compra_id'] ?? null,
                'inventario_merma_id' => $data['inventario_merma_id'] ?? null,
                'inventario_conteo_id' => $data['inventario_conteo_id'] ?? null,
                'tipo' => $tipo,
                'referencia' => $data['referencia'] ?? null,
                'concepto' => $data['concepto'] ?? $tipo,
                'cantidad' => round($cantidad, 4),
                'stock_antes' => $stockAntes,
                'stock_despues' => $stockDespues,
                'costo_unitario' => $costoUnitario,
                'importe' => round(abs($cantidad) * $costoUnitario, 2),
                'metadata' => array_merge($data['metadata'] ?? [], [
                    'costo_promedio_anterior' => (float) ($itemBloqueado->costo_unitario ?? 0),
                    'costo_promedio_nuevo' => (float) ($costoPromedio ?? 0),
                    'ultimo_costo_unitario' => $cantidad > 0 && $costoUnitario > 0 ? $costoUnitario : null,
                ]),
                'movido_at' => $movidoAt,
            ]);
        });
    }

    public function reservar(InventarioItem $item, float $cantidad, array $data = []): InventarioReserva
    {
        return DB::transaction(function () use ($item, $cantidad, $data): InventarioReserva {
            if ($cantidad <= 0) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La cantidad a reservar debe ser mayor a cero.',
                ]);
            }

            $itemBloqueado = InventarioItem::query()
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $disponible = (float) $itemBloqueado->stock_actual - (float) ($itemBloqueado->stock_reservado ?? 0);

            if ($cantidad > $disponible + 0.0001 && $this->bloquearStockNegativo()) {
                throw ValidationException::withMessages([
                    'inventario' => "Stock disponible insuficiente de {$itemBloqueado->nombre}. Disponible: {$disponible} {$itemBloqueado->unidad_medida}.",
                ]);
            }

            $itemBloqueado->update([
                'stock_reservado' => round((float) ($itemBloqueado->stock_reservado ?? 0) + $cantidad, 4),
            ]);

            return InventarioReserva::query()->create([
                'orden_detalle_id' => $data['orden_detalle_id'] ?? null,
                'inventario_item_id' => $itemBloqueado->id,
                'inventario_ubicacion_id' => $data['inventario_ubicacion_id'] ?? $itemBloqueado->inventario_ubicacion_id ?? null,
                'cantidad' => round($cantidad, 4),
                'estado' => 'ACTIVA',
                'reservada_at' => $data['reservada_at'] ?? now(),
                'metadata' => $data['metadata'] ?? null,
            ]);
        });
    }

    public function liberarReserva(InventarioReserva $reserva, array $data = []): void
    {
        DB::transaction(function () use ($reserva, $data): void {
            $reservaBloqueada = InventarioReserva::query()
                ->whereKey($reserva->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reservaBloqueada->estado !== 'ACTIVA') {
                return;
            }

            $item = InventarioItem::query()
                ->whereKey($reservaBloqueada->inventario_item_id)
                ->lockForUpdate()
                ->firstOrFail();

            $item->update([
                'stock_reservado' => max(0, round((float) ($item->stock_reservado ?? 0) - (float) $reservaBloqueada->cantidad, 4)),
            ]);

            $reservaBloqueada->update([
                'estado' => $data['estado'] ?? 'LIBERADA',
                'liberada_at' => $data['liberada_at'] ?? now(),
                'metadata' => array_merge($reservaBloqueada->metadata ?? [], $data['metadata'] ?? []),
            ]);
        });
    }

    public function descontarDetalles(iterable $detalles, Orden $orden, ?int $userId = null): void
    {
        foreach ($detalles as $detalle) {
            $this->descontarDetalle($detalle, $orden, $userId);
        }
    }

    public function reservarDetalles(iterable $detalles, ?int $userId = null): void
    {
        DB::transaction(function () use ($detalles, $userId): void {
            foreach ($detalles as $detalle) {
                $this->reservarDetalle($detalle, $userId);
            }
        });
    }

    public function reservarDetalle(OrdenDetalle $detalle, ?int $userId = null): void
    {
        DB::transaction(function () use ($detalle, $userId): void {
            $detalle = OrdenDetalle::query()
                ->with(['producto.inventarioItem', 'producto.recetas.item', 'modificadores.opcion.inventarioItem'])
                ->whereKey($detalle->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($detalle->estado === 'CANCELADO' || $detalle->reservas()->whereIn('estado', ['ACTIVA', 'CONSUMIDA'])->exists()) {
                return;
            }

            foreach ($this->consumosAgrupados($detalle, (int) $detalle->cantidad) as $linea) {
                $item = InventarioItem::query()->find($linea['inventario_item_id']);

                if (! $item || (float) $linea['cantidad'] <= 0) {
                    continue;
                }

                $this->reservar($item, round((float) $linea['cantidad'], 4), [
                    'orden_detalle_id' => $detalle->id,
                    'inventario_ubicacion_id' => $item->inventario_ubicacion_id,
                    'reservada_at' => now(),
                    'metadata' => [
                        'user_id' => $userId,
                        'producto_id' => $linea['producto_id'],
                        'producto' => $linea['producto'],
                        'cantidad_producto' => (int) $detalle->cantidad,
                        'origenes' => $linea['origenes'],
                    ],
                ]);
            }
        });
    }

    public function liberarReservasDetalle(OrdenDetalle $detalle, ?int $userId = null, string $motivo = 'Cancelacion antes de preparar'): void
    {
        $detalle->reservas()
            ->where('estado', 'ACTIVA')
            ->get()
            ->each(fn (InventarioReserva $reserva) => $this->liberarReserva($reserva, [
                'estado' => 'LIBERADA',
                'liberada_at' => now(),
                'metadata' => [
                    'user_id' => $userId,
                    'motivo' => $motivo,
                ],
            ]));
    }

    public function descontarOrden(Orden $orden, ?int $userId = null): void
    {
        $orden->loadMissing([
            'detalles.producto.inventarioItem',
            'detalles.producto.recetas.item',
        ]);

        foreach ($orden->detalles as $detalle) {
            $this->descontarDetalle($detalle, $orden, $userId);
        }
    }

    public function prepararSnapshotDetalle(OrdenDetalle $detalle): array
    {
        return $this->snapshotDetalle($detalle);
    }

    /**
     * @return array<string, mixed>
     */
    public function prepararSnapshotFinancieroDetalle(OrdenDetalle $detalle): array
    {
        $detalle->loadMissing(['producto']);

        if (! $detalle->producto) {
            return [
                'costo_total_snapshot' => 0,
                'ganancia_snapshot' => (float) $detalle->total,
                'margen_porcentaje_snapshot' => 0,
            ];
        }

        $snapshot = $this->snapshotDetalle($detalle);
        $costoUnitario = collect($snapshot)->sum(fn (array $linea) => (float) ($linea['costo_total_por_unidad'] ?? 0));
        $costoTotal = round($costoUnitario * (int) $detalle->cantidad, 4);
        $ventaTotal = (float) $detalle->total;
        $ganancia = round($ventaTotal - $costoTotal, 4);

        return [
            'costo_total_snapshot' => $costoTotal,
            'ganancia_snapshot' => $ganancia,
            'margen_porcentaje_snapshot' => $ventaTotal > 0 ? round(($ganancia / $ventaTotal) * 100, 2) : 0,
        ];
    }

    public function registrarCancelacionPreparada(OrdenDetalle $detalle, int $cantidadCancelada, ?int $userId = null, string $motivo = 'Cancelacion preparada'): void
    {
        if (! $detalle->inventario_descontado_at || $cantidadCancelada <= 0) {
            return;
        }

        DB::transaction(function () use ($detalle, $cantidadCancelada, $userId, $motivo): void {
            $lineas = $this->consumosAgrupados($detalle, $cantidadCancelada);

            foreach ($lineas as $linea) {
                $item = InventarioItem::query()->find($linea['inventario_item_id']);

                if (! $item) {
                    continue;
                }

                $cantidad = round((float) $linea['cantidad'], 4);
                $costo = (float) ($item->costo_unitario ?? 0);
                InventarioMerma::query()->create([
                    'inventario_item_id' => $item->id,
                    'user_id' => $userId,
                    'cantidad' => $cantidad,
                    'costo_unitario' => $costo,
                    'importe' => round($cantidad * $costo, 2),
                    'motivo' => 'Cortesia / cancelacion preparada',
                    'descripcion' => $motivo.' - '.$linea['producto'],
                    'registrada_at' => now(),
                ]);
            }
        });
    }

    public function restaurarOrdenCancelada(Orden $orden, ?int $userId = null, string $motivo = 'Cancelacion de venta'): void
    {
        DB::transaction(function () use ($orden, $userId, $motivo): void {
            $orden->loadMissing(['detalles']);

            foreach ($orden->detalles as $detalle) {
                if (! $detalle->inventario_descontado_at) {
                    continue;
                }

                $movimientos = InventarioMovimiento::query()
                    ->with('item')
                    ->where('orden_detalle_id', $detalle->id)
                    ->where('tipo', 'SALIDA_VENTA')
                    ->get();

                foreach ($movimientos as $movimiento) {
                    if (! $movimiento->item) {
                        continue;
                    }

                    $yaRestaurado = InventarioMovimiento::query()
                        ->where('tipo', 'RESTAURACION_CANCELACION')
                        ->where('metadata->movimiento_origen_id', $movimiento->id)
                        ->exists();

                    if ($yaRestaurado) {
                        continue;
                    }

                    $this->mover($movimiento->item, 'RESTAURACION_CANCELACION', abs((float) $movimiento->cantidad), [
                        'user_id' => $userId,
                        'orden_id' => $orden->id,
                        'orden_detalle_id' => $detalle->id,
                        'referencia' => $orden->folio,
                        'concepto' => $motivo,
                        'costo_unitario' => (float) $movimiento->costo_unitario,
                        'metadata' => [
                            'movimiento_origen_id' => $movimiento->id,
                            'tipo_origen' => $movimiento->tipo,
                            'motivo' => $motivo,
                        ],
                    ]);
                }

                $detalle->forceFill(['inventario_descontado_at' => null])->save();
            }
        });
    }

    private function descontarDetalle(OrdenDetalle $detalle, Orden $orden, ?int $userId = null): void
    {
        DB::transaction(function () use ($detalle, $orden, $userId): void {
            $detalleBloqueado = OrdenDetalle::query()
                ->with(['producto.inventarioItem', 'producto.recetas.item', 'modificadores.opcion.inventarioItem'])
                ->whereKey($detalle->id)
                ->where('orden_id', $orden->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($detalleBloqueado->estado === 'CANCELADO' || $detalleBloqueado->inventario_descontado_at) {
                return;
            }

            $snapshot = $this->snapshotDetalle($detalleBloqueado);
            $lineas = collect($this->consumosAgrupados($detalleBloqueado, (int) $detalleBloqueado->cantidad))
                ->sortBy('inventario_item_id')
                ->values();

            if ($lineas->isEmpty()) {
                $this->registrarVentaSinInventarioConfigurado($detalleBloqueado, $orden, $userId, $snapshot);

                $detalleBloqueado->forceFill(array_merge([
                    'inventario_receta_snapshot' => $snapshot,
                    'inventario_descontado_at' => now(),
                ], $this->prepararSnapshotFinancieroDetalle($detalleBloqueado)))->save();

                return;
            }

            $itemIds = $lineas->pluck('inventario_item_id')->unique()->values()->all();
            $items = $itemIds === []
                ? collect()
                : InventarioItem::query()
                    ->whereIn('id', $itemIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

            $reservas = $itemIds === []
                ? collect()
                : InventarioReserva::query()
                    ->where('orden_detalle_id', $detalleBloqueado->id)
                    ->where('estado', 'ACTIVA')
                    ->whereIn('inventario_item_id', $itemIds)
                    ->orderBy('inventario_item_id')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

            foreach ($lineas as $linea) {
                $item = $items->get((int) $linea['inventario_item_id']);
                $cantidad = round((float) $linea['cantidad'], 4);

                if (! $item || $cantidad <= 0) {
                    continue;
                }

                if ((float) $item->stock_actual - $cantidad < -0.0001 && $this->bloquearStockNegativo()) {
                    throw ValidationException::withMessages([
                        'inventario' => "Stock insuficiente de {$item->nombre}. Disponible: {$item->stock_actual} {$item->unidad_medida}.",
                    ]);
                }
            }

            foreach ($lineas as $linea) {
                $item = $items->get((int) $linea['inventario_item_id']);
                $cantidad = round((float) $linea['cantidad'], 4);

                if (! $item || $cantidad <= 0) {
                    continue;
                }

                $stockAntes = (float) $item->stock_actual;
                $stockDespues = round($stockAntes - $cantidad, 4);
                $costoUnitario = (float) ($item->costo_unitario ?? 0);
                $costoPromedio = $this->costoPromedioDespuesDeMovimiento($item, 'SALIDA_VENTA', -$cantidad, $costoUnitario);

                $item->update([
                    'stock_actual' => $stockDespues,
                    'costo_unitario' => $costoPromedio,
                    'ultima_salida_at' => now(),
                ]);

                InventarioMovimiento::query()->create([
                    'inventario_item_id' => $item->id,
                    'inventario_ubicacion_id' => $item->inventario_ubicacion_id ?? null,
                    'user_id' => $userId,
                    'orden_id' => $orden->id,
                    'orden_detalle_id' => $detalleBloqueado->id,
                    'tipo' => 'SALIDA_VENTA',
                    'referencia' => $orden->folio,
                    'concepto' => "Preparado {$linea['producto']}",
                    'cantidad' => -$cantidad,
                    'stock_antes' => $stockAntes,
                    'stock_despues' => $stockDespues,
                    'costo_unitario' => $costoUnitario,
                    'importe' => round($cantidad * $costoUnitario, 2),
                    'metadata' => [
                        'producto_id' => $linea['producto_id'],
                        'producto' => $linea['producto'],
                        'cantidad_producto' => (float) $detalleBloqueado->cantidad,
                        'consumo_origenes' => $linea['origenes'],
                        'receta_snapshot' => $snapshot,
                        'costo_promedio_anterior' => (float) ($item->costo_unitario ?? 0),
                        'costo_promedio_nuevo' => (float) ($costoPromedio ?? 0),
                        'ultimo_costo_unitario' => null,
                    ],
                    'movido_at' => now(),
                ]);
            }

            foreach ($reservas as $reserva) {
                $item = $items->get((int) $reserva->inventario_item_id);

                if (! $item || $reserva->estado !== 'ACTIVA') {
                    continue;
                }

                $item->update([
                    'stock_reservado' => max(0, round((float) ($item->stock_reservado ?? 0) - (float) $reserva->cantidad, 4)),
                ]);

                $reserva->update([
                    'estado' => 'CONSUMIDA',
                    'consumida_at' => now(),
                    'metadata' => array_merge($reserva->metadata ?? [], [
                        'consumida_por_id' => $userId,
                    ]),
                ]);
            }

            $detalleBloqueado->forceFill(array_merge([
                'inventario_receta_snapshot' => $snapshot,
                'inventario_descontado_at' => now(),
            ], $this->prepararSnapshotFinancieroDetalle($detalleBloqueado)))->save();
        });
    }

    private function consumirReservasDetalle(OrdenDetalle $detalle, ?int $userId = null): void
    {
        $detalle->reservas()
            ->where('estado', 'ACTIVA')
            ->get()
            ->each(function (InventarioReserva $reserva) use ($userId): void {
                DB::transaction(function () use ($reserva, $userId): void {
                    $reservaBloqueada = InventarioReserva::query()
                        ->whereKey($reserva->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($reservaBloqueada->estado !== 'ACTIVA') {
                        return;
                    }

                    $item = InventarioItem::query()
                        ->whereKey($reservaBloqueada->inventario_item_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $item->update([
                        'stock_reservado' => max(0, round((float) ($item->stock_reservado ?? 0) - (float) $reservaBloqueada->cantidad, 4)),
                    ]);

                    $reservaBloqueada->update([
                        'estado' => 'CONSUMIDA',
                        'consumida_at' => now(),
                        'metadata' => array_merge($reservaBloqueada->metadata ?? [], [
                            'consumida_por_id' => $userId,
                        ]),
                    ]);
                });
            });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function consumosAgrupados(OrdenDetalle $detalle, int $cantidadProducto): array
    {
        $snapshot = $this->snapshotDetalle($detalle);
        $producto = $detalle->producto;

        return collect($snapshot)
            ->groupBy('inventario_item_id')
            ->map(function (Collection $lineas) use ($cantidadProducto, $producto) {
                $primera = $lineas->first();
                $cantidad = $lineas->sum(fn (array $linea) => (float) $linea['cantidad_por_unidad']);

                return [
                    'inventario_item_id' => (int) $primera['inventario_item_id'],
                    'producto_id' => $producto?->id,
                    'producto' => $producto?->nombre ?? 'Producto',
                    'cantidad' => max(0, round($cantidad * $cantidadProducto, 4)),
                    'origenes' => $lineas->values()->all(),
                ];
            })
            ->filter(fn (array $linea) => (float) $linea['cantidad'] > 0)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function snapshotDetalle(OrdenDetalle $detalle): array
    {
        if (is_array($detalle->inventario_receta_snapshot) && $detalle->inventario_receta_snapshot !== []) {
            return $detalle->inventario_receta_snapshot;
        }

        $detalle->loadMissing([
            'producto.inventarioItem',
            'producto.recetas.item',
            'modificadores.opcion.inventarioItem',
        ]);

        $producto = $detalle->producto;

        if (! $producto) {
            return [];
        }

        $lineas = [];
        $recetas = $producto->recetas
            ->where('activo', true)
            ->values();

        if ($recetas->isNotEmpty() && $this->recipeStatus($producto)['status'] === InventoryReadinessService::RECETA_VALIDA) {
            foreach ($recetas as $receta) {
                $item = $receta->item;
                $cantidadNeta = (float) $receta->cantidad;
                $merma = min(99.99, max(0, (float) $receta->merma_porcentaje));
                $cantidadBase = round($cantidadNeta / max(0.0001, 1 - ($merma / 100)), 4);
                $unidadOrigen = $receta->unidad_medida ?: $item->unidad_medida;
                $cantidadStock = $this->convertirUnidad($cantidadBase, $unidadOrigen, $item->unidad_medida);
                $costoUnitario = (float) ($item->costo_unitario ?? 0);

                $lineas[] = [
                    'origen' => 'receta',
                    'producto_id' => $producto->id,
                    'producto' => $producto->nombre,
                    'inventario_item_id' => $item->id,
                    'inventario_item' => $item->nombre,
                    'unidad_origen' => $unidadOrigen,
                    'unidad_stock' => $item->unidad_medida,
                    'cantidad_original' => $cantidadNeta,
                    'cantidad_bruta' => $cantidadBase,
                    'merma_porcentaje' => $merma,
                    'cantidad_por_unidad' => $cantidadStock,
                    'costo_unitario' => $costoUnitario,
                    'costo_total_por_unidad' => round($cantidadStock * $costoUnitario, 4),
                    'notas' => $receta->notas,
                ];
            }
        } elseif ($recetas->isEmpty() && $producto->inventarioItem && $producto->inventarioItem->activo && (float) ($producto->cantidad_inventario ?? 0) > 0) {
            $item = $producto->inventarioItem;
            $cantidad = (float) $producto->cantidad_inventario;
            $costoUnitario = (float) ($item->costo_unitario ?? 0);

            $lineas[] = [
                'origen' => 'consumo_simple',
                'producto_id' => $producto->id,
                'producto' => $producto->nombre,
                'inventario_item_id' => $item->id,
                'inventario_item' => $item->nombre,
                'unidad_origen' => $item->unidad_medida,
                'unidad_stock' => $item->unidad_medida,
                'cantidad_original' => $cantidad,
                'cantidad_bruta' => $cantidad,
                'merma_porcentaje' => 0,
                'cantidad_por_unidad' => $cantidad,
                'costo_unitario' => $costoUnitario,
                'costo_total_por_unidad' => round($cantidad * $costoUnitario, 4),
                'notas' => null,
            ];
        }

        foreach ($this->lineasModificadores($detalle) as $lineaModificador) {
            $lineas[] = $lineaModificador;
        }

        return $lineas;
    }

    /**
     * @return array{status: string, reasons: array<int, string>}
     */
    public function recipeStatus(\App\Models\Producto $producto): array
    {
        return app(InventoryReadinessService::class)->recipeStatus($producto);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lineasModificadores(OrdenDetalle $detalle): array
    {
        $lineas = [];

        foreach ($detalle->modificadores as $seleccion) {
            $opcion = $seleccion->opcion;
            $item = $opcion?->inventarioItem;

            if (! $opcion?->afecta_inventario || ! $item || abs((float) $opcion->inventario_delta) < 0.0001) {
                continue;
            }

            $unidadOrigen = $opcion->unidad_medida ?: $item->unidad_medida;
            $cantidadStock = $this->convertirUnidad((float) $opcion->inventario_delta, $unidadOrigen, $item->unidad_medida);
            $costoUnitario = (float) ($item->costo_unitario ?? 0);
            $lineas[] = [
                'origen' => 'modificador',
                'modificador_id' => $seleccion->modificador_id,
                'modificador' => $seleccion->nombre_modificador,
                'opcion_id' => $seleccion->modificador_opcion_id,
                'opcion' => $seleccion->nombre_opcion,
                'inventario_item_id' => $item->id,
                'inventario_item' => $item->nombre,
                'unidad_origen' => $unidadOrigen,
                'unidad_stock' => $item->unidad_medida,
                'cantidad_original' => (float) $opcion->inventario_delta,
                'cantidad_bruta' => (float) $opcion->inventario_delta,
                'merma_porcentaje' => 0,
                'cantidad_por_unidad' => $cantidadStock,
                'costo_unitario' => $costoUnitario,
                'costo_total_por_unidad' => round($cantidadStock * $costoUnitario, 4),
                'notas' => "{$seleccion->nombre_modificador}: {$seleccion->nombre_opcion}",
            ];
        }

        return $lineas;
    }

    /**
     * @param  array<int, array<string, mixed>>  $snapshot
     */
    private function registrarVentaSinInventarioConfigurado(OrdenDetalle $detalle, Orden $orden, ?int $userId, array $snapshot): void
    {
        if (! $detalle->producto) {
            return;
        }

        MovimientoSistema::query()->firstOrCreate(
            [
                'accion' => 'VENTA_SIN_RECETA',
                'modulo' => 'INVENTARIO',
                'registro_tipo' => OrdenDetalle::class,
                'registro_id' => $detalle->id,
            ],
            [
                'user_id' => $userId,
                'datos_anteriores' => null,
                'datos_nuevos' => [
                    'orden_id' => $orden->id,
                    'orden_folio' => $orden->folio,
                    'producto_id' => $detalle->producto->id,
                    'producto' => $detalle->producto->nombre,
                    'cantidad' => (float) $detalle->cantidad,
                    'estado_inventario' => $this->recipeStatus($detalle->producto)['status'],
                    'snapshot' => $snapshot,
                ],
                'motivo' => 'Producto vendido sin receta valida o inventario configurado; no se genero consumo automatico.',
            ]
        );
    }

    public function convertirUnidad(float $cantidad, ?string $unidadOrigen, ?string $unidadDestino): float
    {
        $origen = $this->normalizarUnidad($unidadOrigen);
        $destino = $this->normalizarUnidad($unidadDestino);

        if ($origen === $destino || $origen === '' || $destino === '') {
            return round($cantidad, 4);
        }

        $unidadOrigenModel = InventarioUnidad::query()->where('codigo', $origen)->first();
        $unidadDestinoModel = InventarioUnidad::query()->where('codigo', $destino)->first();

        if ($unidadOrigenModel && $unidadDestinoModel && $unidadOrigenModel->dimension === $unidadDestinoModel->dimension) {
            return round(($cantidad * (float) $unidadOrigenModel->factor_base) / (float) $unidadDestinoModel->factor_base, 4);
        }

        $factores = [
            'masa' => ['gramos' => 1, 'kilogramos' => 1000],
            'volumen' => ['mililitros' => 1, 'litros' => 1000],
            'piezas' => ['piezas' => 1, 'paquetes' => 1, 'cajas' => 1, 'botellas' => 1, 'latas' => 1, 'bolsas' => 1, 'porciones' => 1],
        ];

        foreach ($factores as $familia) {
            if (isset($familia[$origen], $familia[$destino])) {
                return round(($cantidad * $familia[$origen]) / $familia[$destino], 4);
            }
        }

        throw ValidationException::withMessages([
            'unidad_medida' => "No se puede convertir de {$unidadOrigen} a {$unidadDestino}. Usa unidades compatibles.",
        ]);
    }

    private function normalizarUnidad(?string $unidad): string
    {
        return match (strtolower(trim((string) $unidad))) {
            'kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos' => 'kilogramos',
            'g', 'gr', 'gramo', 'gramos' => 'gramos',
            'l', 'lt', 'lts', 'litro', 'litros' => 'litros',
            'ml', 'mililitro', 'mililitros' => 'mililitros',
            'oz', 'onza', 'onzas' => 'onzas',
            'pz', 'pza', 'pieza', 'piezas', 'unidad', 'unidades' => 'piezas',
            'caja', 'cajas' => 'cajas',
            'paquete', 'paquetes' => 'paquetes',
            'botella', 'botellas' => 'botellas',
            'lata', 'latas' => 'latas',
            'bolsa', 'bolsas' => 'bolsas',
            'porcion', 'porciones' => 'porciones',
            default => strtolower(trim((string) $unidad)),
        };
    }

    private function costoPromedioDespuesDeMovimiento(InventarioItem $item, string $tipo, float $cantidad, float $costoUnitario): ?float
    {
        $costoActual = (float) ($item->costo_unitario ?? 0);

        if ($cantidad <= 0 || $costoUnitario <= 0 || ! in_array($tipo, ['ENTRADA_COMPRA', 'AJUSTE_INICIAL'], true)) {
            return $item->costo_unitario !== null ? (float) $item->costo_unitario : null;
        }

        $stockAnterior = max(0, (float) $item->stock_actual);
        $stockNuevo = $stockAnterior + $cantidad;

        if ($stockNuevo <= 0) {
            return round($costoUnitario, 4);
        }

        return round((($stockAnterior * $costoActual) + ($cantidad * $costoUnitario)) / $stockNuevo, 4);
    }

    private function bloquearStockNegativo(): bool
    {
        return (bool) ConfiguracionRestaurante::query()->value('bloquear_stock_negativo');
    }
}
