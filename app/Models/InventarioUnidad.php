<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventarioUnidad extends Model
{
    protected $table = 'inventario_unidades';

    protected $fillable = [
        'codigo',
        'nombre',
        'abreviatura',
        'dimension',
        'factor_base',
        'es_base',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'factor_base' => 'decimal:6',
            'es_base' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    public function itemsBase(): HasMany
    {
        return $this->hasMany(InventarioItem::class, 'unidad_base_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }
}
