<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventarioDocumento extends Model
{
    protected $table = 'inventario_documentos';

    protected $fillable = [
        'user_id',
        'proveedor_restaurante_id',
        'inventario_ubicacion_id',
        'tipo',
        'estado',
        'nombre_original',
        'ruta_archivo',
        'mime_type',
        'tamano',
        'hash_archivo',
        'texto_detectado',
        'metadata',
        'confirmado_at',
    ];

    protected function casts(): array
    {
        return [
            'tamano' => 'integer',
            'metadata' => 'array',
            'confirmado_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(ProveedorRestaurante::class, 'proveedor_restaurante_id');
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(InventarioUbicacion::class, 'inventario_ubicacion_id');
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(InventarioDocumentoLinea::class, 'inventario_documento_id');
    }
}
