<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenDetalleModificador extends Model
{
    protected $table = 'orden_detalle_modificadores';

    protected $fillable = [
        'orden_detalle_id',
        'modificador_id',
        'modificador_opcion_id',
        'nombre_modificador',
        'nombre_opcion',
        'precio_delta',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'precio_delta' => 'decimal:2',
            'cantidad' => 'integer',
        ];
    }

    public function ordenDetalle(): BelongsTo
    {
        return $this->belongsTo(OrdenDetalle::class);
    }

    public function modificador(): BelongsTo
    {
        return $this->belongsTo(Modificador::class);
    }

    public function opcion(): BelongsTo
    {
        return $this->belongsTo(ModificadorOpcion::class, 'modificador_opcion_id');
    }
}
