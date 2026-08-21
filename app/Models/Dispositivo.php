<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispositivo extends Model
{
    protected $table = 'dispositivos';

    protected $fillable = [
        'codigo',
        'nombre',
        'tipo',
        'ip_address',
        'user_agent',
        'ultimo_ping_at',
        'estado',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'ultimo_ping_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function cajas(): HasMany
    {
        return $this->hasMany(Caja::class);
    }
}
