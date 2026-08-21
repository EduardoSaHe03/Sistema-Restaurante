<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoReceta extends Model
{
    protected $table = 'producto_recetas';

    protected $fillable = [
        'producto_id',
        'inventario_item_id',
        'cantidad',
        'cantidad_bruta',
        'unidad_medida',
        'merma_porcentaje',
        'costo_unitario_snapshot',
        'costo_total_snapshot',
        'notas',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'cantidad_bruta' => 'decimal:4',
            'merma_porcentaje' => 'decimal:2',
            'costo_unitario_snapshot' => 'decimal:4',
            'costo_total_snapshot' => 'decimal:4',
            'activo' => 'boolean',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }
}
