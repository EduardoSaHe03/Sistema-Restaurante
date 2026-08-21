<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioReserva extends Model
{
    protected $table = 'inventario_reservas';

    protected $fillable = [
        'orden_detalle_id',
        'inventario_item_id',
        'inventario_ubicacion_id',
        'cantidad',
        'estado',
        'reservada_at',
        'consumida_at',
        'liberada_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'reservada_at' => 'datetime',
            'consumida_at' => 'datetime',
            'liberada_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function detalle(): BelongsTo
    {
        return $this->belongsTo(OrdenDetalle::class, 'orden_detalle_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(InventarioUbicacion::class, 'inventario_ubicacion_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('estado', 'ACTIVA');
    }
}
