<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Respaldo extends Model
{
    protected $table = 'respaldos';

    protected $fillable = [
        'tipo',
        'estado',
        'ruta',
        'tamano_bytes',
        'incluye_base_datos',
        'incluye_archivos',
        'iniciado_por_id',
        'iniciado_at',
        'terminado_at',
        'mensaje_error',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'incluye_base_datos' => 'boolean',
            'incluye_archivos' => 'boolean',
            'iniciado_at' => 'datetime',
            'terminado_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function iniciadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'iniciado_por_id');
    }
}
