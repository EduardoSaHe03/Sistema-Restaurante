<?php

namespace App\Services;

use App\Models\Categoria;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MenuCatalogService
{
    private const CACHE_BASIC = 'restaurant.menu.ordering.basic.v1';

    private const CACHE_INVENTORY = 'restaurant.menu.ordering.inventory.v1';

    public function forOrdering(bool $includeInventory = true): Collection
    {
        $cacheKey = $includeInventory ? self::CACHE_INVENTORY : self::CACHE_BASIC;
        $seconds = max(5, (int) config('restaurant.performance.menu_cache_seconds', 45));

        return Cache::remember($cacheKey, now()->addSeconds($seconds), function () use ($includeInventory): Collection {
            return Categoria::query()
                ->where('activa', true)
                ->with(['productos' => fn ($query) => $query
                    ->disponibles()
                    ->with([
                        'estacionPreparacion',
                        'modificadores' => fn ($query) => $query
                            ->where('modificadores.activo', true)
                            ->wherePivot('activo', true)
                            ->with(['opciones' => fn ($query) => $query
                                ->where('activo', true)
                                ->when($includeInventory, fn ($optionQuery) => $optionQuery->with('inventarioItem'))
                                ->orderBy('orden')
                                ->orderBy('id')])
                            ->orderBy('producto_modificadores.orden'),
                    ])
                    ->orderBy('nombre')])
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get();
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_BASIC);
        Cache::forget(self::CACHE_INVENTORY);
    }
}
