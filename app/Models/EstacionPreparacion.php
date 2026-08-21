<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstacionPreparacion extends Model
{
    protected $table = 'estaciones_preparacion';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'color',
        'orden',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class);
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }

    public function productosPreparacion(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'preparation_station_product', 'preparation_station_id', 'product_id')
            ->withTimestamps();
    }

    public function getProductosPreparacionListAttribute(): string
    {
        if ($this->relationLoaded('productosPreparacion')) {
            return $this->productosPreparacion
                ->sortBy('nombre')
                ->pluck('nombre')
                ->take(18)
                ->implode(', ')
                ?: '-';
        }

        return $this->productosPreparacion()
            ->orderBy('nombre')
            ->limit(18)
            ->pluck('nombre')
            ->implode(', ')
            ?: '-';
    }

    public function ordenDetalles(): HasMany
    {
        return $this->hasMany(OrdenDetalle::class);
    }

    public function stationStatuses(): HasMany
    {
        return $this->hasMany(OrderItemStationStatus::class, 'preparation_station_id');
    }
}
