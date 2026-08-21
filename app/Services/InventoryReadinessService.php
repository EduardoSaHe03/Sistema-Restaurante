<?php

namespace App\Services;

use App\Models\InventarioItem;
use App\Models\InventarioUnidad;
use App\Models\Producto;
use App\Models\ProductoReceta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class InventoryReadinessService
{
    public const SIN_RECETA = 'SIN_RECETA';
    public const RECETA_INCOMPLETA = 'RECETA_INCOMPLETA';
    public const RECETA_VALIDA = 'RECETA_VALIDA';
    public const CONSUMO_SIMPLE = 'CONSUMO_SIMPLE_CONFIGURADO';

    public function __construct(private readonly InventarioService $inventario)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function audit(): array
    {
        $productos = Schema::hasTable('productos')
            ? Producto::query()->with(['recetas.item', 'inventarioItem'])->orderBy('nombre')->get()
            : collect();

        $recipeStatuses = $productos->mapWithKeys(fn (Producto $producto) => [
            $producto->id => $this->recipeStatus($producto),
        ]);

        $counts = [
            'insumos_total' => $this->count('inventario_items'),
            'insumos_activos' => $this->countWhere('inventario_items', 'activo', true),
            'insumos_inactivos' => $this->countWhere('inventario_items', 'activo', false),
            'insumos_sin_unidad' => $this->itemsWithoutUnit(),
            'insumos_sin_costo' => $this->itemsWithoutCost(),
            'insumos_sin_stock' => $this->itemsWithoutInitialStock(),
            'insumos_sin_stock_minimo' => $this->itemsWithoutMinimumStock(),
            'insumos_sin_stock_maximo' => $this->itemsWithoutMaximumStock(),
            'insumos_sin_proveedor' => $this->itemsWithoutSupplier(),
            'insumos_sin_presentacion_compra' => $this->itemsWithoutPurchasePresentation(),
            'productos_total' => $this->count('productos'),
            'productos_activos' => $this->countWhere('productos', 'activo', true),
            'productos_con_receta' => $recipeStatuses->filter(fn (array $status) => $status['status'] === self::RECETA_VALIDA)->count(),
            'productos_sin_receta' => $recipeStatuses->filter(fn (array $status) => $status['status'] === self::SIN_RECETA)->count(),
            'productos_receta_incompleta' => $recipeStatuses->filter(fn (array $status) => $status['status'] === self::RECETA_INCOMPLETA)->count(),
            'productos_consumo_simple' => $recipeStatuses->filter(fn (array $status) => $status['status'] === self::CONSUMO_SIMPLE)->count(),
            'modificadores_total' => $this->count('modificadores'),
            'modificadores_afectan_inventario' => $this->countWhere('modificador_opciones', 'afecta_inventario', true),
            'modificadores_sin_configuracion_inventario' => $this->modifierOptionsIncomplete(),
            'stock_positivo' => $this->countStock('>', 0),
            'stock_cero' => $this->countStock('=', 0),
            'stock_negativo' => $this->countStock('<', 0),
            'costos_con_costo' => $this->itemsWithCost(),
            'costos_cero' => $this->itemsZeroCost(),
            'costos_invalidos' => $this->itemsInvalidCost(),
            'proveedores_total' => $this->count('proveedores_restaurante'),
            'proveedores_activos' => $this->countWhere('proveedores_restaurante', 'activo', true),
            'proveedores_inactivos' => $this->countWhere('proveedores_restaurante', 'activo', false),
            'conteos_pendientes' => Schema::hasTable('inventario_conteos')
                ? DB::table('inventario_conteos')->where('estado', 'PENDIENTE_AUTORIZACION')->count()
                : 0,
        ];

        $recipeProblems = $productos
            ->map(fn (Producto $producto) => $this->recipeStatus($producto) + ['producto' => $producto->nombre, 'producto_id' => $producto->id])
            ->filter(fn (array $status) => in_array($status['status'], [self::SIN_RECETA, self::RECETA_INCOMPLETA], true))
            ->values()
            ->all();

        $reasons = $this->operationBlockingReasons($counts);

        return [
            'generated_at' => now(),
            'structure_ok' => $this->structureOk(),
            'operation_ready' => $reasons === [],
            'counts' => $counts,
            'last_count' => $this->lastCount(),
            'recipe_problems' => $recipeProblems,
            'negative_stock' => $this->negativeStockItems(),
            'pending_checklist' => $this->pendingChecklist($productos, $recipeStatuses),
            'reasons' => $reasons,
        ];
    }

    /**
     * @return array{structure_ok: bool, operation_ready: bool, errors: array<int, string>, audit: array<string, mixed>}
     */
    public function verify(): array
    {
        $audit = $this->audit();

        return [
            'structure_ok' => $audit['structure_ok'],
            'operation_ready' => $audit['operation_ready'],
            'errors' => $audit['reasons'],
            'audit' => $audit,
        ];
    }

    /**
     * @return array{status: string, reasons: array<int, string>}
     */
    public function recipeStatus(Producto $producto): array
    {
        $producto->loadMissing(['recetas.item', 'inventarioItem']);
        $recetas = $producto->recetas->where('activo', true)->values();

        if ($recetas->isEmpty()) {
            if ($producto->inventarioItem && $producto->inventarioItem->activo && (float) ($producto->cantidad_inventario ?? 0) > 0) {
                return ['status' => self::CONSUMO_SIMPLE, 'reasons' => []];
            }

            return ['status' => self::SIN_RECETA, 'reasons' => ['Sin receta configurada.']];
        }

        $reasons = [];
        foreach ($recetas as $receta) {
            $reasons = array_merge($reasons, $this->recipeLineProblems($receta));
        }

        return $reasons === []
            ? ['status' => self::RECETA_VALIDA, 'reasons' => []]
            : ['status' => self::RECETA_INCOMPLETA, 'reasons' => array_values(array_unique($reasons))];
    }

    /**
     * @return array<int, string>
     */
    public function recipeLineProblems(ProductoReceta $receta): array
    {
        $receta->loadMissing('item');
        $item = $receta->item;
        $problems = [];

        if (! $item) {
            $problems[] = 'Insumo inexistente.';
            return $problems;
        }

        if (! $item->activo) {
            $problems[] = "Insumo inactivo: {$item->nombre}.";
        }

        if ((float) $receta->cantidad <= 0) {
            $problems[] = 'Cantidad debe ser mayor a cero.';
        }

        if (! $this->unitExists($receta->unidad_medida ?: $item->unidad_medida) || ! $this->unitExists($item->unidad_medida)) {
            $problems[] = 'Unidad inexistente.';
        } else {
            try {
                $this->inventario->convertirUnidad(1, $receta->unidad_medida ?: $item->unidad_medida, $item->unidad_medida);
            } catch (ValidationException) {
                $problems[] = 'Unidad incompatible con el insumo.';
            }
        }

        if ((float) $receta->merma_porcentaje < 0 || (float) $receta->merma_porcentaje >= 100) {
            $problems[] = 'Merma fuera de rango.';
        }

        return $problems;
    }

    public function canConvert(float $quantity, string $from, string $to): float
    {
        return $this->inventario->convertirUnidad($quantity, $from, $to);
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $rows
     * @return array{valid: bool, errors: array<int, string>, rows: array<int, array<string, mixed>>}
     */
    public function validateRecipeImport(iterable $rows, bool $overwrite = false): array
    {
        $errors = [];
        $validRows = [];
        $seen = [];

        foreach ($rows as $index => $row) {
            $line = $index + 1;
            $productName = trim((string) ($row['producto'] ?? $row['PRODUCTO'] ?? ''));
            $itemName = trim((string) ($row['insumo'] ?? $row['INSUMO'] ?? ''));
            $quantity = (float) ($row['cantidad'] ?? $row['CANTIDAD'] ?? 0);
            $unit = trim((string) ($row['unidad'] ?? $row['UNIDAD'] ?? ''));
            $key = mb_strtolower($productName.'|'.$itemName);

            $product = Producto::query()->where('nombre', $productName)->orWhere('codigo_interno', $productName)->first();
            $item = InventarioItem::query()->where('nombre', $itemName)->orWhere('codigo', $itemName)->first();

            if ($productName === '' || ! $product) {
                $errors[] = "Linea {$line}: producto inexistente.";
            }

            if ($itemName === '' || ! $item) {
                $errors[] = "Linea {$line}: insumo inexistente.";
            }

            if ($quantity <= 0) {
                $errors[] = "Linea {$line}: cantidad invalida.";
            }

            if ($unit === '' || ! $this->unitExists($unit)) {
                $errors[] = "Linea {$line}: unidad invalida.";
            }

            if (isset($seen[$key])) {
                $errors[] = "Linea {$line}: ingrediente duplicado en el archivo.";
            }
            $seen[$key] = true;

            if ($product && $item && $unit !== '') {
                try {
                    $this->inventario->convertirUnidad(1, $unit, $item->unidad_medida);
                } catch (ValidationException) {
                    $errors[] = "Linea {$line}: unidad incompatible con el insumo.";
                }

                if (! $overwrite && $product->recetas()->where('inventario_item_id', $item->id)->exists()) {
                    $errors[] = "Linea {$line}: la receta ya existe; usa --overwrite.";
                }

                $validRows[] = [
                    'producto_id' => $product->id,
                    'inventario_item_id' => $item->id,
                    'cantidad' => $quantity,
                    'unidad_medida' => $unit,
                    'merma_porcentaje' => (float) ($row['merma'] ?? $row['MERMA'] ?? 0),
                    'notas' => $row['observacion'] ?? $row['OBSERVACION'] ?? null,
                ];
            }
        }

        return ['valid' => $errors === [], 'errors' => array_values(array_unique($errors)), 'rows' => $validRows];
    }

    private function structureOk(): bool
    {
        foreach (['inventario_items', 'inventario_unidades', 'producto_recetas', 'inventario_movimientos', 'inventario_conteos', 'inventario_item_proveedor'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    private function unitExists(?string $unit): bool
    {
        $normalized = $this->normalizeUnit($unit);

        return $normalized !== '' && (
            InventarioUnidad::query()->where('codigo', $normalized)->exists()
            || in_array($normalized, ['gramos', 'kilogramos', 'mililitros', 'litros', 'piezas'], true)
        );
    }

    private function normalizeUnit(?string $unit): string
    {
        return match (strtolower(trim((string) $unit))) {
            'kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos' => 'kilogramos',
            'g', 'gr', 'gramo', 'gramos' => 'gramos',
            'l', 'lt', 'lts', 'litro', 'litros' => 'litros',
            'ml', 'mililitro', 'mililitros' => 'mililitros',
            'pz', 'pza', 'pieza', 'piezas', 'unidad', 'unidades' => 'piezas',
            default => strtolower(trim((string) $unit)),
        };
    }

    private function count(string $table): int
    {
        return Schema::hasTable($table) ? DB::table($table)->count() : 0;
    }

    private function countWhere(string $table, string $column, mixed $value): int
    {
        return Schema::hasTable($table) && Schema::hasColumn($table, $column)
            ? DB::table($table)->where($column, $value)->count()
            : 0;
    }

    private function countStock(string $operator, int $value): int
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->where('stock_actual', $operator, $value)->count()
            : 0;
    }

    private function itemsWithoutUnit(): int
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->where(fn ($query) => $query->whereNull('unidad_medida')->orWhere('unidad_medida', ''))->count()
            : 0;
    }

    private function itemsWithoutCost(): int
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->whereNull('costo_unitario')->count()
            : 0;
    }

    private function itemsWithCost(): int
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->whereNotNull('costo_unitario')->where('costo_unitario', '>=', 0)->count()
            : 0;
    }

    private function itemsZeroCost(): int
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->where('costo_unitario', 0)->count()
            : 0;
    }

    private function itemsInvalidCost(): int
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->whereNotNull('costo_unitario')->where('costo_unitario', '<', 0)->count()
            : 0;
    }

    private function itemsWithoutInitialStock(): int
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->where('stock_actual', 0)->count()
            : 0;
    }

    private function itemsWithoutMinimumStock(): int
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->where('stock_minimo', 0)->count()
            : 0;
    }

    private function itemsWithoutMaximumStock(): int
    {
        return Schema::hasTable('inventario_items') && Schema::hasColumn('inventario_items', 'stock_maximo')
            ? DB::table('inventario_items')->where('stock_maximo', 0)->count()
            : 0;
    }

    private function itemsWithoutSupplier(): int
    {
        return Schema::hasTable('inventario_items')
            ? InventarioItem::query()->doesntHave('proveedores')->count()
            : 0;
    }

    private function itemsWithoutPurchasePresentation(): int
    {
        return Schema::hasTable('inventario_item_proveedor')
            ? InventarioItem::query()->whereDoesntHave('proveedores', fn ($query) => $query
                ->whereNotNull('inventario_item_proveedor.cantidad_presentacion')
                ->where('inventario_item_proveedor.cantidad_presentacion', '>', 0)
                ->whereNotNull('inventario_item_proveedor.unidad_presentacion')
            )->count()
            : 0;
    }

    private function modifierOptionsIncomplete(): int
    {
        if (! Schema::hasTable('modificador_opciones')) {
            return 0;
        }

        return DB::table('modificador_opciones')
            ->where('afecta_inventario', true)
            ->where(fn ($query) => $query
                ->whereNull('inventario_item_id')
                ->orWhereNull('inventario_delta')
                ->orWhere('inventario_delta', 0)
                ->orWhereNull('unidad_medida')
                ->orWhere('unidad_medida', '')
            )
            ->count();
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<int, string>
     */
    private function operationBlockingReasons(array $counts): array
    {
        $reasons = [];
        foreach ([
            'productos_sin_receta' => 'productos sin receta',
            'productos_receta_incompleta' => 'productos con receta incompleta',
            'insumos_sin_costo' => 'insumos sin costo',
            'insumos_sin_stock' => 'insumos sin stock inicial',
            'insumos_sin_stock_minimo' => 'insumos sin stock minimo',
            'insumos_sin_stock_maximo' => 'insumos sin stock maximo',
            'insumos_sin_proveedor' => 'insumos sin proveedor',
            'insumos_sin_presentacion_compra' => 'insumos sin presentacion de compra',
            'stock_negativo' => 'insumos con stock negativo',
            'modificadores_sin_configuracion_inventario' => 'modificadores con inventario incompleto',
        ] as $key => $label) {
            if (($counts[$key] ?? 0) > 0) {
                $reasons[] = "{$counts[$key]} {$label}.";
            }
        }

        return $reasons;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lastCount(): ?array
    {
        if (! Schema::hasTable('inventario_conteos')) {
            return null;
        }

        $count = DB::table('inventario_conteos')->latest('contado_at')->first();

        return $count ? [
            'folio' => $count->folio,
            'estado' => $count->estado,
            'contado_at' => $count->contado_at,
            'tipo' => $count->tipo ?? 'NORMAL',
        ] : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function negativeStockItems(): array
    {
        return Schema::hasTable('inventario_items')
            ? DB::table('inventario_items')->where('stock_actual', '<', 0)->orderBy('nombre')->get(['id', 'nombre', 'stock_actual', 'unidad_medida'])->map(fn ($row) => (array) $row)->all()
            : [];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Producto>  $productos
     * @param  \Illuminate\Support\Collection<int, array{status: string, reasons: array<int, string>}>  $recipeStatuses
     * @return array<int, string>
     */
    private function pendingChecklist($productos, $recipeStatuses): array
    {
        $items = [];

        foreach ($productos as $producto) {
            $status = $recipeStatuses->get($producto->id);
            if (in_array($status['status'], [self::SIN_RECETA, self::RECETA_INCOMPLETA], true)) {
                $items[] = "{$producto->nombre} - receta";
            }
        }

        InventarioItem::query()->orderBy('nombre')->limit(200)->get()->each(function (InventarioItem $item) use (&$items): void {
            if ($item->costo_unitario === null) {
                $items[] = "{$item->nombre} - costo";
            }
            if ((float) $item->stock_actual === 0.0) {
                $items[] = "{$item->nombre} - stock inicial";
            }
            if ((float) $item->stock_minimo === 0.0) {
                $items[] = "{$item->nombre} - stock minimo";
            }
            if ((float) ($item->stock_maximo ?? 0) === 0.0) {
                $items[] = "{$item->nombre} - stock maximo";
            }
            if ($item->proveedores()->count() === 0) {
                $items[] = "{$item->nombre} - proveedor/presentacion";
            }
        });

        return array_values(array_unique($items));
    }
}
