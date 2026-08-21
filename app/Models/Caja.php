<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Caja extends Model
{
    protected $table = 'cajas';

    protected $fillable = [
        'cajero_id',
        'dispositivo_id',
        'dispositivo_abierto_id',
        'terminal_caja_id',
        'terminal_abierta_id',
        'estado',
        'turno',
        'fondo_inicial',
        'efectivo_esperado',
        'efectivo_contado',
        'diferencia',
        'abierta_at',
        'cerrada_at',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fondo_inicial' => 'decimal:2',
            'efectivo_esperado' => 'decimal:2',
            'efectivo_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
            'abierta_at' => 'datetime',
            'cerrada_at' => 'datetime',
        ];
    }

    public function cajero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cajero_id');
    }

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class);
    }

    public function terminalCaja(): BelongsTo
    {
        return $this->belongsTo(TerminalCaja::class, 'terminal_caja_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCaja::class);
    }

    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->where('estado', 'ABIERTA');
    }
}
