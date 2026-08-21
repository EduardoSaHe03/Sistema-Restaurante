    @php
        $isWorkspaceModal = request()->ajax() || request()->boolean('modal');
        $currentTeam = request()->route('current_team');
        $detallesPendientes = $orden->detalles->where('estado', 'PENDIENTE')->values();
        $detallesEnviados = $orden->detalles->filter(fn ($detalle) => ! in_array($detalle->estado, ['PENDIENTE', 'CANCELADO'], true))->values();
        $subtotalPendiente = $detallesPendientes->sum(fn ($detalle) => (float) $detalle->precio_unitario * (int) $detalle->cantidad);
        $categoriasConProductos = $categorias->filter(fn ($categoria) => $categoria->productos->isNotEmpty())->values();
        $seccionesCatalogo = ['comida' => 'Comida', 'bebida' => 'Bebida'];
        $palabrasBebida = ['BEBIDA', 'BEBIDAS', 'BARRA', 'COCTEL', 'COCTELES', 'CAFE', 'CAFES', 'REFRESCO', 'REFRESCOS', 'AGUA', 'JUGO', 'JUGOS', 'VINO', 'VINOS', 'CERVEZA', 'CERVEZAS'];
        $normalizar = fn ($valor) => strtoupper(\Illuminate\Support\Str::ascii((string) $valor));
        $seccionProducto = function ($producto, $categoria) use ($normalizar, $palabrasBebida) {
            $texto = $normalizar(
                ($producto->nombre ?? '').' '.
                ($categoria->nombre ?? '').' '.
                ($producto->estacionPreparacion->nombre ?? '').' '.
                ($producto->estacionPreparacion->codigo ?? '')
            );

            foreach ($palabrasBebida as $palabra) {
                if (str_contains($texto, $palabra)) {
                    return 'bebida';
                }
            }

            return 'comida';
        };
    @endphp

