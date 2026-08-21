<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\ProductoCostoHistorial;
use Illuminate\Support\Facades\DB;

class RecipeCostService
{
    public function __construct(private InventarioService $inventario)
    {
    }

    /**
     * @return array<string, mixed>
     * oh estas haciendo magea continua 
     */
    public function calcularProducto(Producto $producto): array
    {
        $producto->loadMissing(['inventarioItem', 'recetas.item']);

        $lineas = collect();
        $recetas = $producto->recetas
            ->where('activo', true)
            ->filter(fn ($receta) => $receta->item !== null && (float) $receta->cantidad > 0);

        if ($recetas->isNotEmpty()) {
            $lineas = $recetas->map(function ($receta) use ($producto) {
                $item = $receta->item;
                $cantidadNeta = (float) $receta->cantidad;
                $merma = min(99.99, max(0, (float) $receta->merma_porcentaje));
                $cantidadBruta = round($cantidadNeta / max(0.0001, 1 - ($merma / 100)), 4);
                $unidadOrigen = $receta->unidad_medida ?: $item->unidad_medida;
                $cantidadStock = $this->inventario->convertirUnidad($cantidadBruta, $unidadOrigen, $item->unidad_medida);
                $costoUnitario = (float) ($item->costo_unitario ?? 0);
                $costoTotal = round($cantidadStock * $costoUnitario, 4);

                return [
                    'origen' => 'receta',
                    'producto_id' => $producto->id,
                    'producto' => $producto->nombre,
                    'receta_id' => $receta->id,
                    'inventario_item_id' => $item->id,
                    'inventario_item' => $item->nombre,
                    'cantidad_neta' => $cantidadNeta,
                    'cantidad_bruta' => $cantidadBruta,
                    'unidad_origen' => $unidadOrigen,
                    'unidad_stock' => $item->unidad_medida,
                    'cantidad_stock' => $cantidadStock,
                    'merma_porcentaje' => $merma,
                    'costo_unitario' => $costoUnitario,
                    'costo_total' => $costoTotal,
                    'notas' => $receta->notas,
                ];
            })->values();
        } elseif ($producto->inventarioItem && (float) ($producto->cantidad_inventario ?? 0) > 0) {
            $item = $producto->inventarioItem;
            $cantidad = (float) $producto->cantidad_inventario;
            $costoUnitario = (float) ($item->costo_unitario ?? 0);

            $lineas = collect([[
                'origen' => 'consumo_simple',
                'producto_id' => $producto->id,
                'producto' => $producto->nombre,
                'receta_id' => null,
                'inventario_item_id' => $item->id,
                'inventario_item' => $item->nombre,
                'cantidad_neta' => $cantidad,
                'cantidad_bruta' => $cantidad,
                'unidad_origen' => $item->unidad_medida,
                'unidad_stock' => $item->unidad_medida,
                'cantidad_stock' => $cantidad,
                'merma_porcentaje' => 0,
                'costo_unitario' => $costoUnitario,
                'costo_total' => round($cantidad * $costoUnitario, 4),
                'notas' => null,
            ]]);
        }

        $precioVenta = (float) ($producto->precio ?? 0);
        $costoTotal = round($lineas->sum(fn (array $linea) => (float) $linea['costo_total']), 4);
        $ganancia = round($precioVenta - $costoTotal, 4);
        $margen = $precioVenta > 0 ? round(($ganancia / $precioVenta) * 100, 2) : 0;
        $porcentajeCosto = $precioVenta > 0 ? round(($costoTotal / $precioVenta) * 100, 2) : 0;

        return [
            'precio_venta' => $precioVenta,
            'costo_total' => $costoTotal,
            'ganancia_bruta' => $ganancia,
            'margen_porcentaje' => $margen,
            'porcentaje_costo' => $porcentajeCosto,
            'lineas' => $lineas->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function actualizarProducto(Producto $producto, ?int $userId = null, string $motivo = 'Recalculo de receta'): array
    {
        return DB::transaction(function () use ($producto, $userId, $motivo): array {
            $producto = Producto::query()
                ->with(['inventarioItem', 'recetas.item'])
                ->whereKey($producto->id)
                ->lockForUpdate()
                ->firstOrFail();

            $calculo = $this->calcularProducto($producto);

            foreach ($calculo['lineas'] as $linea) {
                if (($linea['origen'] ?? null) !== 'receta' || empty($linea['receta_id'])) {
                    continue;
                }

                $producto->recetas()->whereKey($linea['receta_id'])->update([
                    'cantidad_bruta' => $linea['cantidad_bruta'],
                    'costo_unitario_snapshot' => $linea['costo_unitario'],
                    'costo_total_snapshot' => $linea['costo_total'],
                ]);
            }

            $producto->forceFill([
                'costo_aproximado' => $calculo['costo_total'],
                'costo_receta_actual' => $calculo['costo_total'],
                'ganancia_bruta_actual' => $calculo['ganancia_bruta'],
                'margen_porcentaje_actual' => $calculo['margen_porcentaje'],
                'porcentaje_costo_actual' => $calculo['porcentaje_costo'],
                'costeado_at' => now(),
            ])->save();

            ProductoCostoHistorial::query()->create([
                'producto_id' => $producto->id,
                'user_id' => $userId,
                'precio_venta' => $calculo['precio_venta'],
                'costo_total' => $calculo['costo_total'],
                'ganancia_bruta' => $calculo['ganancia_bruta'],
                'margen_porcentaje' => $calculo['margen_porcentaje'],
                'porcentaje_costo' => $calculo['porcentaje_costo'],
                'detalle_calculo' => $calculo['lineas'],
                'motivo' => $motivo,
                'calculado_at' => now(),
            ]);

            return $calculo;
        });
    }

    /**
     * @param  iterable<int, int>  $itemIds
     */
    public function recalcularPorInsumos(iterable $itemIds, ?int $userId = null, string $motivo = 'Cambio de costo de insumo'): int
    {
        $ids = collect($itemIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return 0;
        }

        return Producto::query()
            ->where(function ($query) use ($ids) {
                $query
                    ->whereIn('inventario_item_id', $ids)
                    ->orWhereHas('recetas', fn ($recetaQuery) => $recetaQuery->whereIn('inventario_item_id', $ids));
            })
            ->with(['inventarioItem', 'recetas.item'])
            ->get()
            ->map(fn (Producto $producto) => $this->actualizarProducto($producto, $userId, $motivo))
            ->count();
    }

    /**
     * @param  array<int, array<string, mixed>>  $snapshotInventario
     * @return array<string, mixed>
     */
    public function calcularVenta(Producto $producto, int $cantidad, float $precioUnitario, array $snapshotInventario = []): array
    {
        $lineas = collect($snapshotInventario !== [] ? $snapshotInventario : $this->calcularProducto($producto)['lineas']);
        $costoUnitario = round($lineas->sum(fn (array $linea) => (float) ($linea['costo_total_por_unidad'] ?? $linea['costo_total'] ?? 0)), 4);
        $costoTotal = round($costoUnitario * max(1, $cantidad), 4);
        $ventaTotal = round($precioUnitario * max(1, $cantidad), 4);
        $ganancia = round($ventaTotal - $costoTotal, 4);

        return [
            'costo_unitario' => $costoUnitario,
            'costo_total' => $costoTotal,
            'venta_total' => $ventaTotal,
            'ganancia' => $ganancia,
            'margen_porcentaje' => $ventaTotal > 0 ? round(($ganancia / $ventaTotal) * 100, 2) : 0,
        ];
    }
}
