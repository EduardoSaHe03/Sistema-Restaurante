<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioConteoDetalle extends Model
{
    protected $table = 'inventario_conteo_detalles';

    protected $fillable = [
        'inventario_conteo_id',
        'inventario_item_id',
        'stock_sistema',
        'stock_fisico',
        'diferencia',
        'costo_unitario',
        'importe_diferencia',
        'notas',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'stock_sistema' => 'decimal:4',
            'stock_fisico' => 'decimal:4',
            'diferencia' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'importe_diferencia' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function conteo(): BelongsTo
    {
        return $this->belongsTo(InventarioConteo::class, 'inventario_conteo_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }
}
