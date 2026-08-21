<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagoDetalle extends Model
{
    protected $table = 'pago_detalles';

    protected $fillable = [
        'pago_id',
        'metodo_pago_id',
        'monto',
        'recibido',
        'cambio',
        'referencia',
        'autorizacion',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'recibido' => 'decimal:2',
            'cambio' => 'decimal:2',
        ];
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class);
    }
}
