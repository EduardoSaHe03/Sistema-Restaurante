<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = [
        'categoria_id',
        'estacion_preparacion_id',
        'inventario_item_id',
        'cantidad_inventario',
        'codigo_interno',
        'nombre',
        'descripcion',
        'precio',
        'costo_aproximado',
        'costo_receta_actual',
        'ganancia_bruta_actual',
        'margen_porcentaje_actual',
        'porcentaje_costo_actual',
        'costeado_at',
        'impuesto_porcentaje',
        'tiempo_preparacion_minutos',
        'receta',
        'imagen_path',
        'disponible',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'costo_aproximado' => 'decimal:2',
            'costo_receta_actual' => 'decimal:4',
            'ganancia_bruta_actual' => 'decimal:4',
            'margen_porcentaje_actual' => 'decimal:2',
            'porcentaje_costo_actual' => 'decimal:2',
            'costeado_at' => 'datetime',
            'cantidad_inventario' => 'decimal:2',
            'impuesto_porcentaje' => 'decimal:2',
            'disponible' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Producto $producto): void {
            if (! $producto->estacion_preparacion_id) {
                $producto->estacion_preparacion_id = EstacionPreparacion::query()->firstOrCreate(
                    ['codigo' => 'ESTACION_1'],
                    [
                        'nombre' => 'Estacion 1',
                        'descripcion' => 'Estacion principal y controladora',
                        'orden' => 1,
                        'activa' => true,
                    ],
                )->id;
            }

            if (! $producto->categoria_id) {
                $producto->categoria_id = Categoria::query()->firstOrCreate(
                    ['nombre' => 'General'],
                    [
                        'estacion_preparacion_id' => $producto->estacion_preparacion_id,
                        'descripcion' => 'Categoria general',
                        'orden' => 999,
                        'activa' => true,
                    ],
                )->id;
            }
        });

        static::saved(function (Producto $producto): void {
            if (! Schema::hasTable('preparation_station_product') || ! Schema::hasTable('estaciones_preparacion')) {
                return;
            }

            $categoria = $producto->categoria()->value('nombre');
            $categoriaNormalizada = Str::lower(Str::ascii(trim((string) $categoria)));

            if (! in_array($categoriaNormalizada, ['burritos', 'fajitas'], true)) {
                return;
            }

            $stationTwo = EstacionPreparacion::query()->firstOrCreate(
                ['codigo' => 'ESTACION_2'],
                [
                    'nombre' => 'Estacion 2',
                    'descripcion' => 'Estacion secundaria de consulta',
                    'color' => '#154a9a',
                    'orden' => 2,
                    'activa' => true,
                ],
            );

            if ((int) $producto->estacion_preparacion_id !== (int) $stationTwo->id) {
                $producto->newQuery()->whereKey($producto->id)->update([
                    'estacion_preparacion_id' => $stationTwo->id,
                ]);
            }

            $producto->preparationStations()->sync([$stationTwo->id]);
        });
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function estacionPreparacion(): BelongsTo
    {
        return $this->belongsTo(EstacionPreparacion::class);
    }

    public function preparationStations(): BelongsToMany
    {
        return $this->belongsToMany(EstacionPreparacion::class, 'preparation_station_product', 'product_id', 'preparation_station_id')
            ->withTimestamps();
    }

    public function inventarioItem(): BelongsTo
    {
        return $this->belongsTo(InventarioItem::class, 'inventario_item_id');
    }

    public function recetas(): HasMany
    {
        return $this->hasMany(ProductoReceta::class);
    }

    public function costosHistorial(): HasMany
    {
        return $this->hasMany(ProductoCostoHistorial::class, 'producto_id');
    }

    public function modificadores(): BelongsToMany
    {
        return $this->belongsToMany(Modificador::class, 'producto_modificadores')
            ->withPivot(['orden', 'activo'])
            ->withTimestamps();
    }

    public function ordenDetalles(): HasMany
    {
        return $this->hasMany(OrdenDetalle::class);
    }

    public function getPreparationStationsListAttribute(): string
    {
        if ($this->relationLoaded('preparationStations') && $this->preparationStations->isNotEmpty()) {
            return $this->preparationStations->pluck('nombre')->implode(', ');
        }

        return $this->estacionPreparacion?->nombre ?? '-';
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('activo', true)->where('disponible', true);
    }
}
