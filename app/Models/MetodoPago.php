<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetodoPago extends Model
{
    protected $table = 'metodos_pago';

    protected $fillable = [
        'codigo',
        'nombre',
        'requiere_referencia',
        'orden',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'requiere_referencia' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function pagoDetalles(): HasMany
    {
        return $this->hasMany(PagoDetalle::class);
    }
}
