<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrdenDetalle extends Model
{
    protected $table = 'orden_detalles';

    protected $fillable = [
        'orden_id',
        'producto_id',
        'estacion_preparacion_id',
        'cantidad',
        'precio_unitario',
        'impuesto_porcentaje',
        'descuento',
        'total',
        'estado',
        'tiempo_servicio',
        'observaciones',
        'modificadores_resumen',
        'enviado_at',
        'aceptado_at',
        'preparacion_iniciada_at',
        'listo_at',
        'recogido_at',
        'entregado_at',
        'cancelado_at',
        'inventario_descontado_at',
        'preparado_por_id',
        'recogido_por_id',
        'entregado_por_id',
        'cancelado_por_id',
        'motivo_cancelacion',
        'es_ampliacion',
        'numero_envio',
        'inventario_receta_snapshot',
        'costo_total_snapshot',
        'ganancia_snapshot',
        'margen_porcentaje_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'tiempo_servicio' => 'integer',
            'precio_unitario' => 'decimal:2',
            'impuesto_porcentaje' => 'decimal:2',
            'descuento' => 'decimal:2',
            'total' => 'decimal:2',
            'modificadores_resumen' => 'array',
            'enviado_at' => 'datetime',
            'aceptado_at' => 'datetime',
            'preparacion_iniciada_at' => 'datetime',
            'listo_at' => 'datetime',
            'recogido_at' => 'datetime',
            'entregado_at' => 'datetime',
            'cancelado_at' => 'datetime',
            'inventario_descontado_at' => 'datetime',
            'es_ampliacion' => 'boolean',
            'inventario_receta_snapshot' => 'array',
            'costo_total_snapshot' => 'decimal:4',
            'ganancia_snapshot' => 'decimal:4',
            'margen_porcentaje_snapshot' => 'decimal:2',
        ];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function estacionPreparacion(): BelongsTo
    {
        return $this->belongsTo(EstacionPreparacion::class);
    }

    public function modificadores(): HasMany
    {
        return $this->hasMany(OrdenDetalleModificador::class);
    }

    public function stationStatuses(): HasMany
    {
        return $this->hasMany(OrderItemStationStatus::class, 'order_item_id');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(InventarioReserva::class, 'orden_detalle_id');
    }

    public function historialEstados(): HasMany
    {
        return $this->hasMany(HistorialEstadoProducto::class);
    }

    public function scopePendientesParaEstacion(Builder $query, string $codigoEstacion): Builder
    {
        return $query
            ->whereIn('estado', ['ENVIADO', 'ACEPTADO', 'PREPARANDO'])
            ->whereHas('estacionPreparacion', fn (Builder $stationQuery) => $stationQuery->where('codigo', strtoupper($codigoEstacion)));
    }
}
