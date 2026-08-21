@php
    $currentTeam = request()->route('current_team');
    $detallesPendientes = $orden->detalles->where('estado', 'PENDIENTE')->values();
    $detallesEnviados = $orden->detalles->filter(fn ($detalle) => ! in_array($detalle->estado, ['PENDIENTE', 'CANCELADO'], true))->values();
    $subtotalPendiente = $detallesPendientes->sum(fn ($detalle) => (float) $detalle->precio_unitario * (int) $detalle->cantidad);
    $categoriasConProductos = $categorias->filter(fn ($categoria) => $categoria->productos->isNotEmpty())->values();
    $palabrasBebida = ['BEBIDA', 'BEBIDAS', 'BARRA', 'COCTEL', 'COCTELES', 'CAFE', 'CAFES', 'REFRESCO', 'REFRESCOS', 'AGUA', 'JUGO', 'JUGOS', 'VINO', 'VINOS', 'CERVEZA', 'CERVEZAS'];
    $normalizar = fn ($valor) => strtoupper(\Illuminate\Support\Str::ascii((string) $valor));
    $tipoProducto = function ($producto, $categoria) use ($normalizar, $palabrasBebida) {
        $texto = $normalizar(($producto->nombre ?? '').' '.($categoria->nombre ?? '').' '.($producto->estacionPreparacion->nombre ?? '').' '.($producto->estacionPreparacion->codigo ?? ''));

        foreach ($palabrasBebida as $palabra) {
            if (str_contains($texto, $palabra)) {
                return 'bebida';
            }
        }

        return 'comida';
    };
    $categoriasResumen = $categoriasConProductos->map(function ($categoria) use ($tipoProducto) {
        $sections = $categoria->productos
            ->map(fn ($producto) => $tipoProducto($producto, $categoria))
            ->unique()
            ->values()
            ->implode(' ');

        return (object) [
            'categoria' => $categoria,
            'sections' => $sections,
            'count' => $categoria->productos->count(),
            'image' => $categoria->productos->first(fn ($producto) => filled($producto->imagen_path))?->imagen_path,
        ];
    });
@endphp

