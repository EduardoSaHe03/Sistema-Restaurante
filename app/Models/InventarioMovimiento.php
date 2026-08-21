<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioMovimiento extends Model
{
    protected $table = 'inventario_movimientos';

    protected $fillable = [
        'inventario_item_id',
        'inventario_ubicacion_id',
        'user_id',
        'orden_id',
        'orden_detalle_id',
        'proveedor_restaurante_id',
        'inventario_compra_id',
        'inventario_merma_id',
        'inventario_conteo_id',
        'tipo',
        'referencia',
        'concepto',
        'cantidad',
        'stock_antes',
        'stock_despues',
        'costo_unitario',
        'importe',
        'metadata',
        'movido_at',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'stock_antes' => 'decimal:4',
            'stock_despues' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'importe' => 'decimal:2',
            'metadata' => 'array',
            'movido_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(InventarioUbicacion::class, 'inventario_ubicacion_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }
}
