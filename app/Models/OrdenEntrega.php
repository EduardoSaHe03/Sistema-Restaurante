<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenEntrega extends Model
{
    protected $table = 'orden_entregas';

    protected $fillable = [
        'orden_id',
        'calle',
        'numero',
        'entre_calles',
        'referencias',
        'estado_entrega',
        'paga_con',
        'confirmada_at',
        'en_entrega_at',
        'entregada_at',
        'cancelada_at',
        'ticket_repartidor_impreso_at',
        'ticket_repartidor_impreso_por_id',
        'ticket_repartidor_impresiones_count',
    ];

    protected function casts(): array
    {
        return [
            'paga_con' => 'decimal:2',
            'confirmada_at' => 'datetime',
            'en_entrega_at' => 'datetime',
            'entregada_at' => 'datetime',
            'cancelada_at' => 'datetime',
            'ticket_repartidor_impreso_at' => 'datetime',
            'ticket_repartidor_impresiones_count' => 'integer',
        ];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }

    public function ticketRepartidorImpresoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ticket_repartidor_impreso_por_id');
    }
}
