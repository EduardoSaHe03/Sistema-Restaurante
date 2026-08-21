<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Modificador extends Model
{
    protected $table = 'modificadores';

    protected $fillable = [
        'nombre',
        'descripcion',
        'tipo_seleccion',
        'obligatorio',
        'min_selecciones',
        'max_selecciones',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'obligatorio' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(ModificadorOpcion::class);
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'producto_modificadores')
            ->withPivot(['orden', 'activo'])
            ->withTimestamps();
    }
}
