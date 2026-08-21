<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioDocumentoLinea extends Model
{
    protected $table = 'inventario_documento_lineas';

    protected $fillable = [
        'inventario_documento_id',
        'inventario_item_id',
        'descripcion_original',
        'cantidad',
        'unidad',
        'cantidad_presentacion',
        'unidad_presentacion',
        'costo_unitario',
        'subtotal',
        'stock_sistema',
        'stock_fisico',
        'diferencia',
        'confianza',
        'requiere_revision',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'cantidad_presentacion' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'subtotal' => 'decimal:2',
            'stock_sistema' => 'decimal:4',
            'stock_fisico' => 'decimal:4',
            'diferencia' => 'decimal:4',
            'confianza' => 'integer',
            'requiere_revision' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(InventarioDocumento::class, 'inventario_documento_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }
}
