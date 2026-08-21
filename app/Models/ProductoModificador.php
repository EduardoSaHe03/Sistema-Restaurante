<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoModificador extends Model
{
    protected $table = 'producto_modificadores';

    protected $fillable = [
        'producto_id',
        'modificador_id',
        'orden',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function modificador(): BelongsTo
    {
        return $this->belongsTo(Modificador::class);
    }
}
