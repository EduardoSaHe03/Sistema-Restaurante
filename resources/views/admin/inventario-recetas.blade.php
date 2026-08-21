<x-layouts::app :title="'Recetas'">
    @php
        $currentTeam = request()->route('current_team');
        $input = 'h-11 w-full rounded-xl border border-[#cfe0f4] bg-white px-3 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $textarea = 'w-full resize-none rounded-xl border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-bold leading-5 text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $label = 'text-[11px] font-black uppercase tracking-wide text-[#5e7397]';
        $panel = 'rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_18px_48px_rgba(16,38,74,0.10)]';
        $button = 'inline-flex h-11 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.20)] transition hover:-translate-y-0.5 active:scale-[0.98]';
        $secondary = 'inline-flex h-10 items-center justify-center rounded-xl border border-[#cfe0f4] bg-white px-3 text-xs font-black text-[#154a9a] transition hover:border-[#154a9a] hover:bg-[#eef5ff]';
    @endphp

    <style>
        @keyframes inventoryRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .inventory-card { animation: inventoryRise .28s ease both; }
        .inventory-tabs { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; }
        .inventory-tab { white-space: nowrap; border: 1px solid #cfe0f4; background: #fff; color: #154a9a; border-radius: .85rem; padding: .65rem .9rem; font-size: .78rem; font-weight: 900; transition: .18s ease; }
        .inventory-tab:hover { transform: translateY(-1px); background: #eef5ff; }
        .inventory-tab.is-active { background: #10264a; color: white; border-color: #10264a; box-shadow: 0 14px 30px rgba(16, 38, 74, .18); }
        details.inventory-detail > summary { cursor: pointer; list-style: none; }
        details.inventory-detail > summary::-webkit-details-marker { display: none; }
        .recipe-table-scroll { overflow-x: auto; scrollbar-color: #10264a #e5edf7; scrollbar-width: thin; }
        .recipe-table-scroll::-webkit-scrollbar { height: 8px; }
        .recipe-table-scroll::-webkit-scrollbar-thumb { background: #10264a; border-radius: 999px; }
        .recipe-table-scroll::-webkit-scrollbar-track { background: #e5edf7; border-radius: 999px; }
    </style>

    <div class="min-h-screen overflow-x-hidden bg-[#edf4fb] px-3 py-4 text-[#10264a] lg:px-4">
        <main class="mx-auto max-w-[1420px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'recetas'])

            <section class="{{ $panel }} inventory-card p-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="{{ $label }}">Costeo y descuento automatico</p>
                        <h1 class="text-3xl font-black">Recetas del menu</h1>
                    </div>
                    <form method="GET" class="grid w-full gap-2 md:w-auto md:grid-cols-[260px_160px_auto]">
                        <input name="q" value="{{ $busqueda }}" placeholder="Buscar platillo o bebida" class="{{ $input }}">
                        <select name="estado" class="{{ $input }}">
                            <option value="">Todos</option>
                            <option value="con_receta" @selected($estadoSeleccionado === 'con_receta')>Con receta</option>
                            <option value="sin_receta" @selected($estadoSeleccionado === 'sin_receta')>Sin receta</option>
                            <option value="activo" @selected($estadoSeleccionado === 'activo')>Activos</option>
                            <option value="inactivo" @selected($estadoSeleccionado === 'inactivo')>Inactivos</option>
                        </select>
                        <button class="{{ $button }}">Filtrar</button>
                    </form>
                </div>
            </section>

            <section class="space-y-4">
                @forelse ($productos as $producto)
                    @php
                        $recetas = $producto->recetas->values();
                        $rows = max(4, $recetas->count() + 1);
                        $costoCalculado = $producto->recetas
                            ->where('activo', true)
                            ->sum(fn ($receta) => (float) ($receta->costo_total_snapshot ?? 0));
                        $costoReceta = (float) ($producto->costo_receta_actual ?? $costoCalculado);
                        $venta = (float) $producto->precio;
                        $margen = (float) ($producto->ganancia_bruta_actual ?? ($venta - $costoReceta));
                        $margenPorcentaje = $venta > 0 ? (float) ($producto->margen_porcentaje_actual ?? (($margen / $venta) * 100)) : 0;
                        $porcentajeCosto = $venta > 0 ? (float) ($producto->porcentaje_costo_actual ?? (($costoReceta / $venta) * 100)) : 0;
                        $semaforo = $margenPorcentaje >= 60
                            ? 'bg-emerald-50 text-emerald-700'
                            : ($margenPorcentaje >= 35 ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700');
                        $recipeStatus = $recipeStatuses->get($producto->id, ['status' => 'SIN_RECETA', 'reasons' => []]);
                        $estadoReceta = match ($recipeStatus['status']) {
                            'RECETA_VALIDA' => 'Inventario: Configurado',
                            'CONSUMO_SIMPLE_CONFIGURADO' => 'Inventario: Configurado directo',
                            'RECETA_INCOMPLETA' => 'Inventario: Receta incompleta',
                            default => 'Inventario: Sin receta',
                        };
                        $estadoTone = in_array($recipeStatus['status'], ['RECETA_VALIDA', 'CONSUMO_SIMPLE_CONFIGURADO'], true)
                            ? 'bg-emerald-50 text-emerald-700'
                            : 'bg-amber-50 text-amber-700';
                    @endphp

                    <article class="{{ $panel }} inventory-card overflow-hidden">
                        <div class="grid min-w-0 gap-3 p-3 2xl:grid-cols-[240px_minmax(0,1fr)]">
                            <aside class="min-w-0 rounded-2xl bg-[#fbfdff] p-3">
                                @if ($producto->imagen_path)
                                    <img src="{{ asset($producto->imagen_path) }}" alt="{{ $producto->nombre }}" class="h-28 w-full rounded-xl object-cover">
                                @else
                                    <div class="grid h-28 place-items-center rounded-xl bg-[#eef5ff] text-sm font-black text-[#154a9a]">Sin imagen</div>
                                @endif
                                <h2 class="mt-3 break-words text-xl font-black leading-tight">{{ $producto->nombre }}</h2>
                                <div class="mt-3 rounded-full px-3 py-2 text-center text-xs font-black {{ $estadoTone }}">{{ $estadoReceta }}</div>
                                @if (! empty($recipeStatus['reasons']))
                                    <div class="mt-2 rounded-xl bg-amber-50 px-3 py-2 text-xs font-black leading-5 text-amber-800">
                                        {{ implode(' ', array_slice($recipeStatus['reasons'], 0, 2)) }}
                                    </div>
                                @endif
                                <div class="mt-1 text-xs font-bold uppercase tracking-wide text-[#6d82a5]">{{ $producto->categoria?->nombre ?? 'Sin categoria' }} · {{ $producto->estacionPreparacion?->nombre ?? 'Sin estacion' }}</div>
                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    <div class="min-w-0 rounded-xl bg-white p-2.5">
                                        <div class="{{ $label }}">Venta</div>
                                        <div class="break-words text-lg font-black">${{ number_format($venta, 2) }}</div>
                                    </div>
                                    <div class="min-w-0 rounded-xl bg-white p-2.5">
                                        <div class="{{ $label }}">Costo</div>
                                        <div class="break-words text-lg font-black">${{ number_format($costoReceta, 2) }}</div>
                                    </div>
                                </div>
                                <div class="mt-2 rounded-xl {{ $semaforo }} p-2.5">
                                    <div class="{{ $label }}">Margen real</div>
                                    <div class="break-words text-lg font-black">${{ number_format($margen, 2) }}</div>
                                    <div class="mt-1 text-xs font-black">{{ number_format($margenPorcentaje, 2) }}% margen · {{ number_format($porcentajeCosto, 2) }}% costo</div>
                                </div>
                                @if ($producto->costeado_at)
                                    <div class="mt-2 rounded-xl bg-white p-3 text-xs font-black text-[#6d82a5]">
                                        Costeado {{ $producto->costeado_at->format('d/m/Y H:i') }}
                                    </div>
                                @else
                                    <div class="mt-2 rounded-xl bg-amber-50 p-3 text-xs font-black text-amber-700">
                                        Pendiente de costeo. Guarda la receta para congelar costos.
                                    </div>
                                @endif
                            </aside>

                            <div class="min-w-0 space-y-3">
                                <details class="inventory-detail rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                    <summary class="flex items-center justify-between gap-3">
                                        <div>
                                            <p class="{{ $label }}">Paso 1</p>
                                            <div class="text-sm font-black">Producto vendido directamente</div>
                                            <div class="text-xs font-bold text-[#6d82a5]">Para bebidas o productos que se venden tal como se compran.</div>
                                        </div>
                                        <span class="rounded-full bg-white px-3 py-1 text-xs font-black text-[#154a9a]">Abrir</span>
                                    </summary>
                                    <form method="POST" action="{{ route('admin.inventario.productos.vincular', ['current_team' => $currentTeam, 'producto' => $producto]) }}" class="mt-3">
                                    @csrf
                                    <div class="grid gap-2 md:grid-cols-[1fr_140px]">
                                        <select name="inventario_item_id" class="{{ $input }}">
                                            <option value="">No es producto directo</option>
                                            @foreach ($itemsCatalogo as $item)
                                                <option value="{{ $item->id }}" @selected($producto->inventario_item_id === $item->id)>{{ $item->nombre }} ({{ $item->unidad_medida }})</option>
                                            @endforeach
                                        </select>
                                        <input type="number" step="0.0001" min="0" name="cantidad_inventario" value="{{ (float) $producto->cantidad_inventario }}" class="{{ $input }}" placeholder="Cantidad">
                                    </div>
                                    <div class="mt-3 flex justify-end">
                                        <button class="{{ $secondary }}">Guardar producto directo</button>
                                    </div>
                                    </form>
                                </details>

                                <details class="inventory-detail rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                    <summary class="flex items-center justify-between gap-3">
                                        <div>
                                            <p class="{{ $label }}">Paso 2</p>
                                            <div class="text-lg font-black">Producto preparado</div>
                                            <div class="text-xs font-bold text-[#6d82a5]">Ingredientes que se descontaran al vender.</div>
                                        </div>
                                        <span class="rounded-full bg-white px-3 py-1 text-xs font-black text-[#154a9a]">Editar</span>
                                    </summary>

                                    <form method="POST" action="{{ route('admin.inventario.productos.receta', ['current_team' => $currentTeam, 'producto' => $producto]) }}" class="mt-3 space-y-2">
                                        @csrf
                                        <div class="recipe-table-scroll rounded-2xl border border-[#d9e5f3]">
                                            <table class="w-full min-w-[860px] text-left text-sm">
                                                <thead class="bg-[#f3f7fc] text-xs font-black uppercase tracking-wide text-[#5e7397]">
                                                    <tr>
                                                        <th class="px-3 py-2">Ingrediente</th>
                                                        <th class="px-3 py-2">Cantidad</th>
                                                        <th class="px-3 py-2">Unidad</th>
                                                        <th class="px-3 py-2">Merma %</th>
                                                        <th class="px-3 py-2">Bruta</th>
                                                        <th class="px-3 py-2">Costo</th>
                                                        <th class="px-3 py-2">Nota</th>
                                                        <th class="px-3 py-2">Activo</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-[#d9e5f3] bg-white">
                                                    @for ($i = 0; $i < $rows; $i++)
                                                        @php $receta = $recetas->get($i); @endphp
                                                        <tr>
                                                            <td class="px-3 py-2">
                                                                <select name="recetas[{{ $i }}][inventario_item_id]" class="{{ $input }}">
                                                                    <option value="">Ingrediente</option>
                                                                    @foreach ($itemsCatalogo as $item)
                                                                        <option value="{{ $item->id }}" @selected((int) ($receta?->inventario_item_id ?? 0) === $item->id)>{{ $item->nombre }} ({{ $item->unidad_medida }})</option>
                                                                    @endforeach
                                                                </select>
                                                            </td>
                                                            <td class="px-3 py-2"><input type="number" step="0.0001" min="0" name="recetas[{{ $i }}][cantidad]" value="{{ $receta ? (float) $receta->cantidad : '' }}" class="{{ $input }}"></td>
                                                            <td class="px-3 py-2">
                                                                <select name="recetas[{{ $i }}][unidad_medida]" class="{{ $input }}">
                                                                    <option value="">Unidad insumo</option>
                                                                    @foreach ($unidades as $codigo => $nombre)
                                                                        <option value="{{ $codigo }}" @selected($receta?->unidad_medida === $codigo)>{{ $nombre }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </td>
                                                            <td class="px-3 py-2"><input type="number" step="0.01" min="0" max="100" name="recetas[{{ $i }}][merma_porcentaje]" value="{{ $receta ? (float) $receta->merma_porcentaje : 0 }}" class="{{ $input }}"></td>
                                                            <td class="px-3 py-2">
                                                                <div class="rounded-xl bg-[#eef5ff] px-3 py-2 text-sm font-black text-[#154a9a]">
                                                                    {{ $receta?->cantidad_bruta ? number_format((float) $receta->cantidad_bruta, 4) : '-' }}
                                                                </div>
                                                            </td>
                                                            <td class="px-3 py-2">
                                                                <div class="rounded-xl bg-[#f7fbff] px-3 py-2 text-sm font-black text-[#10264a]">
                                                                    ${{ number_format((float) ($receta?->costo_total_snapshot ?? 0), 2) }}
                                                                </div>
                                                            </td>
                                                            <td class="px-3 py-2"><input name="recetas[{{ $i }}][notas]" value="{{ $receta?->notas }}" placeholder="Preparacion, corte, marca" class="{{ $input }}"></td>
                                                            <td class="px-3 py-2">
                                                                <input type="hidden" name="recetas[{{ $i }}][activo]" value="0">
                                                                <label class="inline-flex h-10 items-center gap-2 rounded-xl bg-[#fbfdff] px-3 text-xs font-black text-[#52698f]">
                                                                    <input type="checkbox" name="recetas[{{ $i }}][activo]" value="1" @checked($receta?->activo ?? true) class="rounded border-[#b8c8dc]">
                                                                    Si
                                                                </label>
                                                            </td>
                                                        </tr>
                                                    @endfor
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="rounded-xl border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-bold leading-5 text-[#10264a]">
                                            La receta se congela al agregar el producto y se descuenta automaticamente cuando cocina o barra lo marca como listo.
                                        </div>
                                        <div class="flex justify-end pb-1">
                                            <button class="{{ $button }}">Guardar receta</button>
                                        </div>
                                    </form>
                                </details>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="{{ $panel }} p-8 text-center font-black text-[#6d82a5]">No hay productos del menu con esos filtros.</div>
                @endforelse

                {{ $productos->links() }}
            </section>
        </main>
    </div>
</x-layouts::app>
