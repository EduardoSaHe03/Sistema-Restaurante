<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioAlias extends Model
{
    protected $table = 'inventario_aliases';

    protected $fillable = [
        'inventario_item_id',
        'proveedor_restaurante_id',
        'alias',
        'prioridad',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'prioridad' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(ProveedorRestaurante::class, 'proveedor_restaurante_id');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
