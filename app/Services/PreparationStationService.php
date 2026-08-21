<?php

namespace App\Services;

use App\Models\EstacionPreparacion;
use App\Models\OrderItemStationStatus;
use App\Models\Orden;
use App\Models\OrdenDetalle;
use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PreparationStationService
{
    /**
     * @param  iterable<int, OrdenDetalle>  $detalles
     * @return array<int, EstacionPreparacion>
     */
    public function crearEstadosParaDetalles(iterable $detalles): array
    {
        return DB::transaction(function () use ($detalles): array {
            $stations = [];

            foreach ($detalles as $detalle) {
                $detalle->loadMissing(['producto.preparationStations', 'estacionPreparacion']);
                $assignedStations = $this->stationsForProduct($detalle->producto, $detalle->estacionPreparacion);

                foreach ($assignedStations as $station) {
                    OrderItemStationStatus::query()->firstOrCreate(
                        [
                            'order_item_id' => $detalle->id,
                            'preparation_station_id' => $station->id,
                        ],
                        [
                            'status' => 'NUEVO',
                            'received_at' => $detalle->enviado_at ?? now(),
                            'station_snapshot' => [
                                'id' => $station->id,
                                'name' => $station->nombre,
                                'screen_code' => $station->codigo,
                            ],
                        ]
                    );

                    $stations[$station->id] = $station;
                }
            }

            return array_values($stations);
        });
    }

    public function marcarTomado(Orden $orden, EstacionPreparacion $station, ?int $numeroEnvio, int $userId): Collection
    {
        return DB::transaction(function () use ($orden, $station, $numeroEnvio, $userId): Collection {
            $statuses = $this->queryStatuses($orden, $station, $numeroEnvio)
                ->where('status', 'NUEVO')
                ->lockForUpdate()
                ->get();

            foreach ($statuses as $status) {
                $status->update([
                    'status' => 'EN_PREPARACION',
                    'started_at' => $status->started_at ?? now(),
                    'updated_by' => $userId,
                ]);

                $this->recalcularEstadoDetalle($status->ordenDetalle);
            }

            return $statuses;
        });
    }

    public function marcarListo(Orden $orden, EstacionPreparacion $station, ?int $numeroEnvio, int $userId): Collection
    {
        return DB::transaction(function () use ($orden, $station, $numeroEnvio, $userId): Collection {
            $statuses = $this->queryStatuses($orden, $station, $numeroEnvio)
                ->whereIn('status', ['NUEVO', 'EN_PREPARACION'])
                ->lockForUpdate()
                ->get();

            foreach ($statuses as $status) {
                $status->update([
                    'status' => 'LISTO',
                    'started_at' => $status->started_at ?? now(),
                    'ready_at' => now(),
                    'updated_by' => $userId,
                ]);

                $this->recalcularEstadoDetalle($status->ordenDetalle);
            }

            return $statuses;
        });
    }

    public function marcarDetalleListo(Orden $orden, OrdenDetalle $detalle, EstacionPreparacion $station, int $userId): Collection
    {
        return DB::transaction(function () use ($orden, $detalle, $station, $userId): Collection {
            if ((int) $detalle->orden_id !== (int) $orden->id) {
                return collect();
            }

            $statuses = OrderItemStationStatus::query()
                ->where('order_item_id', $detalle->id)
                ->whereIn('preparation_station_id', $this->controlledStationIds($station))
                ->whereIn('status', ['NUEVO', 'EN_PREPARACION'])
                ->lockForUpdate()
                ->get();

            foreach ($statuses as $status) {
                $status->update([
                    'status' => 'LISTO',
                    'started_at' => $status->started_at ?? now(),
                    'ready_at' => now(),
                    'updated_by' => $userId,
                ]);
            }

            $this->recalcularEstadoDetalle($detalle->fresh());

            return $statuses;
        });
    }

    public function regresarDetallePendiente(Orden $orden, OrdenDetalle $detalle, EstacionPreparacion $station, int $userId): Collection
    {
        return DB::transaction(function () use ($orden, $detalle, $station, $userId): Collection {
            if ((int) $detalle->orden_id !== (int) $orden->id || in_array($detalle->estado, ['ENTREGADO', 'CANCELADO'], true)) {
                return collect();
            }

            $statuses = OrderItemStationStatus::query()
                ->where('order_item_id', $detalle->id)
                ->whereIn('preparation_station_id', $this->controlledStationIds($station))
                ->where('status', 'LISTO')
                ->lockForUpdate()
                ->get();

            foreach ($statuses as $status) {
                $status->update([
                    'status' => 'EN_PREPARACION',
                    'ready_at' => null,
                    'updated_by' => $userId,
                ]);
            }

            $detalle->forceFill([
                'estado' => 'PREPARANDO',
                'listo_at' => null,
                'preparado_por_id' => null,
            ])->save();

            return $statuses;
        });
    }

    public function marcarEntregado(Orden $orden, OrdenDetalle $detalle, int $userId): bool
    {
        return DB::transaction(function () use ($orden, $detalle, $userId): bool {
            $detalleBloqueado = OrdenDetalle::query()
                ->whereKey($detalle->id)
                ->where('orden_id', $orden->id)
                ->where('estado', 'LISTO')
                ->lockForUpdate()
                ->first();

            if (! $detalleBloqueado) {
                return false;
            }

            $detalleBloqueado->update([
                'estado' => 'ENTREGADO',
                'entregado_at' => now(),
                'entregado_por_id' => $userId,
            ]);

            $orden->load('detalles');

            $detallesActivos = $orden->detalles->where('estado', '!=', 'CANCELADO');

            if ($detallesActivos->isNotEmpty() && $detallesActivos->every(fn (OrdenDetalle $item) => $item->estado === 'ENTREGADO')) {
                $orden->update(['estado' => 'ENTREGADA']);
            }

            return true;
        });
    }

    public function cancelarDetalle(OrdenDetalle $detalle, ?int $userId = null): void
    {
        $detalle->stationStatuses()->update([
            'status' => 'CANCELADO',
            'updated_by' => $userId,
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  iterable<int, OrdenDetalle>  $detalles
     * @return array{cocina: int, barra: int}
     */
    public function contarDestinos(iterable $detalles): array
    {
        $conteo = ['cocina' => 0, 'barra' => 0];

        foreach ($detalles as $detalle) {
            $detalle->loadMissing(['producto.preparationStations', 'estacionPreparacion']);
            $stations = $this->stationsForProduct($detalle->producto, $detalle->estacionPreparacion);
            $cantidad = (int) $detalle->cantidad;

            if ($stations->contains(fn (EstacionPreparacion $station) => strtoupper((string) $station->codigo) === 'BARRA')) {
                $conteo['barra'] += $cantidad;
            }

            if ($stations->contains(fn (EstacionPreparacion $station) => strtoupper((string) $station->codigo) !== 'BARRA')) {
                $conteo['cocina'] += $cantidad;
            }
        }

        return $conteo;
    }

    public function recalcularEstadoDetalle(?OrdenDetalle $detalle): void
    {
        if (! $detalle) {
            return;
        }

        $statuses = $detalle->stationStatuses()->get();

        if ($statuses->isEmpty()) {
            return;
        }

        if ($statuses->contains(fn (OrderItemStationStatus $status) => $status->status === 'CON_PROBLEMA')) {
            $detalle->forceFill(['estado' => 'PREPARANDO'])->save();

            return;
        }

        if ($statuses->every(fn (OrderItemStationStatus $status) => $status->status === 'LISTO')) {
            $detalle->forceFill([
                'estado' => 'LISTO',
                'listo_at' => $detalle->listo_at ?? now(),
                'preparado_por_id' => $statuses->sortByDesc('updated_at')->first()?->updated_by ?? $detalle->preparado_por_id,
            ])->save();

            return;
        }

        if ($statuses->contains(fn (OrderItemStationStatus $status) => in_array($status->status, ['EN_PREPARACION', 'LISTO'], true))) {
            $detalle->forceFill([
                'estado' => 'PREPARANDO',
                'preparacion_iniciada_at' => $detalle->preparacion_iniciada_at ?? now(),
            ])->save();

            return;
        }

        $detalle->forceFill(['estado' => 'ENVIADO'])->save();
    }

    private function queryStatuses(Orden $orden, EstacionPreparacion $station, ?int $numeroEnvio)
    {
        $stationIds = $this->controlledStationIds($station);

        return OrderItemStationStatus::query()
            ->with(['ordenDetalle.producto', 'ordenDetalle.orden.mesa'])
            ->whereIn('preparation_station_id', $stationIds)
            ->whereHas('ordenDetalle', function ($query) use ($orden, $numeroEnvio) {
                $query->where('orden_id', $orden->id)
                    ->where('estado', '!=', 'CANCELADO');

                if ($numeroEnvio && $numeroEnvio > 0) {
                    $query->where('numero_envio', $numeroEnvio);
                }
            });
    }

    /**
     * @return array<int, int>
     */
    public function visibleStationIds(EstacionPreparacion $station): array
    {
        return $this->stationOneControls($station)
            ? EstacionPreparacion::query()
                ->where('activa', true)
                ->where('codigo', '!=', 'BARRA')
                ->pluck('id')
                ->all()
            : [$station->id];
    }

    /**
     * @return array<int, int>
     */
    private function controlledStationIds(EstacionPreparacion $station): array
    {
        return $this->visibleStationIds($station);
    }

    public function stationOneControls(EstacionPreparacion $station): bool
    {
        return strtoupper((string) $station->codigo) === 'ESTACION_1';
    }

    private function stationsForProduct(?Producto $producto, ?EstacionPreparacion $fallback): Collection
    {
        $stations = $producto?->preparationStations
            ? $producto->preparationStations->where('activa', true)->values()
            : collect();

        if ($stations->isNotEmpty()) {
            return $stations;
        }

        return $fallback && $fallback->activa ? collect([$fallback]) : collect();
    }
}
