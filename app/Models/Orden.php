<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Orden extends Model
{
    protected $table = 'ordenes';

    protected $fillable = [
        'folio',
        'mesa_id',
        'mesero_id',
        'cajero_id',
        'cliente_nombre',
        'cliente_telefono',
        'tipo_servicio',
        'numero_personas',
        'tiempo_actual',
        'estado',
        'subtotal',
        'impuestos',
        'descuento',
        'propina',
        'total',
        'saldo_pendiente',
        'abierta_at',
        'enviada_at',
        'cuenta_solicitada_at',
        'cuenta_bloqueada',
        'ticket_impreso_at',
        'ticket_impreso_por_id',
        'ticket_impresiones_count',
        'cuenta_reabierta_at',
        'cuenta_reabierta_por_id',
        'cuenta_reapertura_autorizada_por_id',
        'motivo_reapertura',
        'cerrada_at',
        'cancelada_at',
        'cancelada_por_id',
        'motivo_cancelacion',
        'fusionada_con_orden_id',
        'fusionada_at',
        'fusionada_por_id',
        'creado_por_id',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'impuestos' => 'decimal:2',
            'descuento' => 'decimal:2',
            'propina' => 'decimal:2',
            'total' => 'decimal:2',
            'saldo_pendiente' => 'decimal:2',
            'tiempo_actual' => 'integer',
            'abierta_at' => 'datetime',
            'enviada_at' => 'datetime',
            'cuenta_solicitada_at' => 'datetime',
            'cuenta_bloqueada' => 'boolean',
            'ticket_impreso_at' => 'datetime',
            'ticket_impresiones_count' => 'integer',
            'cuenta_reabierta_at' => 'datetime',
            'cerrada_at' => 'datetime',
            'cancelada_at' => 'datetime',
            'fusionada_at' => 'datetime',
        ];
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }

    public function mesero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mesero_id');
    }

    public function cajero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cajero_id');
    }

    public function ticketImpresoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ticket_impreso_por_id');
    }

    public function cuentaReabiertaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cuenta_reabierta_por_id');
    }

    public function cuentaReaperturaAutorizadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cuenta_reapertura_autorizada_por_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_id');
    }

    public function fusionadaCon(): BelongsTo
    {
        return $this->belongsTo(self::class, 'fusionada_con_orden_id');
    }

    public function fusionadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fusionada_por_id');
    }

    public function entrega(): HasOne
    {
        return $this->hasOne(OrdenEntrega::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(OrdenDetalle::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function historialEstados(): HasMany
    {
        return $this->hasMany(HistorialEstadoOrden::class);
    }

    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->whereNotIn('estado', ['PAGADA', 'CANCELADA']);
    }

    /**
     * Etiqueta corta para mostrar dónde se consume o entrega la orden.
     * Mantiene separados mesa, cuenta sin mesa, servicio rápido y domicilio.
     */
    public function etiquetaUbicacion(): string
    {
        if ($this->mesa) {
            return 'Mesa '.$this->mesa->numero;
        }

        return match ($this->tipo_servicio) {
            'PARA_LLEVAR' => 'Servicio rapido',
            'SERVICIO_A_DOMICILIO' => 'Pedido a domicilio',
            'RECOGER_EN_SUCURSAL' => 'Recoger en sucursal',
            'COMER_EN_RESTAURANTE' => 'Cuenta sin mesa',
            default => 'Cuenta sin mesa',
        };
    }

    /**
     * Referencia completa para auditoría, notificaciones y mensajes operativos.
     */
    public function referenciaOperacion(): string
    {
        if ($this->mesa) {
            return 'Mesa '.$this->mesa->numero;
        }

        return match ($this->tipo_servicio) {
            'PARA_LLEVAR' => 'Servicio rapido '.$this->folio,
            'SERVICIO_A_DOMICILIO' => $this->folio,
            'RECOGER_EN_SUCURSAL' => 'Recoger en sucursal '.$this->folio,
            'COMER_EN_RESTAURANTE' => 'Cuenta sin mesa '.$this->folio,
            default => $this->folio,
        };
    }

    public function detallesParaEstacion(string $codigoEstacion): HasMany
    {
        return $this->detalles()
            ->whereHas('estacionPreparacion', fn (Builder $query) => $query->where('codigo', strtoupper($codigoEstacion)));
    }
}
