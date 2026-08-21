<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioLote extends Model
{
    protected $table = 'inventario_lotes';

    protected $fillable = [
        'inventario_item_id',
        'inventario_compra_detalle_id',
        'inventario_ubicacion_id',
        'lote',
        'cantidad_recibida',
        'cantidad_restante',
        'costo_unitario',
        'fecha_caducidad',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_recibida' => 'decimal:4',
            'cantidad_restante' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'fecha_caducidad' => 'date',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }

    public function compraDetalle(): BelongsTo
    {
        return $this->belongsTo(InventarioCompraDetalle::class, 'inventario_compra_detalle_id');
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(InventarioUbicacion::class, 'inventario_ubicacion_id');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estado', 'ACTIVO');
    }
}
