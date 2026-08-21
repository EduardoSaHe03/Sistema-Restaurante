<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEstadoProducto extends Model
{
    protected $table = 'historial_estados_productos';

    public const UPDATED_AT = null;

    protected $fillable = [
        'orden_detalle_id',
        'estado_anterior',
        'estado_nuevo',
        'user_id',
        'motivo',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function ordenDetalle(): BelongsTo
    {
        return $this->belongsTo(OrdenDetalle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
