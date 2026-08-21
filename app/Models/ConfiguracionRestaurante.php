<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionRestaurante extends Model
{
    protected $table = 'configuracion_restaurante';

    protected $fillable = [
        'nombre',
        'logo_path',
        'direccion',
        'telefono',
        'datos_fiscales',
        'moneda',
        'porcentaje_impuesto',
        'propina_sugerida',
        'folio_ticket_siguiente',
        'minutos_alerta_orden',
        'bloquear_stock_negativo',
        'configuracion_impresoras',
        'horarios',
    ];

    protected function casts(): array
    {
        return [
            'datos_fiscales' => 'array',
            'porcentaje_impuesto' => 'decimal:2',
            'propina_sugerida' => 'decimal:2',
            'bloquear_stock_negativo' => 'boolean',
            'configuracion_impresoras' => 'array',
            'horarios' => 'array',
        ];
    }
}