<div class="grid h-full min-h-0 grid-rows-[minmax(0,1fr)_auto] bg-[#f4f0e8] text-[#10264a]" data-modal-fragment="productos">
    <div class="grid min-h-0 grid-rows-[auto_minmax(0,1fr)] gap-3 overflow-hidden p-3">
        <section class="rounded-xl border border-white/80 bg-white/95 p-3 shadow-[0_12px_34px_rgba(40,74,110,0.10)]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-black uppercase tracking-wide text-[#5e7397]">Comedor</p>
                    <h1 class="break-words text-2xl font-black leading-tight">Agregar productos · Mesa {{ $orden->mesa?->numero ?? 'sin mesa' }}</h1>
                </div>
                <button type="button" class="grid h-11 w-11 place-items-center rounded-xl border border-[#d9e5f3] bg-white text-xl font-black text-[#154a9a] active:scale-95" data-admin-catalog-search-open aria-label="Buscar">🔍</button>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2" data-admin-catalog-toolbar>
                <button type="button" data-admin-catalog-filter="todo" class="rounded-xl border border-[#154a9a] bg-[#154a9a] px-4 py-2 text-sm font-black text-white">Todo</button>
                <button type="button" data-admin-catalog-filter="comida" class="rounded-xl border border-[#d9e5f3] bg-white px-4 py-2 text-sm font-black text-[#10264a]">Comida</button>
                <button type="button" data-admin-catalog-filter="bebida" class="rounded-xl border border-[#d9e5f3] bg-white px-4 py-2 text-sm font-black text-[#10264a]">Bebidas</button>
            </div>

            <div class="mt-3 hidden items-center gap-2" data-admin-catalog-search-panel>
                <span class="text-xl">🔍</span>
                <input id="admin-product-modal-search" type="search" placeholder="Buscar platillo, bebida o categoria..." autocomplete="off" class="h-11 min-w-0 flex-1 rounded-xl border border-[#d9e5f3] bg-white px-3 text-sm font-bold outline-none focus:border-[#154a9a]">
                <button type="button" class="grid h-11 w-11 place-items-center rounded-xl border border-[#d9e5f3] bg-white text-lg font-black text-[#10264a]" data-admin-catalog-search-close aria-label="Cerrar busqueda">x</button>
            </div>

            @if (session('status') || session('error'))
                <div class="mt-3 rounded-xl border px-3 py-2 text-xs font-black {{ session('error') ? 'border-red-100 bg-red-50 text-red-700' : 'border-emerald-100 bg-emerald-50 text-emerald-700' }}" data-admin-product-feedback>
                    {{ session('error') ?: session('status') }}
                </div>
            @else
                <div class="mt-3 hidden rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-black text-emerald-700" data-admin-product-feedback></div>
            @endif
        </section>

        <section class="min-h-0 overflow-hidden rounded-xl border border-[#d9e5f3] bg-white/95">
            <div class="grid h-full min-h-0 grid-rows-[minmax(0,1fr)]">
                <div class="min-h-0 overflow-y-auto overscroll-contain p-3" data-admin-catalog-scroll>
                    <div data-admin-category-view>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h2 class="text-sm font-black uppercase tracking-wide text-[#5e7397]">Elige una categoria</h2>
                            <span class="text-xs font-black text-[#5e7397]">{{ $categoriasResumen->count() }} categorias</span>
                        </div>
                        <div class="grid grid-cols-[repeat(auto-fill,minmax(190px,1fr))] gap-3">
                            @foreach ($categoriasResumen as $item)
                                <button
                                    type="button"
                                    class="grid min-h-[118px] grid-cols-[72px_1fr] items-center gap-3 rounded-xl border border-[#d9e5f3] bg-[#fbfdff] p-3 text-left shadow-[0_8px_18px_rgba(40,74,110,0.08)] active:scale-[0.99]"
                                    data-admin-category-tile
                                    data-category-id="{{ $item->categoria->id }}"
                                    data-category-sections="{{ $item->sections }}"
                                >
                                    @if ($item->image)
                                        <img src="{{ asset($item->image) }}" alt="{{ $item->categoria->nombre }}" loading="lazy" class="h-16 w-16 rounded-xl object-cover">
                                    @else
                                        <span class="grid h-16 w-16 place-items-center rounded-xl bg-[#edf4fb] text-2xl">🍽️</span>
                                    @endif
                                    <span class="min-w-0">
                                        <span class="line-clamp-2 text-lg font-black leading-tight">{{ $item->categoria->nombre }}</span>
                                        <span class="mt-1 block text-xs font-black uppercase text-[#5e7397]">{{ $item->count }} productos</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="hidden" data-admin-products-view>
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <button type="button" class="h-10 rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#154a9a]" data-admin-category-back>← Categorias</button>
                            <h2 class="min-w-0 flex-1 text-right text-sm font-black uppercase tracking-wide text-[#5e7397]" data-admin-active-category>Productos</h2>
                        </div>

                        @foreach ($categoriasConProductos as $categoria)
                            <section class="hidden" data-admin-product-section data-category-id="{{ $categoria->id }}" data-category-name="{{ $categoria->nombre }}">
                                <div class="grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-3">
                                    @foreach ($categoria->productos as $producto)
                                        @php
                                            $partesNombre = array_values(array_filter(explode(' ', $producto->nombre)));
                                            $iniciales = strtoupper(substr($partesNombre[0] ?? $producto->nombre, 0, 1).substr($partesNombre[1] ?? '', 0, 1));
                                            $modificadoresProducto = $producto->modificadores
                                                ->map(fn ($modificador) => [
                                                    'id' => $modificador->id,
                                                    'nombre' => $modificador->nombre,
                                                    'tipo' => $modificador->tipo_seleccion,
                                                    'obligatorio' => (bool) $modificador->obligatorio,
                                                    'min' => (int) $modificador->min_selecciones,
                                                    'max' => $modificador->max_selecciones ? (int) $modificador->max_selecciones : null,
                                                    'opciones' => $modificador->opciones
                                                        ->map(fn ($opcion) => [
                                                            'id' => $opcion->id,
                                                            'nombre' => $opcion->nombre,
                                                            'precio_delta' => (float) $opcion->precio_delta,
                                                        ])
                                                        ->values(),
                                                ])
                                                ->values();
                                        @endphp

                                        <form
                                            method="POST"
                                            action="{{ route('admin.mesas-control.agregar-producto', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                                            class="grid min-h-[162px] cursor-pointer rounded-xl border border-[#d8e5f2] bg-white p-2 shadow-[0_8px_18px_rgba(40,74,110,0.08)] active:scale-[0.99]"
                                            data-workspace-async-form
                                            data-product-modal-card
                                            data-product-id="{{ $producto->id }}"
                                            data-product-name="{{ strtolower($producto->nombre.' '.$categoria->nombre.' '.($producto->estacionPreparacion->nombre ?? '').' '.number_format((float) $producto->precio, 2, '.', '')) }}"
                                            data-product-category="{{ $categoria->nombre }}"
                                            data-product-section="{{ $tipoProducto($producto, $categoria) }}"
                                            data-product-title="{{ $producto->nombre }}"
                                            data-product-price="{{ number_format((float) $producto->precio, 2, '.', '') }}"
                                            data-product-station="{{ $producto->estacionPreparacion?->nombre ?? 'Sin estacion' }}"
                                            data-product-modifiers='@json($modificadoresProducto)'
                                        >
                                            @csrf
                                            <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                                            <input type="hidden" name="cantidad" value="1">
                                            @if ($producto->imagen_path)
                                                <img src="{{ asset($producto->imagen_path) }}" alt="{{ $producto->nombre }}" loading="lazy" class="h-20 w-full rounded-lg object-cover">
                                            @else
                                                <div class="grid h-20 w-full place-items-center rounded-lg bg-[#edf4fb]">
                                                    <span class="rounded-full bg-white px-3 py-2 text-lg font-black shadow-sm">{{ $iniciales }}</span>
                                                </div>
                                            @endif
                                            <div class="mt-2 min-w-0">
                                                <div class="line-clamp-2 text-sm font-black leading-tight">{{ $producto->nombre }}</div>
                                                <div class="mt-1 flex items-center justify-between gap-2 text-xs font-black text-[#5e7397]">
                                                    <span>${{ number_format((float) $producto->precio, 2) }}</span>
                                                    @if ($modificadoresProducto->isNotEmpty())
                                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] uppercase text-amber-700">Opciones</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </form>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>

                    <div class="hidden" data-admin-search-view>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h2 class="text-sm font-black uppercase tracking-wide text-[#5e7397]">Resultados</h2>
                            <span class="text-xs font-black text-[#5e7397]" data-admin-search-count></span>
                        </div>
                        <div class="space-y-2" data-admin-search-results></div>
                        <div class="hidden rounded-xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-8 text-center text-lg font-black" data-admin-search-empty>
                            Sin resultados
                        </div>
                    </div>

                    <div class="hidden rounded-xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-8 text-center text-lg font-black" data-admin-product-empty>
                        Sin productos en esta vista
                    </div>
                </div>
            </div>
        </section>
    </div>

    <footer class="grid shrink-0 gap-3 border-t border-[#d9e5f3] bg-white px-4 py-3 sm:grid-cols-[1fr_auto_auto] sm:items-center">
        <div class="min-w-0 text-sm font-black text-[#10264a]">
            🛒 <span data-admin-pending-count>{{ $detallesPendientes->sum(fn ($detalle) => (int) $detalle->cantidad) }}</span> productos ·
            <span data-admin-pending-total>${{ number_format($subtotalPendiente, 2) }}</span>
        </div>
        <button type="button" class="h-11 rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#154a9a]" data-admin-order-review-open>
            Ver pedido
        </button>
        <form method="POST" action="{{ route('admin.mesas-control.enviar-orden', ['current_team' => $currentTeam, 'orden' => $orden]) }}" data-workspace-async-form data-workspace-success="Productos enviados.">
            @csrf
            <button type="submit" @disabled($detallesPendientes->isEmpty()) class="h-11 w-full rounded-xl bg-[#10264a] px-5 text-sm font-black uppercase text-white shadow-[0_14px_28px_rgba(16,38,74,0.22)] disabled:cursor-not-allowed disabled:bg-slate-400 sm:w-auto">
                Enviar nuevos
            </button>
        </form>
    </footer>

    <section class="hidden absolute inset-0 z-[5] grid grid-rows-[auto_minmax(0,1fr)_auto] bg-white text-[#10264a]" data-admin-order-review>
        <header class="flex items-center justify-between gap-3 border-b border-[#d9e5f3] px-4 py-3">
            <div>
                <p class="text-xs font-black uppercase text-[#5e7397]">Revisar pedido</p>
                <h2 class="text-xl font-black">Mesa {{ $orden->mesa?->numero ?? 'sin mesa' }}</h2>
            </div>
            <button type="button" class="grid h-10 w-10 place-items-center rounded-xl border border-[#d9e5f3] bg-white text-lg font-black" data-admin-order-review-close>x</button>
        </header>
        <div class="min-h-0 overflow-y-auto p-4">
            @forelse ($detallesPendientes as $detalle)
                <article class="mb-2 rounded-xl border border-[#d9e5f3] bg-[#f8fbff] p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="break-words text-base font-black">x{{ (int) $detalle->cantidad }} {{ $detalle->producto->nombre }}</div>
                            <div class="mt-1 text-xs font-black text-[#5e7397]">${{ number_format((float) $detalle->precio_unitario, 2) }} c/u</div>
                            @if (! empty($detalle->modificadores_resumen))
                                <div class="mt-2 space-y-0.5 text-xs font-bold text-[#154a9a]">
                                    @foreach ($detalle->modificadores_resumen as $modificadorResumen)
                                        <div>{{ $modificadorResumen['modificador'] ?? 'Opcion' }}: {{ $modificadorResumen['opcion'] ?? '' }}</div>
                                    @endforeach
                                </div>
                            @endif
                            @if ($detalle->observaciones)
                                <div class="mt-2 text-xs font-bold text-[#52698f]">Nota: {{ $detalle->observaciones }}</div>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('admin.mesas-control.eliminar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" data-workspace-async-form>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="grid h-9 w-9 place-items-center rounded-lg border border-red-100 bg-white text-base font-black text-red-500">x</button>
                        </form>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.mesas-control.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" data-workspace-async-form>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="accion" value="decrementar">
                            <button type="submit" class="grid h-10 w-10 place-items-center rounded-lg border border-[#d8e5f2] bg-white text-lg font-black active:scale-95">-</button>
                        </form>
                        <span class="grid h-10 min-w-12 place-items-center rounded-lg bg-white px-3 text-sm font-black">{{ (int) $detalle->cantidad }}</span>
                        <form method="POST" action="{{ route('admin.mesas-control.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" data-workspace-async-form>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="accion" value="incrementar">
                            <button type="submit" class="grid h-10 w-10 place-items-center rounded-lg border border-[#d8e5f2] bg-white text-lg font-black active:scale-95">+</button>
                        </form>
                    </div>
                    <details class="mt-3 rounded-lg border border-[#d8e5f2] bg-white">
                        <summary class="cursor-pointer px-3 py-2 text-xs font-black uppercase text-[#154a9a]">Editar nota / cantidad</summary>
                        <form method="POST" action="{{ route('admin.mesas-control.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="grid gap-2 border-t border-[#d8e5f2] p-3" data-workspace-async-form>
                            @csrf
                            @method('PATCH')
                            <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                                Cantidad
                                <input type="number" name="cantidad" min="1" max="99" value="{{ (int) $detalle->cantidad }}" class="h-11 rounded-xl border border-[#d8e5f2] px-3 text-base font-black outline-none focus:border-[#174a92]">
                            </label>
                            <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                                Nota
                                <textarea name="observaciones" rows="2" maxlength="255" class="rounded-xl border border-[#d8e5f2] px-3 py-2 text-sm font-bold outline-none focus:border-[#174a92]">{{ $detalle->observaciones }}</textarea>
                            </label>
                            <button type="submit" class="h-10 rounded-xl bg-[#154a9a] px-4 text-sm font-black text-white">Guardar cambios</button>
                        </form>
                    </details>
                </article>
            @empty
                <div class="grid min-h-56 place-items-center rounded-xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-5 text-center">
                    <div>
                        <div class="text-lg font-black">Sin productos nuevos</div>
                        @if ($detallesEnviados->isNotEmpty())
                            <div class="mt-2 text-sm font-semibold text-[#52698f]">{{ $detallesEnviados->count() }} ya enviados</div>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>
        <footer class="grid gap-3 border-t border-[#d9e5f3] bg-white px-4 py-3 sm:grid-cols-[1fr_auto] sm:items-center">
            <div class="text-sm font-black">
                Productos: {{ $detallesPendientes->sum(fn ($detalle) => (int) $detalle->cantidad) }} · Subtotal: ${{ number_format($subtotalPendiente, 2) }}
            </div>
            <form method="POST" action="{{ route('admin.mesas-control.enviar-orden', ['current_team' => $currentTeam, 'orden' => $orden]) }}" data-workspace-async-form data-workspace-success="Productos enviados.">
                @csrf
                <button type="submit" @disabled($detallesPendientes->isEmpty()) class="h-12 w-full rounded-xl bg-[#10264a] px-5 text-sm font-black uppercase text-white disabled:cursor-not-allowed disabled:bg-slate-400 sm:w-auto">
                    Enviar nuevos
                </button>
            </form>
        </footer>
    </section>

    <div class="hidden absolute inset-0 z-[10] bg-[#071a35]/50 p-3 backdrop-blur-sm" data-admin-modifier-modal>
        <div class="flex min-h-full items-center justify-center">
            <form class="grid max-h-[92dvh] w-full max-w-2xl grid-rows-[auto_minmax(0,1fr)_auto] overflow-hidden rounded-2xl bg-white text-[#14233e] shadow-[0_28px_80px_rgba(7,26,53,0.35)]" data-admin-modifier-form>
                <header class="flex items-start justify-between gap-3 border-b border-[#d9e5f3] p-4">
                    <div class="min-w-0">
                        <div class="text-xs font-black uppercase tracking-wide text-slate-400">Opciones</div>
                        <h2 class="mt-1 break-words text-2xl font-black leading-tight" data-admin-modifier-title>Producto</h2>
                        <div class="mt-1 text-sm font-black text-[#174a92]" data-admin-modifier-price>$0.00</div>
                    </div>
                    <button type="button" class="grid h-10 w-10 place-items-center rounded-xl border border-[#d8e5f2] bg-white text-xl font-black" data-admin-modifier-close>x</button>
                </header>
                <div class="min-h-0 overflow-y-auto p-4">
                    <div class="mb-3 grid grid-cols-[1fr_auto] items-end gap-3">
                        <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                            Cantidad
                            <input type="number" inputmode="numeric" min="1" max="99" step="1" value="1" class="h-11 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] px-3 text-base font-black outline-none focus:border-[#174a92]" data-admin-modifier-quantity>
                        </label>
                        <div class="flex gap-1">
                            <button type="button" data-admin-modifier-qty="-1" class="grid h-11 w-11 place-items-center rounded-xl border border-[#d8e5f2] text-xl font-black">-</button>
                            <button type="button" data-admin-modifier-qty="1" class="grid h-11 w-11 place-items-center rounded-xl border border-[#d8e5f2] text-xl font-black">+</button>
                        </div>
                    </div>
                    <div class="space-y-3" data-admin-modifier-options></div>
                    <label class="mt-3 grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                        Nota
                        <input type="text" maxlength="255" placeholder="Sin nota" class="h-11 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] px-3 text-sm font-semibold outline-none focus:border-[#174a92]" data-admin-modifier-note>
                    </label>
                    <div class="mt-3 hidden rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-xs font-black text-red-700" data-admin-modifier-error></div>
                </div>
                <footer class="grid gap-2 border-t border-[#d9e5f3] bg-white p-4 sm:grid-cols-[1fr_1fr]">
                    <button type="button" class="h-12 rounded-xl border border-[#d8e5f2] bg-white text-sm font-black" data-admin-modifier-cancel>Cancelar</button>
                    <button type="submit" class="h-12 rounded-xl bg-[#10264a] text-sm font-black text-white" data-admin-modifier-submit>Agregar</button>
                </footer>
            </form>
        </div>
    </div>
</div>
