<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $fillable = [
        'estacion_preparacion_id',
        'nombre',
        'descripcion',
        'imagen_path',
        'orden',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function estacionPreparacion(): BelongsTo
    {
        return $this->belongsTo(EstacionPreparacion::class);
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