@unless ($isWorkspaceModal)
<x-layouts::app :title="'Agregar productos'">
@endunless
    <div class="{{ $isWorkspaceModal ? 'min-h-[calc(100dvh-8.5rem)] bg-[#eef4fb] p-3 text-[#10264a]' : 'min-h-screen bg-[#eef4fb] px-3 py-3 text-[#10264a] lg:px-4' }}" data-modal-fragment="productos">
        <main class="{{ $isWorkspaceModal ? 'grid min-h-[calc(100dvh-10rem)] gap-3 xl:grid-cols-[1fr_330px]' : 'mx-auto grid max-w-[1480px] gap-3 xl:grid-cols-[1fr_340px]' }}">
            <section class="min-w-0 rounded-xl border border-white/80 bg-white/95 p-3 shadow-[0_18px_50px_rgba(40,74,110,0.14)]">
                <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-black uppercase tracking-wide text-[#5e7397]">Administrador</p>
                        <h1 class="break-words text-2xl font-black leading-tight text-[#10264a]">Agregar a Mesa {{ $orden->mesa?->numero }}</h1>
                        <div class="mt-1 flex flex-wrap gap-2 text-xs font-black text-[#46648e]">
                            <span class="break-all rounded-full bg-[#eef4fb] px-3 py-1">{{ $orden->folio }}</span>
                            <span class="rounded-full bg-[#eef4fb] px-3 py-1">{{ $orden->numero_personas }} comensales</span>
                            <span class="rounded-full bg-[#eef4fb] px-3 py-1">{{ $orden->mesero?->name ?? 'Sin mesero' }}</span>
                        </div>
                    </div>

                    @unless ($isWorkspaceModal)
                    <div class="flex items-center gap-2">
                        <a
                            href="{{ route('admin.mesas-control.index', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                            class="grid h-10 place-items-center rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#154a9a] shadow-sm active:scale-[0.98]"
                        >
                            Volver a cuenta
                        </a>
                        <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="h-10 w-10 rounded-lg bg-black object-contain p-1">
                    </div>
                    @endunless
                </header>

                @if (session('status'))
                    <div id="flash-toast" class="mb-3 rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-black text-emerald-700">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error') || $errors->any())
                    <div class="mb-3 rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-xs font-black text-red-700">
                        {{ session('error') ?? $errors->first() }}
                    </div>
                @endif

                <div class="grid gap-2 md:grid-cols-[1fr_auto]">
                    <label class="relative block">
                        <input
                            id="product-search"
                            type="search"
                            placeholder="Buscar platillo o bebida..."
                            autocomplete="off"
                            class="h-11 w-full rounded-xl border border-[#d9e5f3] bg-white px-3 text-sm font-bold text-[#10264a] outline-none focus:border-[#154a9a]"
                        >
                    </label>

                    <form method="POST" action="{{ route('admin.mesas-control.enviar-orden', ['current_team' => $currentTeam, 'orden' => $orden]) }}" @if($isWorkspaceModal) data-workspace-async-form data-workspace-success="Productos enviados." @endif>
                        @csrf
                        <button
                            type="submit"
                            @disabled($detallesPendientes->isEmpty())
                            class="h-11 w-full rounded-xl bg-emerald-500 px-5 text-sm font-black text-white shadow-[0_10px_20px_rgba(34,197,94,0.22)] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-slate-400 md:w-auto"
                        >
                            Enviar a cocina
                        </button>
                    </form>
                </div>

                <div class="mt-2 flex gap-2 overflow-x-auto pb-1">
                    <button type="button" data-menu-filter="todo" data-menu-label="Todo" class="shrink-0 rounded-xl border border-[#d9e5f3] bg-white px-3 py-2 text-xs font-black text-[#10264a] active:scale-95">
                        Todo
                    </button>
                    @foreach ($seccionesCatalogo as $sectionKey => $sectionLabel)
                        <button type="button" data-menu-filter="{{ $sectionKey }}" data-menu-label="{{ $sectionLabel }}" class="shrink-0 rounded-xl border border-[#d9e5f3] bg-white px-3 py-2 text-xs font-black text-[#10264a] active:scale-95">
                            {{ $sectionLabel }}
                        </button>
                    @endforeach
                    @foreach ($categoriasConProductos as $categoria)
                        <button type="button" data-menu-filter="categoria:{{ $categoria->id }}" data-menu-label="{{ $categoria->nombre }}" class="shrink-0 rounded-xl border border-[#d9e5f3] bg-white px-3 py-2 text-xs font-black text-[#10264a] active:scale-95">
                            {{ $categoria->nombre }}
                        </button>
                    @endforeach
                </div>

                <div id="product-catalog" class="{{ $isWorkspaceModal ? 'mt-3 h-[calc(100dvh-220px)] max-h-[calc(100%-120px)]' : 'mt-3 h-[calc(100vh-206px)]' }} overflow-y-auto pr-1">
                    @foreach ($seccionesCatalogo as $sectionKey => $sectionLabel)
                        @php
                            $categoriasSeccion = $categoriasConProductos
                                ->map(function ($categoria) use ($sectionKey, $seccionProducto) {
                                    $productos = $categoria->productos
                                        ->filter(fn ($producto) => $seccionProducto($producto, $categoria) === $sectionKey)
                                        ->values();

                                    return (object) [
                                        'categoria' => $categoria,
                                        'productos' => $productos,
                                    ];
                                })
                                ->filter(fn ($item) => $item->productos->isNotEmpty())
                                ->values();
                        @endphp

                        @if ($categoriasSeccion->isNotEmpty())
                            <section data-section-block data-section="{{ $sectionKey }}" class="mb-5 space-y-3">
                                <div class="flex items-center justify-between border-b border-[#e5eef8] pb-2">
                                    <h2 class="text-xl font-black text-[#10264a]">{{ $sectionLabel }}</h2>
                                    <span class="text-xs font-black uppercase text-[#5e7397]">{{ $categoriasSeccion->sum(fn ($item) => $item->productos->count()) }} productos</span>
                                </div>

                                @foreach ($categoriasSeccion as $item)
                                    @php
                                        $categoria = $item->categoria;
                                        $productosSeccion = $item->productos;
                                    @endphp

                                    <section data-category-block data-section="{{ $sectionKey }}" data-category-id="{{ $categoria->id }}" class="space-y-2">
                                        <h3 class="text-sm font-black text-[#31527f]">{{ $categoria->nombre }}</h3>

                                        <div class="grid grid-cols-[repeat(auto-fill,minmax(142px,1fr))] gap-2">
                                            @foreach ($productosSeccion as $producto)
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
                                                    class="cursor-pointer rounded-xl border border-[#d8e5f2] bg-white p-2 shadow-[0_8px_18px_rgba(40,74,110,0.08)] active:scale-[0.99]"
                                                    data-product-card
                                                    data-product-name="{{ strtolower($producto->nombre.' '.$categoria->nombre.' '.($producto->estacionPreparacion->nombre ?? '')) }}"
                                                    data-section="{{ $sectionKey }}"
                                                    data-category-id="{{ $categoria->id }}"
                                                    data-product-title="{{ $producto->nombre }}"
                                                    data-product-price="{{ number_format((float) $producto->precio, 2, '.', '') }}"
                                                    data-product-modifiers='@json($modificadoresProducto)'
                                                    @if($isWorkspaceModal) data-workspace-async-form @endif
                                                >
                                                    @csrf
                                                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                                                    <input type="hidden" name="cantidad" value="1">

                                                    @if ($producto->imagen_path)
                                                        <img src="{{ asset($producto->imagen_path) }}" alt="{{ $producto->nombre }}" class="h-20 w-full rounded-lg object-cover">
                                                    @else
                                                        <div class="grid h-20 w-full place-items-center rounded-lg bg-[#edf4fb]">
                                                            <span class="rounded-full bg-white px-3 py-2 text-lg font-black text-[#10264a] shadow-sm">{{ $iniciales }}</span>
                                                        </div>
                                                    @endif

                                                    <div class="mt-2 flex items-end justify-between gap-2">
                                                        <div class="min-w-0">
                                                            <div class="break-words text-sm font-black leading-tight text-[#10264a]">{{ $producto->nombre }}</div>
                                                            <div class="mt-0.5 text-xs font-black text-[#5e7397]">${{ number_format((float) $producto->precio, 2) }}</div>
                                                            @if ($modificadoresProducto->isNotEmpty())
                                                                <div class="mt-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-black uppercase text-amber-700">Opciones</div>
                                                            @endif
                                                        </div>

                                                    </div>
                                                </form>
                                            @endforeach
                                        </div>
                                    </section>
                                @endforeach
                            </section>
                        @endif
                    @endforeach

                    <div id="product-empty-state" class="hidden rounded-xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-8 text-center text-lg font-black text-[#10264a]">
                        Sin productos en esta vista
                    </div>
                </div>
                <div id="product-pagination" class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#d9e5f3] bg-[#f8fbff] px-3 py-2 text-xs font-black text-[#31527f]">
                    <span id="product-pagination-info">Productos</span>
                    <div class="flex items-center gap-2">
                        <button id="product-pagination-prev" type="button" class="h-9 rounded-lg border border-[#d9e5f3] bg-white px-3 active:scale-95">Anterior</button>
                        <span id="product-pagination-page" class="min-w-20 text-center text-[#10264a]">1 / 1</span>
                        <button id="product-pagination-next" type="button" class="h-9 rounded-lg border border-[#d9e5f3] bg-white px-3 active:scale-95">Siguiente</button>
                    </div>
                </div>
            </section>

            <aside class="{{ $isWorkspaceModal ? 'min-h-0 xl:h-full' : 'xl:sticky xl:top-3 xl:h-[calc(100vh-24px)]' }} rounded-xl border border-[#d9e5f3] bg-white p-3 text-[#10264a] shadow-[0_18px_50px_rgba(16,38,74,0.10)]">
                <header class="mb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="break-all text-xs font-black uppercase tracking-wide text-[#7b8cab]">Orden {{ $orden->folio }}</p>
                        <h2 class="mt-1 text-xl font-black">Productos nuevos</h2>
                    </div>
                    <span class="rounded-full bg-[#edf4ff] px-3 py-1 text-sm font-black text-[#154a9a]">{{ $detallesPendientes->count() }}</span>
                </header>

                <div class="{{ $isWorkspaceModal ? 'max-h-[calc(100dvh-260px)]' : 'max-h-[calc(100vh-208px)]' }} space-y-2 overflow-y-auto pr-1">
                    @forelse ($detallesPendientes as $detalle)
                        <article class="rounded-xl bg-white p-2.5 text-[#14233e] shadow-sm">
                            <div class="grid grid-cols-[1fr_auto] gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-start gap-2">
                                        <span class="rounded-full bg-[#edf4ff] px-2.5 py-1 text-xs font-black text-[#154a9a]">x{{ (int) $detalle->cantidad }}</span>
                                        <div class="min-w-0 flex-1">
                                            <div class="break-words text-base font-black leading-tight">{{ $detalle->producto->nombre }}</div>
                                            <div class="mt-0.5 text-xs font-black text-slate-500">${{ number_format((float) $detalle->precio_unitario, 2) }} c/u</div>
                                        </div>
                                    </div>
                                    @if (! empty($detalle->modificadores_resumen))
                                        <div class="mt-2 rounded-lg bg-[#f8fbff] px-3 py-2">
                                            <div class="text-[10px] font-black uppercase tracking-wide text-slate-400">Opciones</div>
                                            @foreach ($detalle->modificadores_resumen as $modificadorResumen)
                                                <div class="mt-0.5 break-words text-[12px] font-black leading-tight text-[#174a92]">
                                                    {{ $modificadorResumen['modificador'] ?? 'Opcion' }}: {{ $modificadorResumen['opcion'] ?? '' }}
                                                    @if ((float) ($modificadorResumen['precio_delta'] ?? 0) > 0)
                                                        +${{ number_format((float) $modificadorResumen['precio_delta'], 2) }}
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="text-right">
                                    <div class="text-[10px] font-black uppercase tracking-wide text-slate-400">Total</div>
                                    <div class="text-sm font-black">${{ number_format((float) $detalle->total, 2) }}</div>
                                    <form method="POST" action="{{ route('admin.mesas-control.eliminar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="mt-2" @if($isWorkspaceModal) data-workspace-async-form @endif>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="grid h-8 w-8 place-items-center rounded-lg border border-red-100 text-base font-black text-red-500 active:scale-95">
                                            x
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div class="mt-2 flex items-center gap-1.5">
                                <form method="POST" action="{{ route('admin.mesas-control.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" @if($isWorkspaceModal) data-workspace-async-form @endif>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="accion" value="decrementar">
                                    <button type="submit" class="grid h-8 w-8 place-items-center rounded-lg border border-[#d8e5f2] text-lg font-black active:scale-95">-</button>
                                </form>

                                <span class="grid h-8 min-w-10 place-items-center rounded-lg bg-[#f4f7fb] px-2 text-sm font-black">{{ (int) $detalle->cantidad }}</span>

                                <form method="POST" action="{{ route('admin.mesas-control.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" @if($isWorkspaceModal) data-workspace-async-form @endif>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="accion" value="incrementar">
                                    <button type="submit" class="grid h-8 w-8 place-items-center rounded-lg border border-[#d8e5f2] text-lg font-black active:scale-95">+</button>
                                </form>
                            </div>

                            @if ($detalle->observaciones)
                                <div class="mt-2 rounded-lg bg-[#f4f7fb] px-3 py-2 text-xs font-semibold text-slate-500">
                                    <span class="font-black uppercase tracking-wide text-slate-400">Nota:</span> {{ $detalle->observaciones }}
                                </div>
                            @endif

                            <details class="mt-2 rounded-lg border border-[#d8e5f2] bg-[#f8fbff]">
                                <summary class="cursor-pointer px-3 py-1.5 text-xs font-black text-[#174a92]">Editar</summary>
                                <form method="POST" action="{{ route('admin.mesas-control.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="grid gap-2 border-t border-[#d8e5f2] p-2" @if($isWorkspaceModal) data-workspace-async-form @endif>
                                    @csrf
                                    @method('PATCH')

                                    <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                                        Cantidad
                                        <input name="cantidad" type="number" inputmode="numeric" min="1" step="1" value="{{ (int) $detalle->cantidad }}" class="h-9 rounded-lg border border-[#d8e5f2] bg-white px-3 text-sm font-black text-[#14233e] outline-none focus:border-[#174a92]">
                                    </label>

                                    <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                                        Nota
                                        <input name="observaciones" type="text" maxlength="255" value="{{ $detalle->observaciones }}" class="h-9 rounded-lg border border-[#d8e5f2] bg-white px-3 text-xs font-semibold text-[#14233e] outline-none focus:border-[#174a92]">
                                    </label>

                                    <button type="submit" class="h-9 rounded-lg bg-[#10264a] text-xs font-black text-white active:scale-[0.98]">
                                        Guardar cambios
                                    </button>
                                </form>
                            </details>
                        </article>
                    @empty
                        <div class="grid min-h-44 place-items-center rounded-xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-5 text-center">
                            <div>
                                <div class="text-lg font-black">Sin productos nuevos</div>
                                @if ($detallesEnviados->isNotEmpty())
                                    <div class="mt-2 text-sm font-semibold text-[#52698f]">
                                        {{ $detallesEnviados->count() }} producto{{ $detallesEnviados->count() === 1 ? '' : 's' }} ya enviado{{ $detallesEnviados->count() === 1 ? '' : 's' }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="mt-3 space-y-2 border-t border-[#e5eef8] pt-3">
                    <div class="flex items-center justify-between text-xs font-bold text-[#52698f]">
                        <span>Subtotal nuevo</span>
                        <span>${{ number_format($subtotalPendiente, 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs font-bold text-[#52698f]">
                        <span>Total cuenta</span>
                        <span>${{ number_format((float) $orden->total, 2) }}</span>
                    </div>

                    <form method="POST" action="{{ route('admin.mesas-control.enviar-orden', ['current_team' => $currentTeam, 'orden' => $orden]) }}" @if($isWorkspaceModal) data-workspace-async-form data-workspace-success="Productos enviados." @endif>
                        @csrf
                        <button
                            type="submit"
                            @disabled($detallesPendientes->isEmpty())
                            class="mt-2 h-12 w-full rounded-xl bg-emerald-500 py-3 text-lg font-black text-white shadow-[0_16px_28px_rgba(34,197,94,0.26)] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-slate-500 disabled:opacity-60"
                        >
                            Confirmar envio
                        </button>
                    </form>
                </div>
            </aside>
        </main>

        <div id="modifier-modal" class="fixed inset-0 z-[90] hidden bg-[#071a35]/50 p-3 backdrop-blur-sm" data-window-modal="work">
            <div class="flex min-h-full items-center justify-center">
                <form id="modifier-modal-form" class="w-full max-w-2xl rounded-2xl bg-white p-4 text-[#14233e] shadow-[0_28px_80px_rgba(7,26,53,0.35)]" data-window-modal-panel>
                    <header class="mb-3 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-black uppercase tracking-wide text-slate-400">Opciones</div>
                            <h2 id="modifier-modal-title" class="mt-1 break-words text-2xl font-black leading-tight">Producto</h2>
                            <div id="modifier-modal-price" class="mt-1 text-sm font-black text-[#174a92]">$0.00</div>
                            <div class="mt-1 text-xs font-bold text-slate-500">Escoge primero una unidad y despues la siguiente.</div>
                        </div>
                        <x-modal-window-controls close-target="#modifier-modal-close" />
                        <button id="modifier-modal-close" type="button" class="hidden">x</button>
                    </header>

                    <div class="mb-3 grid grid-cols-[1fr_auto] items-end gap-3" data-window-modal-collapsible>
                        <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                            Cantidad
                            <input id="modifier-modal-quantity" type="number" inputmode="numeric" min="1" max="99" step="1" value="1" class="h-11 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] px-3 text-base font-black text-[#14233e] outline-none focus:border-[#174a92]">
                        </label>
                        <div class="flex gap-1">
                            <button type="button" data-modal-qty="-1" class="grid h-11 w-11 place-items-center rounded-xl border border-[#d8e5f2] text-xl font-black active:scale-95">-</button>
                            <button type="button" data-modal-qty="1" class="grid h-11 w-11 place-items-center rounded-xl border border-[#d8e5f2] text-xl font-black active:scale-95">+</button>
                        </div>
                    </div>

                    <div id="modifier-modal-options" class="max-h-[52vh] space-y-3 overflow-y-auto pr-1" data-window-modal-body data-window-modal-scroll></div>

                    <label class="mt-3 grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500" data-window-modal-collapsible>
                        Nota de esta unidad
                        <input id="modifier-modal-note" type="text" maxlength="255" placeholder="Sin nota" class="h-11 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] px-3 text-sm font-semibold text-[#14233e] outline-none focus:border-[#174a92]">
                    </label>

                    <div id="modifier-modal-error" class="mt-3 hidden rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-xs font-black text-red-700" data-window-modal-collapsible></div>

                    <div class="mt-4 grid grid-cols-3 gap-2" data-window-modal-footer>
                        <button id="modifier-modal-cancel" type="button" class="h-12 rounded-xl border border-[#d8e5f2] bg-white text-sm font-black text-[#14233e] active:scale-[0.98]">
                            Cancelar
                        </button>
                        <button id="modifier-modal-prev" type="button" class="hidden h-12 rounded-xl border border-[#d8e5f2] bg-white text-sm font-black text-[#14233e] active:scale-[0.98]">
                            Anterior
                        </button>
                        <button id="modifier-modal-submit" type="submit" class="h-12 rounded-xl bg-[#10264a] text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.22)] active:scale-[0.98]">
                            Agregar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const searchInput = document.getElementById('product-search');
            const filterOptions = Array.from(document.querySelectorAll('[data-menu-filter]'));
            const productCards = Array.from(document.querySelectorAll('[data-product-card]'));
            const productForms = Array.from(document.querySelectorAll('form[data-product-card]'));
            const categoryBlocks = Array.from(document.querySelectorAll('[data-category-block]'));
            const sectionBlocks = Array.from(document.querySelectorAll('[data-section-block]'));
            const emptyState = document.getElementById('product-empty-state');
            const productCatalog = document.getElementById('product-catalog');
            const productPagination = document.getElementById('product-pagination');
            const productPaginationInfo = document.getElementById('product-pagination-info');
            const productPaginationPage = document.getElementById('product-pagination-page');
            const productPaginationPrev = document.getElementById('product-pagination-prev');
            const productPaginationNext = document.getElementById('product-pagination-next');
            const flashToast = document.getElementById('flash-toast');
            const modifierModal = document.getElementById('modifier-modal');
            const modifierModalForm = document.getElementById('modifier-modal-form');
            const modifierModalTitle = document.getElementById('modifier-modal-title');
            const modifierModalPrice = document.getElementById('modifier-modal-price');
            const modifierModalOptions = document.getElementById('modifier-modal-options');
            const modifierModalQuantity = document.getElementById('modifier-modal-quantity');
            const modifierModalNote = document.getElementById('modifier-modal-note');
            const modifierModalError = document.getElementById('modifier-modal-error');
            const modifierModalClose = document.getElementById('modifier-modal-close');
            const modifierModalCancel = document.getElementById('modifier-modal-cancel');
            const modifierModalPrev = document.getElementById('modifier-modal-prev');
            const modifierModalSubmit = document.getElementById('modifier-modal-submit');
            const modifierQtyButtons = Array.from(document.querySelectorAll('[data-modal-qty]'));
            const stateKey = 'restaurante_demo.admin.orden.{{ $orden->id }}.catalog';
            let activeFilter = 'todo';
            let catalogPage = 1;
            const catalogPageSize = 18;
            let activeModifierForm = null;
            let activeModifierData = [];
            let activeModifierBasePrice = 0;
            let activeModifierUnitIndex = 0;
            let activeModifierUnitSelections = [];
            let activeModifierUnitNotes = [];
            let modifierAutoAdvanceTimer = null;

            function readSavedState() {
                try {
                    return JSON.parse(sessionStorage.getItem(stateKey) || '{}');
                } catch (error) {
                    return {};
                }
            }

            function saveCatalogState() {
                try {
                    sessionStorage.setItem(stateKey, JSON.stringify({
                        search: searchInput?.value || '',
                        filter: activeFilter,
                        page: catalogPage,
                        scrollTop: productCatalog?.scrollTop || 0,
                    }));
                } catch (error) {
                    return;
                }
            }

            function money(value) {
                return new Intl.NumberFormat('es-MX', {
                    style: 'currency',
                    currency: 'MXN',
                }).format(Number(value || 0));
            }

            function isVisible(card, term) {
                const matchesText = term === '' || card.dataset.productName.includes(term);
                const matchesFilter = activeFilter === 'todo'
                    || activeFilter === card.dataset.section
                    || (activeFilter.startsWith('categoria:') && card.dataset.categoryId === activeFilter.split(':')[1]);

                return matchesText && matchesFilter;
            }

            function setOptionState(option, active) {
                option.classList.toggle('bg-[#10264a]', active);
                option.classList.toggle('text-white', active);
                option.classList.toggle('text-[#10264a]', ! active);
            }

            function activateFilter(filter) {
                activeFilter = filter || 'todo';
                catalogPage = 1;

                filterOptions.forEach(function (current) {
                    setOptionState(current, current.dataset.menuFilter === activeFilter);
                });

                saveCatalogState();
                applyFilters();
            }

            function applyFilters() {
                const term = (searchInput?.value || '').trim().toLowerCase();
                const matchingCards = [];

                productCards.forEach(function (card) {
                    const visible = isVisible(card, term);

                    if (visible) {
                        matchingCards.push(card);
                    }
                });

                const totalPages = Math.max(1, Math.ceil(matchingCards.length / catalogPageSize));
                catalogPage = Math.min(Math.max(1, catalogPage), totalPages);
                const start = (catalogPage - 1) * catalogPageSize;
                const end = start + catalogPageSize;

                productCards.forEach(function (card) {
                    const index = matchingCards.indexOf(card);
                    card.classList.toggle('hidden', index < start || index >= end);
                });

                categoryBlocks.forEach(function (block) {
                    block.classList.toggle('hidden', block.querySelector('[data-product-card]:not(.hidden)') === null);
                });

                sectionBlocks.forEach(function (block) {
                    block.classList.toggle('hidden', block.querySelector('[data-product-card]:not(.hidden)') === null);
                });

                emptyState?.classList.toggle('hidden', matchingCards.length > 0);
                productPagination?.classList.toggle('hidden', matchingCards.length <= catalogPageSize);

                if (productPaginationInfo) {
                    productPaginationInfo.textContent = matchingCards.length === 0
                        ? 'Sin productos'
                        : 'Mostrando ' + (start + 1) + '-' + Math.min(end, matchingCards.length) + ' de ' + matchingCards.length;
                }

                if (productPaginationPage) {
                    productPaginationPage.textContent = catalogPage + ' / ' + totalPages;
                }

                if (productPaginationPrev) {
                    productPaginationPrev.disabled = catalogPage <= 1;
                }

                if (productPaginationNext) {
                    productPaginationNext.disabled = catalogPage >= totalPages;
                }
            }

            function parseProductModifiers(form) {
                try {
                    const modifiers = JSON.parse(form.dataset.productModifiers || '[]');

                    return Array.isArray(modifiers) ? modifiers : [];
                } catch (error) {
                    return [];
                }
            }

            function modalQuantity() {
                const quantity = Math.max(1, Math.min(99, Math.floor(Number(modifierModalQuantity?.value || 1)) || 1));

                if (modifierModalQuantity && modifierModalQuantity.value !== String(quantity)) {
                    modifierModalQuantity.value = String(quantity);
                }

                return quantity;
            }

            function optionDelta(optionId) {
                for (const modifier of activeModifierData) {
                    for (const option of modifier.opciones || []) {
                        if (String(option.id) === String(optionId)) {
                            return Number(option.precio_delta || 0);
                        }
                    }
                }

                return 0;
            }

            function resetModifierUnitSelections(quantity) {
                activeModifierUnitIndex = 0;
                activeModifierUnitSelections = Array.from({ length: quantity }, function () {
                    return {};
                });
                activeModifierUnitNotes = Array.from({ length: quantity }, function () {
                    return '';
                });
            }

            function saveCurrentUnitSelection() {
                if (! activeModifierUnitSelections[activeModifierUnitIndex]) {
                    activeModifierUnitSelections[activeModifierUnitIndex] = {};
                }

                activeModifierUnitNotes[activeModifierUnitIndex] = (modifierModalNote?.value || '').trim();

                activeModifierData.forEach(function (modifier) {
                    const selected = Array.from(modifierModalOptions?.querySelectorAll('input[name="modal_current_modifier_' + modifier.id + '"]:checked') || [])
                        .map(function (input) {
                            return input.value;
                        });

                    activeModifierUnitSelections[activeModifierUnitIndex][modifier.id] = selected;
                });
            }

            function selectedModifierDelta() {
                saveCurrentUnitSelection();

                return activeModifierUnitSelections.reduce(function (total, unitSelections) {
                    Object.values(unitSelections || {}).forEach(function (optionIds) {
                        (Array.isArray(optionIds) ? optionIds : []).forEach(function (optionId) {
                            total += optionDelta(optionId);
                        });
                    });

                    return total;
                }, 0);
            }

            function updateModifierModalPrice() {
                const quantity = modalQuantity();
                const total = (activeModifierBasePrice * quantity) + selectedModifierDelta();

                if (modifierModalPrice) {
                    modifierModalPrice.textContent = quantity + ' unidad' + (quantity === 1 ? '' : 'es') + ' - Base ' + money(activeModifierBasePrice) + ' c/u - Total ' + money(total);
                }
            }

            function updateModifierSubmitLabel() {
                if (! modifierModalSubmit) {
                    return;
                }

                const quantity = modalQuantity();
                const isLastUnit = activeModifierUnitIndex >= quantity - 1;
                modifierModalSubmit.textContent = isLastUnit ? 'Agregar' : 'Siguiente';
                modifierModalSubmit.classList.remove('hidden');
                modifierModalPrev?.classList.toggle('hidden', activeModifierUnitIndex <= 0);
            }

            function showModifierError(message) {
                if (! modifierModalError) {
                    return;
                }

                modifierModalError.textContent = message;
                modifierModalError.classList.remove('hidden');
            }

            function clearModifierError() {
                if (! modifierModalError) {
                    return;
                }

                modifierModalError.textContent = '';
                modifierModalError.classList.add('hidden');
            }

            const escapeModifierText = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            function renderModifierOptions(modifiers) {
                if (! modifierModalOptions) {
                    return;
                }

                modifierModalOptions.innerHTML = '';
                const quantity = modalQuantity();
                activeModifierUnitIndex = Math.min(activeModifierUnitIndex, quantity - 1);
                const unitIndex = activeModifierUnitIndex;
                const unitSelections = activeModifierUnitSelections[unitIndex] || {};
                if (modifierModalNote) {
                    modifierModalNote.value = activeModifierUnitNotes[unitIndex] || '';
                    modifierModalNote.placeholder = 'Nota solo para unidad ' + (unitIndex + 1);
                }
                const unitSection = document.createElement('section');
                unitSection.className = 'rounded-2xl border border-[#d8e5f2] bg-white p-3 shadow-sm';

                const unitTitle = document.createElement('div');
                unitTitle.className = 'mb-3 flex items-center justify-between gap-2';
                unitTitle.innerHTML = '<div class="text-base font-black text-[#14233e]">Unidad ' + (unitIndex + 1) + ' de ' + quantity + '</div><div class="rounded-full bg-[#edf4fb] px-2 py-1 text-[11px] font-black uppercase text-[#174a92]">' + (unitIndex < quantity - 1 ? 'Despues sigue unidad ' + (unitIndex + 2) : 'Ultima unidad') + '</div>';
                unitSection.appendChild(unitTitle);

                modifiers.forEach(function (modifier) {
                    const section = document.createElement('section');
                    section.className = 'mb-3 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] p-3 last:mb-0';

                    const title = document.createElement('div');
                    title.className = 'mb-2 flex items-center justify-between gap-2 text-sm font-black text-[#14233e]';
                    title.innerHTML = '<span>' + escapeModifierText(modifier.nombre) + '</span>' + (modifier.obligatorio ? '<span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] uppercase text-red-700">Obligatorio</span>' : '');
                    section.appendChild(title);

                    const options = document.createElement('div');
                    options.className = 'grid gap-2 sm:grid-cols-2';
                    const inputType = modifier.tipo === 'MULTIPLE' ? 'checkbox' : 'radio';
                    const inputName = 'modal_current_modifier_' + modifier.id;
                    const selectedValues = (unitSelections[modifier.id] || []).map(String);

                    (modifier.opciones || []).forEach(function (option) {
                        const label = document.createElement('label');
                        label.className = 'flex min-h-11 items-center justify-between gap-2 rounded-xl border border-[#d8e5f2] bg-white px-3 py-2 text-sm font-black text-[#14233e] active:scale-[0.99]';

                        const left = document.createElement('span');
                        left.className = 'flex min-w-0 items-center gap-2';

                        const input = document.createElement('input');
                        input.type = inputType;
                        input.name = inputName;
                        input.value = option.id;
                        input.dataset.unitIndex = unitIndex;
                        input.dataset.modifierId = modifier.id;
                        input.dataset.priceDelta = option.precio_delta || 0;
                        input.checked = selectedValues.includes(String(option.id));
                        input.className = 'h-4 w-4 accent-[#071a35]';
                        input.addEventListener('change', function () {
                            saveCurrentUnitSelection();
                            clearModifierError();
                            updateModifierModalPrice();
                            autoAdvanceModifierUnit();
                        });

                        const name = document.createElement('span');
                        name.className = 'min-w-0 break-words leading-tight';
                        name.textContent = option.nombre;

                        left.appendChild(input);
                        left.appendChild(name);

                        const delta = document.createElement('span');
                        delta.className = 'shrink-0 text-xs text-[#174a92]';
                        delta.textContent = Number(option.precio_delta || 0) > 0 ? '+' + money(option.precio_delta) : '';

                        label.appendChild(left);
                        label.appendChild(delta);
                        options.appendChild(label);
                    });

                    section.appendChild(options);
                    unitSection.appendChild(section);
                });

                modifierModalOptions.appendChild(unitSection);
                updateModifierSubmitLabel();
            }

            function openModifierModal(form, modifiers) {
                activeModifierForm = form;
                activeModifierData = modifiers;
                activeModifierBasePrice = Number(form.dataset.productPrice || 0);

                if (modifierModalTitle) {
                    modifierModalTitle.textContent = form.dataset.productTitle || 'Producto';
                }

                if (modifierModalQuantity) {
                    modifierModalQuantity.value = form.querySelector('input[name="cantidad"]')?.value || 1;
                }

                resetModifierUnitSelections(modalQuantity());

                clearModifierError();
                renderModifierOptions(modifiers);
                updateModifierModalPrice();
                modifierModal?.classList.remove('hidden');
            }

            function closeModifierModal() {
                window.clearTimeout(modifierAutoAdvanceTimer);
                modifierModal?.classList.add('hidden');
                activeModifierForm = null;
                activeModifierData = [];
                activeModifierBasePrice = 0;
                activeModifierUnitIndex = 0;
                activeModifierUnitSelections = [];
                activeModifierUnitNotes = [];
            }

            function appendDynamicInput(form, name, value) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                input.dataset.dynamicInput = 'true';
                form.appendChild(input);
            }

            function currentModifierUnitIsValid(showErrors) {
                saveCurrentUnitSelection();

                for (const modifier of activeModifierData) {
                    const selected = activeModifierUnitSelections[activeModifierUnitIndex]?.[modifier.id] || [];
                    const min = Math.max(1, Number(modifier.min || 0));

                    if (modifier.obligatorio && selected.length < min) {
                        if (showErrors) {
                            showModifierError('Escoge la opcion de la unidad ' + (activeModifierUnitIndex + 1) + ': ' + modifier.nombre + '.');
                        }

                        return false;
                    }

                    if (modifier.max && selected.length > Number(modifier.max)) {
                        if (showErrors) {
                            showModifierError('Unidad ' + (activeModifierUnitIndex + 1) + ': ' + modifier.nombre + ' permite maximo ' + modifier.max + ' opciones.');
                        }

                        return false;
                    }
                }

                return true;
            }

            function autoAdvanceModifierUnit() {
                window.clearTimeout(modifierAutoAdvanceTimer);

                modifierAutoAdvanceTimer = window.setTimeout(function () {
                    if (! activeModifierForm || activeModifierUnitIndex >= modalQuantity() - 1) {
                        updateModifierSubmitLabel();

                        return;
                    }

                    if (! currentModifierUnitIsValid(false)) {
                        updateModifierSubmitLabel();

                        return;
                    }

                    activeModifierUnitIndex += 1;
                    clearModifierError();
                    renderModifierOptions(activeModifierData);
                    updateModifierModalPrice();
                    modifierModalOptions?.scrollTo({ top: 0, behavior: 'smooth' });
                }, 220);
            }

            function advanceModifierUnit() {
                window.clearTimeout(modifierAutoAdvanceTimer);

                if (! currentModifierUnitIsValid(true)) {
                    return;
                }

                if (activeModifierUnitIndex >= modalQuantity() - 1) {
                    updateModifierSubmitLabel();

                    return;
                }

                activeModifierUnitIndex += 1;
                clearModifierError();
                renderModifierOptions(activeModifierData);
                updateModifierModalPrice();
                modifierModalOptions?.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function allModifierUnitsAreValid(quantity) {
                saveCurrentUnitSelection();

                for (let unitIndex = 0; unitIndex < quantity; unitIndex += 1) {
                    const unitSelections = activeModifierUnitSelections[unitIndex] || {};

                    for (const modifier of activeModifierData) {
                        const selected = unitSelections[modifier.id] || [];
                        const min = Math.max(1, Number(modifier.min || 0));

                        if (modifier.obligatorio && selected.length < min) {
                            activeModifierUnitIndex = unitIndex;
                            renderModifierOptions(activeModifierData);
                            showModifierError('Escoge la opcion de la unidad ' + (unitIndex + 1) + ': ' + modifier.nombre + '.');

                            return false;
                        }

                        if (modifier.max && selected.length > Number(modifier.max)) {
                            activeModifierUnitIndex = unitIndex;
                            renderModifierOptions(activeModifierData);
                            showModifierError('Unidad ' + (unitIndex + 1) + ': ' + modifier.nombre + ' permite maximo ' + modifier.max + ' opciones.');

                            return false;
                        }
                    }
                }

                return true;
            }

            function previousModifierUnit() {
                if (activeModifierUnitIndex <= 0) {
                    return;
                }

                saveCurrentUnitSelection();
                activeModifierUnitIndex -= 1;
                clearModifierError();
                renderModifierOptions(activeModifierData);
                updateModifierModalPrice();
                modifierModalOptions?.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function submitModifierSelection() {
                if (! activeModifierForm) {
                    return;
                }

                const quantity = modalQuantity();

                if (! currentModifierUnitIsValid(true)) {
                    return;
                }

                if (activeModifierUnitIndex < quantity - 1) {
                    advanceModifierUnit();

                    return;
                }

                if (! allModifierUnitsAreValid(quantity)) {
                    return;
                }

                activeModifierForm.querySelectorAll('[data-dynamic-input]').forEach(function (input) {
                    input.remove();
                });

                const quantityInput = activeModifierForm.querySelector('input[name="cantidad"]');

                if (quantityInput) {
                    quantityInput.value = String(quantity);
                }

                for (let unitIndex = 0; unitIndex < quantity; unitIndex += 1) {
                    const unitSelections = activeModifierUnitSelections[unitIndex] || {};
                    const note = (activeModifierUnitNotes[unitIndex] || '').trim();

                    appendDynamicInput(activeModifierForm, 'modificadores_unidades[' + unitIndex + '][__present]', '1');

                    if (note !== '') {
                        appendDynamicInput(activeModifierForm, 'observaciones_unidades[' + unitIndex + ']', note);
                    }

                    activeModifierData.forEach(function (modifier) {
                        (unitSelections[modifier.id] || []).forEach(function (optionId) {
                            appendDynamicInput(activeModifierForm, 'modificadores_unidades[' + unitIndex + '][' + modifier.id + '][]', optionId);
                        });
                    });
                }

                saveCatalogState();
                activeModifierForm.dataset.modifiersReady = '1';
                activeModifierForm.requestSubmit();
            }

            filterOptions.forEach(function (option) {
                option.addEventListener('click', function () {
                    activateFilter(option.dataset.menuFilter);
                });
            });

            searchInput?.addEventListener('input', function () {
                catalogPage = 1;
                saveCatalogState();
                applyFilters();
            });

            productPaginationPrev?.addEventListener('click', function () {
                catalogPage = Math.max(1, catalogPage - 1);
                saveCatalogState();
                applyFilters();
                productCatalog?.scrollTo({ top: 0, behavior: 'smooth' });
            });

            productPaginationNext?.addEventListener('click', function () {
                catalogPage += 1;
                saveCatalogState();
                applyFilters();
                productCatalog?.scrollTo({ top: 0, behavior: 'smooth' });
            });

            productCatalog?.addEventListener('scroll', saveCatalogState, { passive: true });

            productForms.forEach(function (form) {
                form.addEventListener('click', function (event) {
                    if (event.target.closest('button, a, input, textarea, select, label')) {
                        return;
                    }

                    form.requestSubmit();
                });

                form.addEventListener('submit', function (event) {
                    if (form.dataset.modifiersReady === '1') {
                        delete form.dataset.modifiersReady;

                        return;
                    }

                    const modifiers = parseProductModifiers(form);

                    saveCatalogState();

                    if (modifiers.length === 0) {
                        return;
                    }

                    event.preventDefault();
                    openModifierModal(form, modifiers);
                });
            });

            modifierModalForm?.addEventListener('submit', function (event) {
                event.preventDefault();
                submitModifierSelection();
            });

            modifierModalClose?.addEventListener('click', closeModifierModal);
            modifierModalCancel?.addEventListener('click', closeModifierModal);
            modifierModalPrev?.addEventListener('click', previousModifierUnit);
            modifierModal?.addEventListener('click', function (event) {
                if (event.target === modifierModal) {
                    closeModifierModal();
                }
            });

            modifierModalQuantity?.addEventListener('change', function () {
                const previousQuantity = activeModifierUnitSelections.length || 1;
                const quantity = modalQuantity();

                if (quantity !== previousQuantity) {
                    resetModifierUnitSelections(quantity);
                    renderModifierOptions(activeModifierData);
                }

                updateModifierModalPrice();
            });

            modifierQtyButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    const delta = Number(button.dataset.modalQty || 0);
                    const nextQuantity = Math.max(1, Math.min(99, modalQuantity() + delta));

                    if (modifierModalQuantity) {
                        modifierModalQuantity.value = String(nextQuantity);
                        modifierModalQuantity.dispatchEvent(new Event('change'));
                    }
                });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && ! modifierModal?.classList.contains('hidden')) {
                    closeModifierModal();
                }
            });

            const savedState = readSavedState();

            if (searchInput && savedState.search) {
                searchInput.value = savedState.search;
            }

            activateFilter(savedState.filter || 'todo');

            if (Number.isFinite(Number(savedState.page))) {
                catalogPage = Math.max(1, Number(savedState.page));
                applyFilters();
            }

            if (productCatalog && Number.isFinite(Number(savedState.scrollTop))) {
                requestAnimationFrame(function () {
                    productCatalog.scrollTop = Number(savedState.scrollTop || 0);
                });
            }

            if (flashToast) {
                setTimeout(function () {
                    flashToast.classList.add('hidden');
                }, 2400);
            }
        })();
    </script>
@unless ($isWorkspaceModal)
</x-layouts::app>
@endunless
