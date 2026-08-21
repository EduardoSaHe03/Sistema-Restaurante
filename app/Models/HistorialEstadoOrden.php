<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEstadoOrden extends Model
{
    protected $table = 'historial_estados_ordenes';

    public const UPDATED_AT = null;

    protected $fillable = [
        'orden_id',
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

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
