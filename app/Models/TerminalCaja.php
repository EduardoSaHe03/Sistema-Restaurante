<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TerminalCaja extends Model
{
    protected $table = 'terminales_caja';

    protected $fillable = [
        'team_id',
        'codigo',
        'nombre',
        'activa',
        'caja_abierta_id',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function cajaAbierta(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_abierta_id');
    }

    public function cajas(): HasMany
    {
        return $this->hasMany(Caja::class, 'terminal_caja_id');
    }
}
