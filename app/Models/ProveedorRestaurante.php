<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProveedorRestaurante extends Model
{
    protected $table = 'proveedores_restaurante';

    protected $fillable = [
        'nombre',
        'categoria',
        'contacto',
        'telefono',
        'correo',
        'direccion',
        'notas',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function inventarioItems(): BelongsToMany
    {
        return $this->belongsToMany(InventarioItem::class, 'inventario_item_proveedor', 'proveedor_restaurante_id', 'inventario_item_id')
            ->withPivot(['precio_unitario', 'unidad_compra', 'cantidad_presentacion', 'unidad_presentacion', 'tiempo_entrega_dias', 'es_preferido', 'activo', 'notas'])
            ->withTimestamps();
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
