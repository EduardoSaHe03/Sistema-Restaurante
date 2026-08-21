<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pago extends Model
{
    protected $table = 'pagos';

    protected $fillable = [
        'orden_id',
        'caja_id',
        'cajero_id',
        'folio',
        'request_uuid',
        'estado',
        'subtotal',
        'descuento',
        'propina',
        'total_pagado',
        'cambio',
        'autorizado_por_id',
        'cancelado_por_id',
        'motivo_cancelacion',
        'motivo_devolucion',
        'pagado_at',
        'cancelado_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'propina' => 'decimal:2',
            'total_pagado' => 'decimal:2',
            'cambio' => 'decimal:2',
            'pagado_at' => 'datetime',
            'cancelado_at' => 'datetime',
        ];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }

    public function cajero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cajero_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(PagoDetalle::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
