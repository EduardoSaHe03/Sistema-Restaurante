<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioMerma extends Model
{
    protected $table = 'inventario_mermas';

    protected $fillable = [
        'inventario_item_id',
        'user_id',
        'cantidad',
        'costo_unitario',
        'importe',
        'motivo',
        'descripcion',
        'registrada_at',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'costo_unitario' => 'decimal:4',
            'importe' => 'decimal:2',
            'registrada_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
