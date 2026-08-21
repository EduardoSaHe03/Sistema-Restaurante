<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $table = 'tickets';

    protected $fillable = [
        'orden_id',
        'pago_id',
        'ticket_original_id',
        'folio',
        'tipo',
        'contenido',
        'total',
        'impreso_por_id',
        'impreso_at',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'contenido' => 'array',
            'total' => 'decimal:2',
            'impreso_at' => 'datetime',
        ];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function ticketOriginal(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_original_id');
    }

    public function reimpresiones(): HasMany
    {
        return $this->hasMany(Ticket::class, 'ticket_original_id');
    }
}
