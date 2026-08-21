<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'role_permisos')
            ->withTimestamps();
    }

    public function tienePermiso(string $codigo): bool
    {
        if (! (bool) $this->getAttribute('activo')) {
            return false;
        }

        return $this->permisos()
            ->where('codigo', strtoupper($codigo))
            ->where('activo', true)
            ->exists();
    }
}
