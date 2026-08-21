<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoCostoHistorial extends Model
{
    protected $table = 'producto_costo_historial';

    protected $fillable = [
        'producto_id',
        'user_id',
        'precio_venta',
        'costo_total',
        'ganancia_bruta',
        'margen_porcentaje',
        'porcentaje_costo',
        'detalle_calculo',
        'motivo',
        'calculado_at',
    ];

    protected function casts(): array
    {
        return [
            'precio_venta' => 'decimal:4',
            'costo_total' => 'decimal:4',
            'ganancia_bruta' => 'decimal:4',
            'margen_porcentaje' => 'decimal:2',
            'porcentaje_costo' => 'decimal:2',
            'detalle_calculo' => 'array',
            'calculado_at' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
