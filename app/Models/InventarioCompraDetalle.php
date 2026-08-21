<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InventarioCompraDetalle extends Model
{
    protected $table = 'inventario_compra_detalles';

    protected $fillable = [
        'inventario_compra_id',
        'inventario_item_id',
        'cantidad_compra',
        'unidad_compra',
        'cantidad_presentacion',
        'unidad_presentacion',
        'cantidad_stock',
        'cantidad',
        'costo_unitario',
        'subtotal',
        'lote',
        'fecha_caducidad',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'cantidad_compra' => 'decimal:4',
            'cantidad_presentacion' => 'decimal:4',
            'cantidad_stock' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'subtotal' => 'decimal:2',
            'fecha_caducidad' => 'date',
            'metadata' => 'array',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(InventarioCompra::class, 'inventario_compra_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }

    public function loteInventario(): HasOne
    {
        return $this->hasOne(InventarioLote::class, 'inventario_compra_detalle_id');
    }
}
