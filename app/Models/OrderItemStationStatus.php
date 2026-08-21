<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemStationStatus extends Model
{
    protected $table = 'order_item_station_statuses';

    protected $fillable = [
        'order_item_id',
        'preparation_station_id',
        'status',
        'received_at',
        'started_at',
        'ready_at',
        'updated_by',
        'station_snapshot',
        'problem_note',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'started_at' => 'datetime',
            'ready_at' => 'datetime',
            'station_snapshot' => 'array',
        ];
    }

    public function ordenDetalle(): BelongsTo
    {
        return $this->belongsTo(OrdenDetalle::class, 'order_item_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(EstacionPreparacion::class, 'preparation_station_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
