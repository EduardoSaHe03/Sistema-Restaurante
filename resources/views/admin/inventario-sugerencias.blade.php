<x-layouts::app :title="'Sugerencias de compra'">
    @php
        $currentTeam = request()->route('current_team');
        $input = 'h-11 w-full rounded-xl border border-[#cfe0f4] bg-white px-3 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $label = 'text-[11px] font-black uppercase tracking-wide text-[#5e7397]';
        $panel = 'rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_18px_48px_rgba(16,38,74,0.10)]';
        $button = 'inline-flex h-11 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.20)] transition hover:-translate-y-0.5 active:scale-[0.98]';
        $secondary = 'inline-flex h-11 items-center justify-center rounded-xl border border-[#cfe0f4] bg-white px-4 text-sm font-black text-[#154a9a] transition hover:border-[#154a9a] hover:bg-[#eef5ff]';
        $porProveedor = $sugerencias->groupBy(fn ($linea) => $linea->proveedor?->nombre ?? 'Sin proveedor asignado');
    @endphp

    <style>
        @keyframes inventoryRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .inventory-card { animation: inventoryRise .28s ease both; }
        .inventory-tabs { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; }
        .inventory-tab { white-space: nowrap; border: 1px solid #cfe0f4; background: #fff; color: #154a9a; border-radius: .85rem; padding: .65rem .9rem; font-size: .78rem; font-weight: 900; transition: .18s ease; }
        .inventory-tab:hover { transform: translateY(-1px); background: #eef5ff; }
        .inventory-tab.is-active { background: #10264a; color: white; border-color: #10264a; box-shadow: 0 14px 30px rgba(16, 38, 74, .18); }
    </style>

    <div class="min-h-screen bg-[#edf4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1580px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'sugerencias'])

            <section class="{{ $panel }} inventory-card p-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="{{ $label }}">Compra sugerida</p>
                        <h1 class="text-3xl font-black">Reabasto para {{ $diasCobertura }} dias</h1>
                    </div>
                    <form method="GET" class="grid w-full gap-2 sm:w-auto sm:grid-cols-[150px_150px_150px_repeat(5,auto)]">
                        <label>
                            <span class="{{ $label }}">Analisis</span>
                            <input type="number" min="1" max="60" name="analisis" value="{{ $diasAnalisis }}" class="{{ $input }}">
                        </label>
                        <label>
                            <span class="{{ $label }}">Cobertura</span>
                            <input type="number" min="1" max="15" name="cobertura" value="{{ $diasCobertura }}" class="{{ $input }}">
                        </label>
                        <label>
                            <span class="{{ $label }}">Seguridad %</span>
                            <input type="number" min="0" max="50" step="0.01" name="seguridad" value="{{ $seguridadPorcentaje }}" class="{{ $input }}">
                        </label>
                        <button class="{{ $button }} self-end">Calcular</button>
                        <button type="button" class="{{ $secondary }} self-end" onclick="window.print()">Imprimir lista</button>
                        <a href="{{ route('admin.inventario.sugerencias.ticket', ['current_team' => $currentTeam, 'analisis' => $diasAnalisis, 'cobertura' => $diasCobertura, 'seguridad' => $seguridadPorcentaje, 'autoprint' => 1]) }}" target="_blank" class="{{ $secondary }} self-end">Ticket impresora</a>
                        <a href="{{ route('admin.inventario.sugerencias.descargar', ['current_team' => $currentTeam, 'formato' => 'ticket', 'analisis' => $diasAnalisis, 'cobertura' => $diasCobertura, 'seguridad' => $seguridadPorcentaje]) }}" class="{{ $secondary }} self-end">Descargar ticket</a>
                        <a href="{{ route('admin.inventario.sugerencias.descargar', ['current_team' => $currentTeam, 'formato' => 'csv', 'analisis' => $diasAnalisis, 'cobertura' => $diasCobertura, 'seguridad' => $seguridadPorcentaje]) }}" class="{{ $secondary }} self-end">Descargar CSV</a>
                        <a href="{{ route('admin.inventario.compras', ['current_team' => $currentTeam, 'modo' => 'manual']) }}" class="{{ $secondary }} self-end">Registrar recibido</a>
                    </form>
                </div>
            </section>

            <section class="grid gap-4 xl:grid-cols-[1fr_420px]">
                <div class="{{ $panel }} inventory-card p-4">
                    <div class="mb-4">
                        <p class="{{ $label }}">Recomendaciones</p>
                        <h2 class="text-2xl font-black">{{ $sugerencias->count() }} productos por revisar</h2>
                    </div>

                    <div class="grid gap-3 lg:grid-cols-2">
                        @forelse ($sugerencias as $linea)
                            @php
                                $tone = $linea->prioridad >= 3
                                    ? 'border-red-200 bg-red-50'
                                    : ($linea->prioridad === 2 ? 'border-amber-200 bg-amber-50' : 'border-[#d9e5f3] bg-[#fbfdff]');
                            @endphp
                            <article class="rounded-2xl border {{ $tone }} p-4">
                                <label class="mb-3 inline-flex items-center gap-2 rounded-full bg-white/80 px-3 py-2 text-xs font-black text-[#154a9a]">
                                    <input type="checkbox" checked class="rounded border-[#b8c8dc]">
                                    Comprar
                                </label>
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="text-xl font-black">{{ $linea->item->nombre }}</div>
                                        <div class="mt-1 text-xs font-bold uppercase tracking-wide text-[#6d82a5]">{{ $linea->item->categoria }} · {{ $linea->item->unidad_medida }}</div>
                                    </div>
                                    <div class="rounded-2xl bg-white px-4 py-2 text-right">
                                        <div class="{{ $label }}">Comprar</div>
                                        <div class="text-2xl font-black">{{ number_format($linea->cantidad_a_comprar_redondeada, 2) }}</div>
                                        <div class="text-[11px] font-black uppercase text-[#6d82a5]">{{ $linea->item->unidad_medida }}</div>
                                    </div>
                                </div>
                                <div class="mt-4 grid grid-cols-2 gap-2 text-sm font-bold">
                                    <div class="rounded-xl bg-white/80 p-3">
                                        <div class="{{ $label }}">Existencia</div>
                                        <div>{{ number_format((float) $linea->stock_actual, 2) }}</div>
                                    </div>
                                    <div class="rounded-xl bg-white/80 p-3">
                                        <div class="{{ $label }}">Pendiente</div>
                                        <div>{{ number_format((float) $linea->compras_pendientes, 2) }}</div>
                                    </div>
                                    <div class="rounded-xl bg-white/80 p-3">
                                        <div class="{{ $label }}">Demanda</div>
                                        <div>{{ number_format($linea->demanda_proyectada, 2) }}</div>
                                    </div>
                                    <div class="rounded-xl bg-white/80 p-3">
                                        <div class="{{ $label }}">Seguridad</div>
                                        <div>{{ number_format($linea->inventario_seguridad, 2) }}</div>
                                    </div>
                                    <div class="rounded-xl bg-white/80 p-3">
                                        <div class="{{ $label }}">Promedio diario</div>
                                        <div>{{ number_format($linea->promedio_diario, 2) }}</div>
                                    </div>
                                    <div class="rounded-xl bg-white/80 p-3">
                                        <div class="{{ $label }}">Dias disp.</div>
                                        <div>{{ $linea->dias_disponibles === null ? 'Sin venta' : number_format($linea->dias_disponibles, 1) }}</div>
                                    </div>
                                    <div class="rounded-xl bg-white/80 p-3">
                                        <div class="{{ $label }}">Tendencia</div>
                                        <div>{{ $linea->tendencia }}</div>
                                    </div>
                                    <div class="rounded-xl bg-white/80 p-3">
                                        <div class="{{ $label }}">Costo est.</div>
                                        <div>${{ number_format($linea->costo_estimado, 2) }}</div>
                                    </div>
                                </div>
                                <div class="mt-3 rounded-xl bg-white/80 p-3 text-xs font-bold text-[#52698f]">
                                    Proveedor: {{ $linea->proveedor?->nombre ?? 'Sin proveedor' }}
                                    @if ($linea->proveedor?->pivot?->tiempo_entrega_dias)
                                        · entrega {{ $linea->proveedor->pivot->tiempo_entrega_dias }} dias
                                    @endif
                                    @if ($linea->proveedor?->pivot?->unidad_compra)
                                        · {{ $linea->proveedor->pivot->unidad_compra }}
                                    @endif
                                    <div class="mt-2 text-[#10264a]">Presentacion: {{ $linea->presentacion_compra }} · paquetes: {{ number_format($linea->paquetes_a_comprar, 2) }} · sobrante: {{ number_format($linea->sobrante_estimado, 2) }}</div>
                                    @if (! ($linea->sugerencia_disponible ?? true))
                                        <div class="mt-2 rounded-lg bg-amber-50 px-3 py-2 font-black text-amber-800">
                                            Sugerencia no disponible: {{ implode(', ', $linea->sugerencia_no_disponible_motivos ?? []) }}.
                                        </div>
                                    @endif
                                    <div class="mt-2">{{ $linea->motivo }}</div>
                                </div>
                            </article>
                        @empty
                            <div class="rounded-2xl border border-dashed border-emerald-200 bg-emerald-50 p-8 text-center font-black text-emerald-700">No hay sugerencias de compra por ahora.</div>
                        @endforelse
                    </div>
                </div>

                <aside class="{{ $panel }} inventory-card p-4">
                    <p class="{{ $label }}">Agrupado por proveedor</p>
                    <h2 class="text-2xl font-black">Lista para comprar</h2>
                    <div class="mt-4 space-y-3">
                        @forelse ($porProveedor as $proveedorNombre => $lineas)
                            <section class="rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="font-black">{{ $proveedorNombre }}</div>
                                        <div class="mt-1 text-xs font-bold text-[#6d82a5]">{{ $lineas->count() }} productos</div>
                                    </div>
                                    <div class="rounded-xl bg-white px-3 py-2 text-right text-xs font-black text-[#154a9a]">
                                        ${{ number_format($lineas->sum(fn ($linea) => (float) $linea->costo_estimado), 2) }}
                                    </div>
                                </div>
                                <div class="mt-3 space-y-2">
                                    @foreach ($lineas as $linea)
                                        <div class="rounded-xl bg-white px-3 py-2 text-sm font-bold">
                                            {{ $linea->item->nombre }}: comprar {{ number_format($linea->cantidad_a_comprar_redondeada, 2) }} {{ $linea->item->unidad_medida }}
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @empty
                            <div class="rounded-2xl border border-dashed border-emerald-200 bg-emerald-50 p-5 text-center text-sm font-black text-emerald-700">Sin lista pendiente.</div>
                        @endforelse
                    </div>
                    <div class="mt-4 grid gap-2 border-b border-[#d9e5f3] pb-4">
                        <button type="button" class="{{ $button }}" onclick="window.print()">Imprimir lista</button>
                        <a href="{{ route('admin.inventario.sugerencias.ticket', ['current_team' => $currentTeam, 'analisis' => $diasAnalisis, 'cobertura' => $diasCobertura, 'seguridad' => $seguridadPorcentaje, 'autoprint' => 1]) }}" target="_blank" class="{{ $secondary }}">Ticket impresora</a>
                        <a href="{{ route('admin.inventario.compras', ['current_team' => $currentTeam, 'modo' => 'manual']) }}" class="{{ $secondary }}">Registrar como recibido</a>
                    </div>

                    <div class="mt-4">
                    <p class="{{ $label }}">Criticos</p>
                    <h2 class="text-2xl font-black">Debajo del minimo</h2>
                    <div class="mt-4 space-y-2">
                        @forelse ($stockCritico as $item)
                            <div class="rounded-2xl border border-red-100 bg-red-50 p-3">
                                <div class="flex justify-between gap-3 text-sm font-black text-red-800">
                                    <span>{{ $item->nombre }}</span>
                                    <span>{{ number_format((float) $item->stock_actual, 2) }}</span>
                                </div>
                                <div class="mt-1 text-xs font-bold text-red-700">Minimo {{ number_format((float) $item->stock_minimo, 2) }} {{ $item->unidad_medida }}</div>
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-emerald-200 bg-emerald-50 p-5 text-center text-sm font-black text-emerald-700">Sin stock critico.</div>
                        @endforelse
                    </div>
                    </div>
                </aside>
            </section>
        </main>
    </div>
</x-layouts::app>
