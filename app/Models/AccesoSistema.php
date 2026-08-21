<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccesoSistema extends Model
{
    protected $table = 'accesos_sistema';

    protected $fillable = [
        'user_id',
        'intento_usuario',
        'resultado',
        'ip_address',
        'user_agent',
        'fecha_acceso',
    ];

    protected function casts(): array
    {
        return [
            'fecha_acceso' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
