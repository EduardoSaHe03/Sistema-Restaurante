<x-layouts::app :title="'Productos e insumos'">
    @php
        $currentTeam = request()->route('current_team');
        $input = 'h-11 w-full rounded-xl border border-[#cfe0f4] bg-white px-3 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $textarea = 'w-full rounded-xl border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $label = 'text-[11px] font-black uppercase tracking-wide text-[#5e7397]';
        $panel = 'rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_18px_48px_rgba(16,38,74,0.10)]';
        $button = 'inline-flex h-11 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.20)] transition hover:-translate-y-0.5 active:scale-[0.98]';
        $secondary = 'inline-flex h-10 items-center justify-center rounded-xl border border-[#cfe0f4] bg-white px-3 text-xs font-black text-[#154a9a] transition hover:border-[#154a9a] hover:bg-[#eef5ff]';
    @endphp

    <style>
        @keyframes inventoryRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .inventory-card { animation: inventoryRise .28s ease both; }
        details.inventory-detail > summary { cursor: pointer; list-style: none; }
        details.inventory-detail > summary::-webkit-details-marker { display: none; }
    </style>

    <div class="min-h-screen bg-[#edf4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1580px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'insumos'])

            <section class="{{ $panel }} inventory-card p-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="{{ $label }}">Configuracion de inventario</p>
                        <h1 class="text-3xl font-black">Productos e insumos</h1>
                        <p class="mt-1 text-sm font-bold text-[#52698f]">La lista muestra solo lo necesario. Proveedores, alias y datos avanzados viven dentro de Ver.</p>
                    </div>
                    <form method="GET" class="grid w-full gap-2 xl:w-auto xl:grid-cols-[240px_150px_140px_auto]">
                        <input name="q" value="{{ $busqueda }}" placeholder="Buscar insumo" class="{{ $input }}">
                        <select name="categoria" class="{{ $input }}">
                            <option value="">Categorias</option>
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
            </section>

            <section class="grid gap-4 xl:grid-cols-[420px_1fr]">
                <aside class="{{ $panel }} inventory-card p-5">
                    <p class="{{ $label }}">Nuevo insumo</p>
                    <h2 class="text-2xl font-black">Registrar rapido</h2>
                    <form method="POST" action="{{ route('admin.inventario.items.store', ['current_team' => $currentTeam]) }}" class="mt-4 grid gap-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="grid gap-1">
                                <span class="{{ $label }}">Codigo</span>
                                <input name="codigo" required placeholder="COCA600" class="{{ $input }}">
                            </label>
                            <label class="grid gap-1">
                                <span class="{{ $label }}">Nombre</span>
                                <input name="nombre" required placeholder="Coca-Cola 600 ml" class="{{ $input }}">
                            </label>
                        </div>
                        <label class="grid gap-1">
                            <span class="{{ $label }}">Categoria</span>
                            <select name="inventario_categoria_id" required class="{{ $input }}">
                                <option value="">Selecciona categoria</option>
                                @foreach ($categoriasInventario as $categoria)
                                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="grid gap-1">
                                <span class="{{ $label }}">Como se controla</span>
                                <select name="unidad_base_id" required class="{{ $input }}">
                                    <option value="">Piezas, kilos o litros</option>
                                    @foreach ($unidadesInventario as $unidad)
                                        <option value="{{ $unidad->id }}">{{ $unidad->nombre }} ({{ $unidad->abreviatura }})</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="grid gap-1">
                                <span class="{{ $label }}">Ubicacion</span>
                                <select name="inventario_ubicacion_id" class="{{ $input }}">
                                    <option value="">Sin ubicacion</option>
                                    @foreach ($ubicacionesInventario as $ubicacion)
                                        <option value="{{ $ubicacion->id }}">{{ $ubicacion->nombre }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="grid gap-1">
                                <span class="{{ $label }}">Cuanto hay</span>
                                <input type="number" step="0.0001" min="0" name="stock_actual" required placeholder="Existencia inicial" class="{{ $input }}">
                            </label>
                            <label class="grid gap-1">
                                <span class="{{ $label }}">Avisar cuando quede</span>
                                <input type="number" step="0.0001" min="0" name="stock_minimo" required placeholder="Stock minimo" class="{{ $input }}">
                            </label>
                        </div>

                        <details class="inventory-detail rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                            <summary class="flex items-center justify-between gap-3 text-sm font-black text-[#154a9a]">
                                Opciones avanzadas
                                <span class="rounded-full bg-white px-3 py-1 text-xs">Abrir</span>
                            </summary>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <select name="unidad_compra_preferida_id" class="{{ $input }}">
                                    <option value="">Como lo compras</option>
                                    @foreach ($unidadesInventario as $unidad)
                                        <option value="{{ $unidad->id }}">{{ $unidad->nombre }} ({{ $unidad->abreviatura }})</option>
                                    @endforeach
                                </select>
                                <input type="number" step="0.0001" min="0" name="stock_maximo" placeholder="Cantidad objetivo" class="{{ $input }}">
                                <input type="number" step="0.0001" min="0" name="costo_unitario" placeholder="Costo por unidad" class="{{ $input }}">
                                <input type="number" step="0.01" min="0" max="100" name="merma_normal_porcentaje" placeholder="Perdida normal %" class="{{ $input }}">
                                <input type="number" min="0" name="dias_caducidad" placeholder="Dias de caducidad" class="{{ $input }}">
                            </div>
                            <div class="mt-3 grid gap-2">
                                <label class="inline-flex h-11 items-center gap-2 rounded-xl bg-white px-3 text-sm font-black text-[#52698f]">
                                    <input type="checkbox" name="permite_fraccion" value="1" checked class="rounded border-[#b8c8dc]">
                                    Permite fracciones
                                </label>
                                <label class="inline-flex h-11 items-center gap-2 rounded-xl bg-white px-3 text-sm font-black text-[#52698f]">
                                    <input type="checkbox" name="activo" value="1" checked class="rounded border-[#b8c8dc]">
                                    Activo
                                </label>
                            </div>
                        </details>

                        <button class="{{ $button }}">Guardar insumo</button>
                    </form>
                </aside>

                <section class="space-y-3">
                    @forelse ($items as $item)
                        @php
                            $objetivo = max((float) $item->stock_maximo, (float) $item->stock_minimo, 1);
                            $porcentaje = max(0, min(100, ((float) $item->stock_disponible / $objetivo) * 100));
                            $estadoTexto = (float) $item->stock_disponible <= 0 ? 'Agotado' : ($item->esta_bajo_stock ? 'Comprar hoy' : ($porcentaje < 45 ? 'Por terminarse' : 'Suficiente'));
                            $estadoColor = $estadoTexto === 'Suficiente' ? 'bg-emerald-50 text-emerald-700' : ($estadoTexto === 'Por terminarse' ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700');
                        @endphp
                        <article class="{{ $panel }} inventory-card overflow-hidden">
                            <div class="grid gap-3 p-4 lg:grid-cols-[minmax(0,1fr)_220px_170px] lg:items-center">
                                <div class="min-w-0">
                                    <div class="break-words text-xl font-black">{{ $item->nombre }}</div>
                                    <div class="mt-1 text-xs font-bold text-[#6d82a5]">
                                        {{ $item->ubicacionInventario?->nombre ?? $item->ubicacion ?? 'Sin ubicacion' }} / {{ $item->codigo }} / {{ $item->categoria }}
                                    </div>
                                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-[#e6eef8]">
                                        <div class="h-full rounded-full {{ $estadoTexto === 'Suficiente' ? 'bg-emerald-500' : ($estadoTexto === 'Por terminarse' ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ $porcentaje }}%"></div>
                                    </div>
                                </div>
                                <div class="rounded-2xl bg-[#f8fbff] px-4 py-3">
                                    <div class="{{ $label }}">Disponible</div>
                                    <div class="text-2xl font-black">{{ number_format((float) $item->stock_disponible, 2) }} {{ $item->unidadBase?->abreviatura ?? $item->unidad_medida }}</div>
                                    <div class="mt-1 text-xs font-bold text-[#6d82a5]">Alerta {{ number_format((float) $item->stock_minimo, 2) }}</div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                                    <span class="rounded-full px-3 py-2 text-xs font-black {{ $estadoColor }}">{{ $estadoTexto }}</span>
                                    <details class="inventory-detail">
                                        <summary class="{{ $secondary }}">Ver</summary>
                                        <div class="fixed inset-0 z-50 grid place-items-center bg-[#10264a]/45 p-3" data-window-modal="work">
                                            <div class="max-h-[92vh] w-full max-w-5xl overflow-y-auto rounded-2xl bg-white p-4 shadow-[0_30px_90px_rgba(16,38,74,0.30)]" data-window-modal-panel>
                                                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                                                    <div>
                                                        <p class="{{ $label }}">Detalle de insumo</p>
                                                        <h2 class="text-3xl font-black">{{ $item->nombre }}</h2>
                                                    </div>
                                                    <x-modal-window-controls close-target="[data-inventory-detail-close]" />
                                                    <button type="button" class="hidden" data-inventory-detail-close>Cerrar</button>
                                                </div>

                                                <form method="POST" action="{{ route('admin.inventario.items.update', ['current_team' => $currentTeam, 'item' => $item]) }}" class="grid gap-3" data-window-modal-body data-window-modal-scroll>
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="grid gap-2 md:grid-cols-4">
                                                        <input name="codigo" value="{{ $item->codigo }}" required class="{{ $input }}">
                                                        <input name="nombre" value="{{ $item->nombre }}" required class="{{ $input }}">
                                                        <select name="inventario_categoria_id" required class="{{ $input }}">
                                                            @foreach ($categoriasInventario as $categoria)
                                                                <option value="{{ $categoria->id }}" @selected((int) $item->inventario_categoria_id === (int) $categoria->id)>{{ $categoria->nombre }}</option>
                                                            @endforeach
                                                        </select>
                                                        <select name="unidad_base_id" required class="{{ $input }}">
                                                            @foreach ($unidadesInventario as $unidad)
                                                                <option value="{{ $unidad->id }}" @selected((int) $item->unidad_base_id === (int) $unidad->id)>{{ $unidad->nombre }}</option>
                                                            @endforeach
                                                        </select>
                                                        <select name="unidad_compra_preferida_id" class="{{ $input }}">
                                                            <option value="">Como lo compras</option>
                                                            @foreach ($unidadesInventario as $unidad)
                                                                <option value="{{ $unidad->id }}" @selected((int) $item->unidad_compra_preferida_id === (int) $unidad->id)>{{ $unidad->nombre }}</option>
                                                            @endforeach
                                                        </select>
                                                        <input type="number" step="0.0001" min="0" name="stock_minimo" value="{{ (float) $item->stock_minimo }}" required class="{{ $input }}" placeholder="Alerta">
                                                        <input type="number" step="0.0001" min="0" name="stock_maximo" value="{{ (float) $item->stock_maximo }}" class="{{ $input }}" placeholder="Objetivo">
                                                        <input type="number" step="0.0001" min="0" name="costo_unitario" value="{{ $item->costo_unitario }}" placeholder="Costo" class="{{ $input }}">
                                                        <input type="number" step="0.01" min="0" max="100" name="merma_normal_porcentaje" value="{{ (float) $item->merma_normal_porcentaje }}" placeholder="Perdida %" class="{{ $input }}">
                                                        <input type="number" min="0" name="dias_caducidad" value="{{ $item->dias_caducidad }}" placeholder="Dias caducidad" class="{{ $input }}">
                                                        <select name="inventario_ubicacion_id" class="{{ $input }}">
                                                            <option value="">Sin ubicacion</option>
                                                            @foreach ($ubicacionesInventario as $ubicacion)
                                                                <option value="{{ $ubicacion->id }}" @selected((int) $item->inventario_ubicacion_id === (int) $ubicacion->id)>{{ $ubicacion->nombre }}</option>
                                                            @endforeach
                                                        </select>
                                                        <div class="rounded-xl border border-amber-100 bg-amber-50 px-3 py-2 text-xs font-black leading-5 text-amber-800 md:col-span-2">
                                                            El stock actual no se edita directo. Usa compras, conteos o perdidas para dejar historial con usuario y motivo.
                                                        </div>
                                                        <label class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#fbfdff] px-3 text-sm font-black text-[#52698f]">
                                                            <input type="checkbox" name="permite_fraccion" value="1" @checked($item->permite_fraccion) class="rounded border-[#b8c8dc]">
                                                            Fracciones
                                                        </label>
                                                        <label class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#fbfdff] px-3 text-sm font-black text-[#52698f]">
                                                            <input type="checkbox" name="activo" value="1" @checked($item->activo) class="rounded border-[#b8c8dc]">
                                                            Activo
                                                        </label>
                                                    </div>
                                                    <div class="flex justify-end">
                                                        <button class="{{ $button }}">Actualizar insumo</button>
                                                    </div>
                                                </form>

                                                <div class="mt-4 grid gap-3 lg:grid-cols-2">
                                                    <section class="rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                                        <div class="{{ $label }}">Proveedores</div>
                                                        <div class="mt-2 grid gap-2">
                                                            @forelse ($item->proveedores as $proveedor)
                                                                <div class="rounded-xl bg-white p-3">
                                                                    <div class="flex items-start justify-between gap-2">
                                                                        <div>
                                                                            <div class="font-black">{{ $proveedor->nombre }}</div>
                                                                            <div class="mt-1 text-xs font-bold text-[#6d82a5]">
                                                                                ${{ number_format((float) $proveedor->pivot->precio_unitario, 2) }} / {{ $proveedor->pivot->unidad_compra ?: 'compra' }}
                                                                                @if ($proveedor->pivot->cantidad_presentacion)
                                                                                    / contiene {{ number_format((float) $proveedor->pivot->cantidad_presentacion, 2) }} {{ $proveedor->pivot->unidad_presentacion ?: $item->unidad_medida }}
                                                                                @endif
                                                                            </div>
                                                                            @if ($proveedor->pivot->es_preferido)
                                                                                <span class="mt-2 inline-flex rounded-full bg-emerald-100 px-2 py-1 text-[11px] font-black text-emerald-700">Principal</span>
                                                                            @endif
                                                                        </div>
                                                                        <form method="POST" action="{{ route('admin.inventario.items.proveedores.destroy', ['current_team' => $currentTeam, 'item' => $item, 'proveedor' => $proveedor]) }}">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button class="rounded-xl bg-red-50 px-3 py-2 text-xs font-black text-red-700">Quitar</button>
                                                                        </form>
                                                                    </div>
                                                                </div>
                                                            @empty
                                                                <div class="rounded-xl border border-dashed border-[#cfe0f4] p-4 text-center text-sm font-bold text-[#6d82a5]">Sin proveedores.</div>
                                                            @endforelse
                                                        </div>
                                                    </section>

                                                    <section class="rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                                                        <div class="{{ $label }}">Alias para tickets</div>
                                                        <div class="mt-2 flex flex-wrap gap-2">
                                                            @forelse ($item->aliases as $alias)
                                                                <form method="POST" action="{{ route('admin.inventario.items.aliases.destroy', ['current_team' => $currentTeam, 'item' => $item, 'alias' => $alias]) }}">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button class="rounded-full bg-white px-3 py-1 text-xs font-black text-[#154a9a] shadow-sm">{{ $alias->alias }} x</button>
                                                                </form>
                                                            @empty
                                                                <div class="text-sm font-bold text-[#6d82a5]">Agrega nombres como aparecen en tickets.</div>
                                                            @endforelse
                                                        </div>
                                                        <form method="POST" action="{{ route('admin.inventario.items.aliases.store', ['current_team' => $currentTeam, 'item' => $item]) }}" class="mt-3 grid gap-2 sm:grid-cols-[1fr_110px_auto]">
                                                            @csrf
                                                            <input name="alias" maxlength="140" placeholder="Alias del ticket" class="{{ $input }}">
                                                            <input type="number" min="1" max="100" name="prioridad" value="50" class="{{ $input }}">
                                                            <button class="{{ $secondary }}">Agregar</button>
                                                        </form>
                                                    </section>

                                                    <form method="POST" action="{{ route('admin.inventario.items.proveedores.store', ['current_team' => $currentTeam, 'item' => $item]) }}" class="rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3 lg:col-span-2">
                                                        @csrf
                                                        <div class="{{ $label }}">Asociar proveedor</div>
                                                        <div class="mt-2 grid gap-2 md:grid-cols-3">
                                                            <select name="proveedor_restaurante_id" required class="{{ $input }}">
                                                                <option value="">Seleccionar proveedor</option>
                                                                @foreach ($proveedores as $proveedor)
                                                                    <option value="{{ $proveedor->id }}">{{ $proveedor->nombre }}</option>
                                                                @endforeach
                                                            </select>
                                                            <input type="number" step="0.01" min="0" name="precio_unitario" placeholder="Costo" class="{{ $input }}">
                                                            <input name="unidad_compra" placeholder="Caja, paquete..." class="{{ $input }}">
                                                            <input type="number" step="0.0001" min="0" name="cantidad_presentacion" placeholder="Contiene" class="{{ $input }}">
                                                            <select name="unidad_presentacion" class="{{ $input }}">
                                                                <option value="">Unidad contenido</option>
                                                                @foreach ($unidades as $value => $text)
                                                                    <option value="{{ $value }}">{{ $text }}</option>
                                                                @endforeach
                                                            </select>
                                                            <label class="inline-flex h-11 items-center gap-2 rounded-xl bg-white px-3 text-sm font-black text-[#52698f]">
                                                                <input type="checkbox" name="es_preferido" value="1" class="rounded border-[#b8c8dc]">
                                                                Principal
                                                            </label>
                                                            <textarea name="notas" rows="2" placeholder="Notas del proveedor" class="{{ $textarea }} md:col-span-2"></textarea>
                                                            <button class="{{ $secondary }}">Asociar proveedor</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </details>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="{{ $panel }} p-8 text-center font-black text-[#6d82a5]">No hay insumos con esos filtros.</div>
                    @endforelse

                    {{ $items->links() }}
                </section>
            </section>
        </main>
    </div>

    <script>
        document.addEventListener('click', function (event) {
            const closeButton = event.target.closest('[data-inventory-detail-close]');

            if (closeButton) {
                closeButton.closest('details')?.removeAttribute('open');
            }
        });
    </script>
</x-layouts::app>
