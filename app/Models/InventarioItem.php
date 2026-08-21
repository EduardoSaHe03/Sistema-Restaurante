<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventarioItem extends Model
{
    protected $table = 'inventario_items';

    protected $fillable = [
        'codigo',
        'nombre',
        'inventario_categoria_id',
        'categoria',
        'unidad_base_id',
        'unidad_compra_preferida_id',
        'unidad_medida',
        'stock_actual',
        'stock_reservado',
        'stock_minimo',
        'stock_maximo',
        'costo_unitario',
        'ultimo_costo_unitario',
        'merma_normal_porcentaje',
        'dias_caducidad',
        'permite_fraccion',
        'inventario_ubicacion_id',
        'ubicacion',
        'ultima_compra_at',
        'ultima_salida_at',
        'ultima_merma_at',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'stock_actual' => 'decimal:4',
            'stock_reservado' => 'decimal:4',
            'stock_minimo' => 'decimal:4',
            'stock_maximo' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'ultimo_costo_unitario' => 'decimal:4',
            'merma_normal_porcentaje' => 'decimal:2',
            'dias_caducidad' => 'integer',
            'permite_fraccion' => 'boolean',
            'ultima_compra_at' => 'datetime',
            'ultima_salida_at' => 'datetime',
            'ultima_merma_at' => 'datetime',
            'activo' => 'boolean',
        ];
    }

    public function categoriaInventario(): BelongsTo
    {
        return $this->belongsTo(InventarioCategoria::class, 'inventario_categoria_id');
    }

    public function unidadBase(): BelongsTo
    {
        return $this->belongsTo(InventarioUnidad::class, 'unidad_base_id');
    }

    public function unidadCompraPreferida(): BelongsTo
    {
        return $this->belongsTo(InventarioUnidad::class, 'unidad_compra_preferida_id');
    }

    public function ubicacionInventario(): BelongsTo
    {
        return $this->belongsTo(InventarioUbicacion::class, 'inventario_ubicacion_id');
    }

    public function proveedores(): BelongsToMany
    {
        return $this->belongsToMany(ProveedorRestaurante::class, 'inventario_item_proveedor', 'inventario_item_id', 'proveedor_restaurante_id')
            ->withPivot(['precio_unitario', 'unidad_compra', 'cantidad_presentacion', 'unidad_presentacion', 'tiempo_entrega_dias', 'es_preferido', 'activo', 'notas'])
            ->withTimestamps();
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'inventario_item_id');
    }

    public function recetas(): HasMany
    {
        return $this->hasMany(ProductoReceta::class, 'inventario_item_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(InventarioMovimiento::class, 'inventario_item_id');
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(InventarioAlias::class, 'inventario_item_id');
    }

    public function lotes(): HasMany
    {
        return $this->hasMany(InventarioLote::class, 'inventario_item_id');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(InventarioReserva::class, 'inventario_item_id');
    }

    public function compraDetalles(): HasMany
    {
        return $this->hasMany(InventarioCompraDetalle::class, 'inventario_item_id');
    }

    public function mermas(): HasMany
    {
        return $this->hasMany(InventarioMerma::class, 'inventario_item_id');
    }

    public function conteoDetalles(): HasMany
    {
        return $this->hasMany(InventarioConteoDetalle::class, 'inventario_item_id');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function getEstaBajoStockAttribute(): bool
    {
        return (float) $this->stock_disponible <= (float) $this->stock_minimo;
    }

    public function getStockDisponibleAttribute(): float
    {
        return round((float) $this->stock_actual - (float) ($this->stock_reservado ?? 0), 4);
    }

    public function getCantidadCompraSugeridaAttribute(): float
    {
        $objetivo = (float) $this->stock_maximo > 0
            ? (float) $this->stock_maximo
            : (float) $this->stock_minimo;

        if ($objetivo <= 0 || ! $this->esta_bajo_stock) {
            return 0;
        }

        return max(0, round($objetivo - (float) $this->stock_disponible, 2));
    }

    public function getValorActualAttribute(): float
    {
        return round((float) $this->stock_actual * (float) ($this->costo_unitario ?? 0), 2);
    }
}
