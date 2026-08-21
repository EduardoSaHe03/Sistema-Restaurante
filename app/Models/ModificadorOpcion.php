<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModificadorOpcion extends Model
{
    protected $table = 'modificador_opciones';

    protected $fillable = [
        'modificador_id',
        'nombre',
        'precio_delta',
        'inventario_item_id',
        'inventario_delta',
        'unidad_medida',
        'afecta_inventario',
        'orden',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio_delta' => 'decimal:2',
            'inventario_delta' => 'decimal:4',
            'afecta_inventario' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function modificador(): BelongsTo
    {
        return $this->belongsTo(Modificador::class);
    }

    public function inventarioItem(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }
}
