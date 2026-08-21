<x-layouts::app :title="'Inventario'">
    @php
        $currentTeam = request()->route('current_team');
        $input = 'h-11 w-full rounded-xl border border-[#cfe0f4] bg-white px-3 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $label = 'text-[11px] font-black uppercase tracking-wide text-[#5e7397]';
        $panel = 'rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_18px_48px_rgba(16,38,74,0.10)]';
        $button = 'inline-flex h-11 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.20)] transition hover:-translate-y-0.5 active:scale-[0.98]';
        $secondary = 'inline-flex h-11 items-center justify-center rounded-xl border border-[#cfe0f4] bg-white px-4 text-sm font-black text-[#154a9a] transition hover:border-[#154a9a] hover:bg-[#eef5ff]';
        $attentionCards = [
            [
                'title' => $metricas['compra_sugerida'].' productos necesitan compra',
                'copy' => $metricas['compra_sugerida'] > 0 ? 'Prepara la lista antes de que falte producto durante el servicio.' : 'No hay productos por debajo del minimo.',
                'route' => 'admin.inventario.sugerencias',
                'button' => 'Preparar compra',
                'tone' => 'border-amber-100 bg-amber-50 text-amber-800',
            ],
            [
                'title' => $metricas['caducan_pronto'].' productos caducan pronto',
                'copy' => 'Revisa lotes con fecha cercana para usar primero o registrar perdida.',
                'route' => 'admin.inventario.index',
                'button' => 'Revisar caducidades',
                'tone' => 'border-red-100 bg-red-50 text-red-800',
            ],
            [
                'title' => is_null($metricas['dias_sin_conteo']) ? 'Inventario sin conteo' : 'Ultimo conteo hace '.$metricas['dias_sin_conteo'].' dias',
                'copy' => 'Haz un conteo por zona para comparar lo registrado contra lo real.',
                'route' => 'admin.inventario.conteos',
                'button' => 'Realizar conteo',
                'tone' => 'border-sky-100 bg-sky-50 text-sky-800',
            ],
            [
                'title' => $metricas['sin_receta'].' productos sin receta',
                'copy' => 'Estos productos todavia no descuentan inventario automaticamente.',
                'route' => 'admin.inventario.recetas',
                'button' => 'Completar recetas',
                'tone' => 'border-emerald-100 bg-emerald-50 text-emerald-800',
            ],
        ];
    @endphp

    <style>
        @keyframes inventoryRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .inventory-card { animation: inventoryRise .28s ease both; }
        .inventory-tabs { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; }
        .inventory-tab { white-space: nowrap; border: 1px solid #cfe0f4; background: #fff; color: #154a9a; border-radius: .85rem; padding: .65rem .9rem; font-size: .78rem; font-weight: 900; transition: .18s ease; }
        .inventory-tab:hover { transform: translateY(-1px); background: #eef5ff; }
        .inventory-tab.is-active { background: #10264a; color: white; border-color: #10264a; box-shadow: 0 14px 30px rgba(16, 38, 74, .18); }
    </style>

    <div class="ux-operations min-h-screen bg-[#edf4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1580px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'existencias'])

            <section class="{{ $panel }} inventory-card overflow-hidden">
                <div class="grid gap-5 p-5 xl:grid-cols-[1fr_460px]">
                    <div>
                        <div class="flex flex-wrap gap-2">
                            <span class="rounded-full bg-[#eafaf7] px-3 py-1 text-xs font-black uppercase tracking-wide text-[#0f766e]">Operacion diaria</span>
                            <span class="rounded-full bg-[#fff4d7] px-3 py-1 text-xs font-black uppercase tracking-wide text-[#9a6200]">Stock registrado</span>
                        </div>
                        <h1 class="mt-4 max-w-4xl text-4xl font-black leading-tight sm:text-5xl">Que necesita atencion hoy</h1>
                        <p class="mt-3 max-w-3xl text-sm font-bold leading-6 text-[#52698f]">Compra lo que falta, revisa caducidades, cuenta lo real y completa recetas sin meterte a configuraciones tecnicas.</p>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <a href="{{ route('admin.inventario.sugerencias', ['current_team' => $currentTeam]) }}" class="{{ $button }}">Preparar lista de compra</a>
                            <a href="{{ route('admin.inventario.compras', ['current_team' => $currentTeam]) }}" class="{{ $secondary }}">Recibir compra</a>
                            <a href="{{ route('admin.inventario.ticket', ['current_team' => $currentTeam, 'autoprint' => 1]) }}" target="_blank" class="{{ $secondary }}">Imprimir inventario</a>
                        </div>
                    </div>

                    <div class="grid gap-3">
                        <div class="rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-4">
                            <div class="{{ $label }}">Valor registrado</div>
                            <div class="mt-2 text-3xl font-black">${{ number_format($metricas['valor'], 2) }}</div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                                <div class="{{ $label }} text-amber-700">Comprar hoy</div>
                                <div class="mt-2 text-3xl font-black text-amber-700">{{ number_format($metricas['bajo_stock']) }}</div>
                            </div>
                            <div class="rounded-2xl border border-red-100 bg-red-50 p-4">
                                <div class="{{ $label }} text-red-700">Perdida periodo</div>
                                <div class="mt-2 text-3xl font-black text-red-700">${{ number_format($metricas['merma_periodo'], 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($attentionCards as $card)
                    <a href="{{ route($card['route'], ['current_team' => $currentTeam]) }}" class="inventory-card rounded-2xl border p-4 transition hover:-translate-y-1 hover:shadow-[0_22px_52px_rgba(16,38,74,0.14)] {{ $card['tone'] }}">
                        <div class="text-lg font-black leading-tight">{{ $card['title'] }}</div>
                        <p class="mt-2 min-h-12 text-sm font-bold leading-5 opacity-80">{{ $card['copy'] }}</p>
                        <span class="mt-4 inline-flex rounded-xl bg-white/80 px-3 py-2 text-xs font-black">{{ $card['button'] }}</span>
                    </a>
                @endforeach
            </section>

            <section class="grid gap-4 xl:grid-cols-[1fr_420px]">
                <div class="{{ $panel }} inventory-card p-4">
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="{{ $label }}">Existencias</p>
                            <h2 class="text-2xl font-black">Stock registrado actual</h2>
                        </div>
                        <form method="GET" class="grid w-full gap-2 sm:w-auto sm:grid-cols-[220px_150px_130px_auto]">
                            <input name="q" value="{{ $busqueda }}" placeholder="Buscar insumo" class="{{ $input }}">
                            <select name="categoria" class="{{ $input }}">
                                <option value="">Todas</option>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria }}" @selected($categoriaSeleccionada === $categoria)>{{ $categoria }}</option>
                                @endforeach
                            </select>
                            <select name="estado" class="{{ $input }}">
                                <option value="">Estado</option>
                                <option value="bajo" @selected($estadoSeleccionado === 'bajo')>Comprar hoy</option>
                                <option value="activo" @selected($estadoSeleccionado === 'activo')>Activos</option>
                                <option value="inactivo" @selected($estadoSeleccionado === 'inactivo')>Inactivos</option>
                            </select>
                            <button class="{{ $button }}">Filtrar</button>
                        </form>
                    </div>

                    @if (filled($busqueda) || filled($categoriaSeleccionada) || filled($estadoSeleccionado))
                        <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl border border-[#d9e5f3] bg-[#fbfdff] px-3 py-2 text-sm">
                            <span class="font-bold text-[#52698f]">Filtros activos:</span>
                            @if (filled($busqueda)) <span class="ui-badge status-info">Busqueda: {{ $busqueda }}</span> @endif
                            @if (filled($categoriaSeleccionada)) <span class="ui-badge status-info">Categoria: {{ $categoriaSeleccionada }}</span> @endif
                            @if (filled($estadoSeleccionado)) <span class="ui-badge status-warning">Estado: {{ $estadoSeleccionado }}</span> @endif
                            <a href="{{ route('admin.inventario.index', ['current_team' => $currentTeam]) }}" class="ml-auto text-sm font-bold text-[#154a9a]">Limpiar filtros</a>
                        </div>
                    @endif

                    <div class="ui-table-wrap">
                        <table class="w-full min-w-[920px] text-left text-sm">
                            <thead class="bg-[#f3f7fc] text-xs font-black uppercase tracking-wide text-[#5e7397]">
                                <tr>
                                    <th class="px-4 py-3">Insumo</th>
                                    <th class="px-4 py-3">Disponible</th>
                                    <th class="px-4 py-3">Estado</th>
                                    <th class="px-4 py-3">Proveedor</th>
                                    <th class="px-4 py-3">Accion</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#d9e5f3] bg-white">
                                @forelse ($items as $item)
                                    @php
                                        $proveedorPreferido = $item->proveedores->firstWhere('pivot.es_preferido', true) ?? $item->proveedores->first();
                                        $objetivo = max((float) $item->stock_maximo, (float) $item->stock_minimo, 1);
                                        $porcentaje = max(0, min(100, ((float) $item->stock_disponible / $objetivo) * 100));
                                        $estadoTexto = (float) $item->stock_disponible <= 0 ? 'Agotado' : ($item->esta_bajo_stock ? 'Comprar hoy' : ($porcentaje < 45 ? 'Por terminarse' : 'Suficiente'));
                                        $estadoColor = $estadoTexto === 'Suficiente' ? 'text-emerald-700 bg-emerald-50' : ($estadoTexto === 'Por terminarse' ? 'text-amber-700 bg-amber-50' : 'text-red-700 bg-red-50');
                                    @endphp
                                    <tr class="{{ $item->esta_bajo_stock ? 'bg-amber-50/70' : '' }}">
                                        <td class="px-4 py-3 align-top">
                                            <details class="ui-disclosure">
                                                <summary class="min-w-0">
                                                    <div class="font-bold">{{ $item->nombre }}</div>
                                                    <div class="text-sm font-medium text-[#6d82a5]">{{ $item->codigo }} · {{ $item->categoria }} · {{ $item->ubicacion ?: 'Sin ubicacion' }}</div>
                                                </summary>
                                                <div class="mt-3 grid gap-2 rounded-lg border border-[#d9e5f3] bg-[#fbfdff] p-3 text-sm text-[#52698f] sm:grid-cols-2">
                                                    <div><span class="font-bold text-[#10264a]">Costo:</span> ${{ number_format((float) $item->costo_unitario, 2) }}</div>
                                                    <div><span class="font-bold text-[#10264a]">Objetivo:</span> {{ number_format($objetivo, 2) }} {{ $item->unidad_medida }}</div>
                                                    <div><span class="font-bold text-[#10264a]">Minimo:</span> {{ number_format((float) $item->stock_minimo, 2) }}</div>
                                                    <div><span class="font-bold text-[#10264a]">Ultimo movimiento:</span> {{ $item->ultima_salida_at?->format('d/m H:i') ?? $item->updated_at?->format('d/m H:i') }}</div>
                                                </div>
                                            </details>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-black {{ $item->esta_bajo_stock ? 'text-amber-700' : 'text-emerald-700' }}">{{ number_format((float) $item->stock_disponible, 2) }} {{ $item->unidad_medida }}</div>
                                            <progress
                                                max="100"
                                                value="{{ $porcentaje }}"
                                                aria-label="Nivel de inventario {{ number_format($porcentaje, 0) }}%"
                                                class="inventory-stock-progress {{ $estadoTexto === 'Suficiente' ? 'inventory-stock-progress--ok' : ($estadoTexto === 'Por terminarse' ? 'inventory-stock-progress--warning' : 'inventory-stock-progress--danger') }}"
                                            ></progress>
                                            <div class="mt-1 text-[11px] font-bold text-[#6d82a5]">Objetivo {{ number_format($objetivo, 2) }}</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="ui-badge {{ $estadoTexto === 'Suficiente' ? 'status-ok' : ($estadoTexto === 'Por terminarse' ? 'status-warning' : 'status-danger') }}">{{ $estadoTexto }}</span>
                                        </td>
                                        <td class="px-4 py-3 font-bold">{{ $proveedorPreferido?->nombre ?? 'Sin proveedor' }}</td>
                                        <td class="px-4 py-3">
                                            <a href="{{ route('admin.inventario.sugerencias', ['current_team' => $currentTeam]) }}" class="ui-btn ui-btn-secondary min-h-10 px-3 py-2 text-sm">
                                                {{ $item->esta_bajo_stock ? 'Agregar a compra' : 'Ver detalles' }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-10">
                                            <div class="ui-empty">
                                                <div>
                                                    <div class="text-lg font-bold text-[#10264a]">No hay insumos con esos filtros.</div>
                                                    <a href="{{ route('admin.inventario.index', ['current_team' => $currentTeam]) }}" class="mt-2 inline-flex text-sm font-bold text-[#154a9a]">Limpiar filtros</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $items->links() }}</div>
                </div>

                <aside class="space-y-4">
                    <section class="{{ $panel }} inventory-card p-4">
                        <p class="{{ $label }}">Alertas</p>
                        <h2 class="text-2xl font-black">Comprar hoy y caducidad</h2>
                        <div class="mt-4 space-y-2">
                            @forelse ($stockCritico as $item)
                                <div class="rounded-xl border border-amber-100 bg-amber-50 p-3">
                                    <div class="flex justify-between gap-3 text-sm font-black text-amber-800">
                                        <span>{{ $item->nombre }}</span>
                                        <span>{{ number_format((float) $item->stock_actual, 2) }}</span>
                                    </div>
                                    <div class="mt-1 text-xs font-bold text-amber-700">Alerta desde {{ number_format((float) $item->stock_minimo, 2) }} {{ $item->unidad_medida }}</div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50 p-4 text-center text-sm font-black text-emerald-700">Sin insumos bajo minimo.</div>
                            @endforelse
                        </div>

                        <div class="mt-4 space-y-2">
                            @forelse ($caducidadesProximas as $detalle)
                                <div class="rounded-xl border border-red-100 bg-red-50 p-3">
                                    <div class="flex justify-between gap-3 text-sm font-black text-red-800">
                                        <span>{{ $detalle->item?->nombre }}</span>
                                        <span>{{ $detalle->fecha_caducidad?->format('d/m/Y') }}</span>
                                    </div>
                                    <div class="mt-1 text-xs font-bold text-red-700">{{ $detalle->compra?->proveedor?->nombre ?? 'Sin proveedor' }}</div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-[#cfe0f4] p-4 text-center text-sm font-bold text-[#52698f]">Sin caducidades proximas.</div>
                            @endforelse
                        </div>
                    </section>

                    <section class="{{ $panel }} inventory-card p-4">
                        <p class="{{ $label }}">Historial</p>
                        <h2 class="text-2xl font-black">Movimientos recientes</h2>
                        <div class="mt-4 max-h-[430px] space-y-2 overflow-y-auto pr-1">
                            @forelse ($ultimosMovimientos as $movimiento)
                                <div class="rounded-xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                    <div class="flex justify-between gap-3 text-sm font-black">
                                        <span>{{ $movimiento->item?->nombre }}</span>
                                        <span class="{{ (float) $movimiento->cantidad < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format((float) $movimiento->cantidad, 2) }}</span>
                                    </div>
                                    <div class="mt-1 text-xs font-bold text-[#52698f]">{{ $movimiento->tipo }} · {{ $movimiento->movido_at?->format('d/m H:i') }}</div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-dashed border-[#cfe0f4] p-4 text-center text-sm font-bold text-[#52698f]">Sin movimientos todavia.</div>
                            @endforelse
                        </div>
                    </section>
                </aside>
            </section>
        </main>
    </div>
</x-layouts::app>
