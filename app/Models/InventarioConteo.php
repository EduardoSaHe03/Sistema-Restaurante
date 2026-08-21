<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventarioConteo extends Model
{
    protected $table = 'inventario_conteos';

    protected $fillable = [
        'team_id',
        'user_id',
        'folio',
        'request_uuid',
        'tipo',
        'protegido',
        'estado',
        'contado_at',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'contado_at' => 'datetime',
            'protegido' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(InventarioConteoDetalle::class, 'inventario_conteo_id');
    }
}
