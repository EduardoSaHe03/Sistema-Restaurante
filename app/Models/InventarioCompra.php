<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventarioCompra extends Model
{
    protected $table = 'inventario_compras';

    protected $fillable = [
        'proveedor_restaurante_id',
        'inventario_ubicacion_id',
        'team_id',
        'user_id',
        'folio',
        'request_uuid',
        'factura',
        'forma_pago',
        'estado',
        'subtotal',
        'impuestos',
        'descuentos',
        'total',
        'comprado_at',
        'recibido_at',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'impuestos' => 'decimal:2',
            'descuentos' => 'decimal:2',
            'total' => 'decimal:2',
            'comprado_at' => 'date',
            'recibido_at' => 'datetime',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(ProveedorRestaurante::class, 'proveedor_restaurante_id');
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(InventarioUbicacion::class, 'inventario_ubicacion_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(InventarioCompraDetalle::class, 'inventario_compra_id');
    }
}
