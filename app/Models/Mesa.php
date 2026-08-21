<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mesa extends Model
{
    protected $table = 'mesas';

    protected $fillable = [
        'area_id',
        'numero',
        'nombre',
        'capacidad',
        'estado',
        'mesero_id',
        'abierta_at',
        'ubicacion',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'abierta_at' => 'datetime',
            'ubicacion' => 'array',
            'activa' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function mesero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mesero_id');
    }

    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class);
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('estado', 'DISPONIBLE')->where('activa', true);
    }
}
