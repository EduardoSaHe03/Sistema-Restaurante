@extends('layouts.tablet', [
    'title' => 'Servicio rapido',
    'htmlClass' => '',
    'showHeader' => false,
    'bodyClass' => 'min-h-screen bg-[#edf4fb] text-[#13213a] antialiased',
    'mainClass' => 'min-h-screen px-3 py-4 md:px-5',
    'adminShell' => $adminShell ?? false,
])

@section('content')
    @php
        $currentTeam = request()->route('current_team');
        $isAdminShell = $adminShell ?? false;
        $quickServiceCreateRoute = $isAdminShell ? 'admin.servicio-rapido.crear' : 'mesero.servicio-rapido.crear';
        $quickServiceOrderRoute = $isAdminShell ? 'admin.servicio-rapido.orden' : 'mesero.servicio-rapido.orden';
        $quickServicePayRoute = $isAdminShell ? 'admin.servicio-rapido.cobrar-imprimir' : 'mesero.servicio-rapido.cobrar-imprimir';
        $quickServiceCancelRoute = $isAdminShell ? 'admin.servicio-rapido.cancelar' : 'mesero.servicio-rapido.cancelar';
        $detallesPendientes = $orden?->detalles?->where('estado', 'PENDIENTE')->values() ?? collect();
        $detallesActivos = $orden?->detalles?->where('estado', '!=', 'CANCELADO')->values() ?? collect();
        $metodosPagoRapido = $metodosPago
            ->filter(fn ($metodo) => in_array(strtoupper((string) $metodo->codigo), ['EFECTIVO', 'TARJETA', 'TRANSFERENCIA'], true))
            ->values();
        $metodoPagoInicial = $metodosPagoRapido->firstWhere('codigo', 'EFECTIVO') ?? $metodosPagoRapido->first();
        $puedeCobrarRapido = $orden
            && $detallesActivos->isNotEmpty()
            && ! in_array($orden->estado, ['PAGADA', 'CANCELADA'], true);
        $puedeCancelarRapido = $orden && ! in_array($orden->estado, ['PAGADA', 'CANCELADA'], true);
    @endphp

    <section class="mx-auto grid min-h-[calc(100vh-32px)] max-w-[1500px] gap-4 xl:grid-cols-[330px_1fr]">
        <aside class="rounded-[18px] border border-white/80 bg-white p-4 shadow-[0_22px_70px_rgba(37,72,108,0.16)]">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-black uppercase tracking-wide text-[#1d4f9a]">Mostrador</p>
                    <h1 class="text-3xl font-black text-[#14233e]">Servicio rapido</h1>
                    <p class="mt-1 text-sm font-bold text-slate-500">Pedidos para llevar sin ocupar mesa.</p>
                </div>
                <a href="{{ $isAdminShell ? route('admin.index', ['current_team' => $currentTeam]) : route('mesero.index', ['current_team' => $currentTeam]) }}" class="rounded-xl border border-[#d8e5f2] bg-white px-3 py-2 text-xs font-black text-[#14233e] active:scale-95">
                    {{ $isAdminShell ? 'Admin' : 'Mesas' }}
                </a>
            </div>

            @if (session('status'))
                <div class="mb-3 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-black text-emerald-700">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error') || $errors->any())
                <div class="mb-3 rounded-2xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-black text-red-700">
                    {{ session('error') ?? $errors->first() }}
                </div>
            @endif

            @if (! $cajaAbierta)
                <div class="mb-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-black text-amber-800">
                    Caja cerrada. No se pueden crear ni modificar pedidos rapidos.
                </div>
            @endif

            <form method="POST" action="{{ route($quickServiceCreateRoute, ['current_team' => $currentTeam]) }}" class="rounded-2xl border border-[#d8e5f2] bg-[#f8fbff] p-3">
                @csrf
                <div class="text-sm font-black text-[#14233e]">Nuevo pedido para llevar</div>
                <label class="mt-3 grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                    Cliente
                    <input name="cliente_nombre" type="text" maxlength="120" placeholder="Cliente mostrador" class="h-11 rounded-xl border border-[#d8e5f2] bg-white px-3 text-sm font-bold outline-none focus:border-[#174a92]">
                </label>
                <label class="mt-2 grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                    Telefono
                    <input name="cliente_telefono" type="text" maxlength="30" placeholder="Opcional" class="h-11 rounded-xl border border-[#d8e5f2] bg-white px-3 text-sm font-bold outline-none focus:border-[#174a92]">
                </label>
                <button type="submit" @disabled(! $cajaAbierta) class="mt-3 h-12 w-full rounded-xl bg-[#071a35] text-sm font-black text-white shadow-[0_14px_28px_rgba(7,26,53,0.22)] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-slate-400">
                    Crear pedido
                </button>
            </form>

            <div class="mt-4 space-y-2">
                <div class="text-xs font-black uppercase tracking-wide text-slate-400">Pedidos abiertos</div>
                @forelse ($ordenes as $item)
                    <a href="{{ route($quickServiceOrderRoute, ['current_team' => $currentTeam, 'orden' => $item]) }}" class="block rounded-2xl border p-3 shadow-sm transition active:scale-[0.98] {{ $orden?->id === $item->id ? 'border-[#174a92] bg-[#eef4fb] ring-2 ring-[#174a92]/15' : 'border-[#d8e5f2] bg-white' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="break-words text-sm font-black leading-tight text-[#14233e]">{{ $item->cliente_nombre ?: 'Cliente mostrador' }}</div>
                                <div class="mt-1 break-all text-xs font-bold leading-tight text-slate-500">{{ $item->folio }}</div>
                            </div>
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-black uppercase text-emerald-700">{{ str_replace('_', ' ', $item->estado) }}</span>
                        </div>
                        <div class="mt-2 text-lg font-black text-[#14233e]">${{ number_format((float) $item->total, 2) }}</div>
                    </a>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-5 text-center text-sm font-bold text-slate-500">
                        Sin pedidos rapidos abiertos.
                    </div>
                @endforelse
            </div>
        </aside>

        <main class="rounded-[18px] border border-white/80 bg-white p-4 shadow-[0_22px_70px_rgba(37,72,108,0.16)]">
            @if ($orden)
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wide text-[#1d4f9a]">Pedido {{ $orden->folio }}</p>
                        <h2 class="text-3xl font-black text-[#14233e]">{{ $orden->cliente_nombre ?: 'Cliente mostrador' }}</h2>
                        <p class="mt-1 text-sm font-bold text-slate-500">{{ $orden->cliente_telefono ?: 'Sin telefono' }} - {{ str_replace('_', ' ', $orden->estado) }}</p>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <span class="rounded-2xl bg-[#eef4fb] px-4 py-3 text-2xl font-black text-[#14233e]">${{ number_format((float) $orden->total, 2) }}</span>

                        <button
                            id="quick-summary-toggle"
                            type="button"
                            class="h-12 rounded-xl border border-[#d8e5f2] bg-white px-4 text-sm font-black text-[#174a92] shadow-sm active:scale-[0.98]"
                        >
                            Resumen pedido
                        </button>

                        <button
                            type="button"
                            data-quick-pay-open
                            @disabled(! $cajaAbierta || ! $puedeCobrarRapido || ! $metodoPagoInicial)
                            class="h-12 rounded-xl bg-emerald-500 px-5 text-sm font-black text-white shadow-[0_14px_28px_rgba(34,197,94,0.24)] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-slate-400"
                        >
                            Cobrar e imprimir
                        </button>

                        @if ($puedeCancelarRapido)
                            <form method="POST" action="{{ route($quickServiceCancelRoute, ['current_team' => $currentTeam, 'orden' => $orden]) }}" class="grid min-w-[270px] gap-2 sm:grid-cols-[1fr_auto]">
                                @csrf
                                <input
                                    name="motivo_cancelacion"
                                    required
                                    maxlength="255"
                                    placeholder="Motivo de cancelacion"
                                    class="h-12 rounded-xl border border-red-100 bg-red-50 px-3 text-sm font-black text-red-700 outline-none placeholder:text-red-300 focus:border-red-400"
                                >
                                <button type="submit" class="h-12 rounded-xl border border-red-200 bg-white px-4 text-sm font-black text-red-600 active:scale-[0.98]">
                                    Cancelar
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="mb-4 grid gap-2 rounded-2xl border border-[#d8e5f2] bg-[#f8fbff] p-3 sm:grid-cols-[1fr_auto]">
                    <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-slate-500">
                        Buscar producto
                        <input
                            id="quick-service-search"
                            type="search"
                            autocomplete="off"
                            placeholder="Nombre, categoria, estacion o precio"
                            class="h-12 rounded-xl border border-[#d8e5f2] bg-white px-4 text-sm font-bold text-[#14233e] outline-none focus:border-[#174a92] focus:ring-4 focus:ring-[#174a92]/10"
                        >
                    </label>
                    <button
                        id="quick-service-clear"
                        type="button"
                        class="h-12 self-end rounded-xl border border-[#d8e5f2] bg-white px-4 text-sm font-black text-[#174a92] active:scale-[0.98]"
                    >
                        Limpiar
                    </button>
                </div>

                <div id="quick-service-empty" class="mb-4 hidden rounded-2xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-6 text-center text-sm font-black text-slate-500">
                    No encontre productos con esa busqueda.
                </div>

                <div id="quick-product-catalog" class="max-h-[calc(100vh-308px)] space-y-5 overflow-y-auto pr-1">
                    @foreach ($categorias as $categoria)
                        @if ($categoria->productos->isNotEmpty())
                            <section data-category-block>
                                <h3 class="mb-2 text-lg font-black text-[#14233e]">{{ $categoria->nombre }}</h3>
                                <div class="grid gap-2 sm:grid-cols-2">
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
                                            action="{{ route('mesero.agregar-producto', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                                            class="cursor-pointer rounded-2xl border border-[#d8e5f2] bg-[#fbfdff] p-2 shadow-sm active:scale-[0.99]"
                                            data-product-card
                                            data-product-search="{{ strtolower($producto->nombre.' '.$categoria->nombre.' '.($producto->estacionPreparacion->nombre ?? '').' '.number_format((float) $producto->precio, 2, '.', '')) }}"
                                            data-product-title="{{ $producto->nombre }}"
                                            data-product-price="{{ number_format((float) $producto->precio, 2, '.', '') }}"
                                            data-product-modifiers='@json($modificadoresProducto)'
                                            data-product-locked="{{ ! $cajaAbierta || $orden->estado === 'CUENTA_SOLICITADA' ? '1' : '0' }}"
                                        >
                                            @csrf
                                            <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                                            <input type="hidden" name="cantidad" value="1">

                                            @if ($producto->imagen_path)
                                                <img src="{{ asset($producto->imagen_path) }}" alt="{{ $producto->nombre }}" loading="lazy" decoding="async" class="h-20 w-full rounded-xl object-cover">
                                            @else
                                                <div class="grid h-20 w-full place-items-center rounded-xl bg-[#edf4fb]">
                                                    <span class="rounded-full bg-white px-4 py-3 text-2xl font-black text-[#14233e] shadow-sm">{{ $iniciales }}</span>
                                                </div>
                                            @endif

                                            <div class="mt-2 flex items-end justify-between gap-3">
                                                <div class="min-w-0">
                                                    <div class="break-words text-sm font-black leading-tight text-[#14233e]">{{ $producto->nombre }}</div>
                                                    <div class="mt-1 text-sm font-black text-[#174a92]">${{ number_format((float) $producto->precio, 2) }}</div>
                                                    @if ($modificadoresProducto->isNotEmpty())
                                                        <div class="mt-1 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-black uppercase text-amber-700">Con opciones</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </form>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    @endforeach
                </div>
                <div id="quick-product-pagination" class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] px-3 py-2 text-xs font-black text-[#31527f]">
                    <span id="quick-product-pagination-info">Productos</span>
                    <div class="flex items-center gap-2">
                        <button id="quick-product-pagination-prev" type="button" class="h-9 rounded-lg border border-[#d8e5f2] bg-white px-3 active:scale-95">Anterior</button>
                        <span id="quick-product-pagination-page" class="min-w-20 text-center text-[#10264a]">1 / 1</span>
                        <button id="quick-product-pagination-next" type="button" class="h-9 rounded-lg border border-[#d8e5f2] bg-white px-3 active:scale-95">Siguiente</button>
                    </div>
                </div>
            @else
                <div class="grid min-h-[calc(100vh-80px)] place-items-center rounded-2xl border border-dashed border-[#cbd9e8] bg-[#f8fbff] p-8 text-center">
                    <div>
                        <div class="text-3xl font-black text-[#14233e]">Crea un pedido rapido</div>
                        <p class="mt-2 text-sm font-bold text-slate-500">Los pedidos para llevar se preparan sin ocupar mesa.</p>
                    </div>
                </div>
            @endif
        </main>

        <aside id="quick-summary-panel" class="fixed right-4 top-4 z-[80] hidden max-h-[calc(100vh-2rem)] w-[min(92vw,430px)] overflow-y-auto rounded-[18px] border border-white/80 bg-[#071a35] p-4 text-white shadow-[0_28px_80px_rgba(7,26,53,0.35)]">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-black uppercase tracking-wide text-white/50">Resumen</p>
                    <h2 class="text-2xl font-black">Pedido</h2>
                </div>
                <div class="flex items-center gap-2">
                    @if ($orden)
                        <span class="rounded-xl bg-white/10 px-3 py-2 text-sm font-black">{{ $detallesActivos->count() }}</span>
                    @endif
                    <button id="quick-summary-close" type="button" class="grid h-10 w-10 place-items-center rounded-xl border border-white/15 text-xl font-black text-white active:scale-95">
                        x
                    </button>
                </div>
            </div>

            @if ($orden)
                <div class="max-h-[calc(100vh-330px)] space-y-2 overflow-y-auto pr-1">
                    @forelse ($detallesActivos as $detalle)
                        <article class="rounded-2xl bg-white p-3 text-[#14233e]">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-start gap-2">
                                        <span class="rounded-full bg-[#edf4fb] px-2.5 py-1 text-xs font-black text-[#174a92]">x{{ (int) $detalle->cantidad }}</span>
                                        <div class="min-w-0 flex-1">
                                            <div class="break-words text-base font-black leading-tight">{{ $detalle->producto?->nombre ?? 'Producto' }}</div>
                                            <div class="mt-0.5 text-xs font-bold text-slate-500">${{ number_format((float) $detalle->precio_unitario, 2) }} c/u</div>
                                        </div>
                                    </div>
                                    <div class="mt-1 text-xs font-black uppercase {{ $detalle->estado === 'PENDIENTE' ? 'text-amber-700' : 'text-emerald-700' }}">{{ $detalle->estado }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-[10px] font-black uppercase tracking-wide text-slate-400">Total</div>
                                    <div class="text-sm font-black">${{ number_format((float) $detalle->total, 2) }}</div>
                                </div>
                            </div>

                            @if (! empty($detalle->modificadores_resumen))
                                <div class="mt-2 rounded-xl bg-[#f8fbff] px-3 py-2">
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

                            @if ($detalle->estado === 'PENDIENTE')
                                <div class="mt-3 flex items-center gap-2">
                                    <form method="POST" action="{{ route('mesero.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="decrementar">
                                        <button class="grid h-9 w-9 place-items-center rounded-lg border border-[#d8e5f2] text-lg font-black">-</button>
                                    </form>
                                    <span class="grid h-9 min-w-10 place-items-center rounded-lg bg-[#f4f7fb] px-2 text-sm font-black">{{ (int) $detalle->cantidad }}</span>
                                    <form method="POST" action="{{ route('mesero.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="incrementar">
                                        <button class="grid h-9 w-9 place-items-center rounded-lg border border-[#d8e5f2] text-lg font-black">+</button>
                                    </form>
                                    <form method="POST" action="{{ route('mesero.eliminar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="ml-auto">
                                        @csrf
                                        @method('DELETE')
                                        <button class="grid h-9 w-9 place-items-center rounded-lg border border-red-100 text-lg font-black text-red-600">x</button>
                                    </form>
                                </div>
                                <form method="POST" action="{{ route('mesero.actualizar-detalle', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="mt-3 grid gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label class="grid gap-1 text-[11px] font-black uppercase tracking-wide text-slate-500">
                                        Nota de cocina/barra
                                        <input
                                            name="observaciones"
                                            maxlength="255"
                                            value="{{ $detalle->observaciones }}"
                                            placeholder="Ej. sin cebolla, bien dorado, poca salsa"
                                            class="h-10 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] px-3 text-sm font-bold text-[#14233e] outline-none focus:border-[#174a92]"
                                        >
                                    </label>
                                    <button type="submit" class="h-10 rounded-xl border border-[#d8e5f2] bg-white text-xs font-black text-[#174a92] active:scale-[0.98]">
                                        Guardar nota
                                    </button>
                                </form>
                            @elseif ($detalle->observaciones)
                                <div class="mt-3 rounded-xl bg-[#f8fbff] px-3 py-2 text-xs font-bold text-slate-500">
                                    <span class="font-black uppercase tracking-wide text-slate-400">Nota:</span> {{ $detalle->observaciones }}
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="grid min-h-40 place-items-center rounded-2xl border border-dashed border-white/20 bg-white/5 p-5 text-center text-sm font-bold text-white/60">
                            Sin productos.
                        </div>
                    @endforelse
                </div>

                <div class="mt-4 space-y-3 border-t border-white/10 pt-4">
                    <div class="flex items-center justify-between text-sm font-bold text-white/65">
                        <span>Total</span>
                        <span>${{ number_format((float) $orden->total, 2) }}</span>
                    </div>

                    <button
                        type="button"
                        data-quick-pay-open
                        @disabled(! $cajaAbierta || ! $puedeCobrarRapido || ! $metodoPagoInicial)
                        class="h-12 w-full rounded-xl bg-emerald-500 text-sm font-black text-white shadow-[0_14px_28px_rgba(34,197,94,0.24)] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-white/10 disabled:text-white/45"
                    >
                        Cobrar e imprimir
                    </button>

                    @if ($puedeCancelarRapido)
                        <form method="POST" action="{{ route($quickServiceCancelRoute, ['current_team' => $currentTeam, 'orden' => $orden]) }}" class="grid gap-2">
                            @csrf
                            <input
                                name="motivo_cancelacion"
                                required
                                maxlength="255"
                                placeholder="Motivo de cancelacion"
                                class="h-11 rounded-xl border border-white/10 bg-white/10 px-3 text-sm font-black text-white outline-none placeholder:text-white/45 focus:border-white/35"
                            >
                            <button type="submit" class="h-11 rounded-xl border border-red-300/30 bg-red-500 text-sm font-black text-white active:scale-[0.98]">
                                Cancelar pedido
                            </button>
                        </form>
                    @endif
                </div>
            @else
                <div class="rounded-2xl border border-dashed border-white/20 bg-white/5 p-5 text-center text-sm font-bold text-white/60">
                    Selecciona o crea un pedido.
                </div>
            @endif
        </aside>
    </section>

    <div id="modifier-modal" class="fixed inset-0 z-[90] hidden bg-[#071a35]/50 p-3 backdrop-blur-sm" data-window-modal="work">
        <div class="flex min-h-full items-center justify-center">
            <form id="modifier-modal-form" class="w-full max-w-2xl rounded-2xl bg-white p-4 text-[#14233e] shadow-[0_28px_80px_rgba(7,26,53,0.35)]" data-window-modal-panel>
                <header class="mb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-black uppercase tracking-wide text-slate-400">Opciones</div>
                        <h2 id="modifier-modal-title" class="mt-1 break-words text-2xl font-black leading-tight">Producto</h2>
                        <div id="modifier-modal-price" class="mt-1 text-sm font-black text-[#174a92]">$0.00</div>
                        <div class="mt-1 text-xs font-bold text-slate-500">Escoge las opciones por unidad antes de agregar.</div>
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
                    <button id="modifier-modal-submit" type="submit" class="h-12 rounded-xl bg-[#071a35] text-sm font-black text-white shadow-[0_14px_28px_rgba(7,26,53,0.22)] active:scale-[0.98]">
                        Agregar
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($orden)
        @php
            $totalRapidoPesos = (int) ceil((float) $orden->total);
        @endphp

        <div
            id="quick-pay-modal"
            class="fixed inset-0 z-[95] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm"
            data-total="{{ $totalRapidoPesos }}"
            data-total-label="{{ number_format((float) $orden->total, 2, '.', '') }}"
        >
            <div class="flex min-h-full items-center justify-center">
                <form
                    id="quick-pay-form"
                    method="POST"
                    action="{{ route($quickServicePayRoute, ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                    class="w-full max-w-xl overflow-hidden rounded-[22px] bg-white text-[#14233e] shadow-[0_32px_90px_rgba(7,26,53,0.38)]"
                >
                    @csrf

                    <header class="border-b border-[#e5eef8] bg-[#f8fbff] p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-black uppercase tracking-wide text-[#1d4f9a]">Cobro servicio rapido</p>
                                <h2 class="mt-1 text-2xl font-black">Confirmar pago</h2>
                                <p class="mt-1 text-xs font-bold text-slate-500">Primero registra el pago; despues se imprimira el ticket.</p>
                            </div>
                            <button id="quick-pay-close" type="button" class="grid h-10 w-10 place-items-center rounded-xl border border-[#d8e5f2] text-xl font-black active:scale-95">x</button>
                        </div>
                    </header>

                    <div class="space-y-4 p-4">
                        <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-2xl bg-[#eef4fb] p-4">
                            <div>
                                <div class="text-xs font-black uppercase text-[#52698f]">Total a cobrar</div>
                                <div class="mt-1 text-sm font-bold text-[#52698f]">{{ $orden->folio }}</div>
                            </div>
                            <div class="text-right text-4xl font-black text-[#154a9a]">${{ number_format((float) $orden->total, 2) }}</div>
                        </div>

                        <div class="grid gap-2">
                            <div class="text-xs font-black uppercase tracking-wide text-[#52698f]">Metodo de pago</div>
                            <div class="grid gap-2 sm:grid-cols-3">
                                @forelse ($metodosPagoRapido as $metodo)
                                    @php
                                        $codigoMetodo = strtoupper((string) $metodo->codigo);
                                        $esInicial = $metodoPagoInicial && (int) $metodoPagoInicial->id === (int) $metodo->id;
                                    @endphp

                                    <label
                                        class="quick-pay-method-card cursor-pointer rounded-2xl border border-[#d8e5f2] bg-white px-3 py-3 text-center text-sm font-black text-[#174a92] shadow-sm transition active:scale-[0.98]"
                                        data-quick-pay-method-card
                                        data-method-code="{{ $codigoMetodo }}"
                                        data-requires-reference="{{ $metodo->requiere_referencia ? '1' : '0' }}"
                                    >
                                        <input
                                            type="radio"
                                            name="metodo_pago_id"
                                            value="{{ $metodo->id }}"
                                            class="sr-only"
                                            @checked($esInicial)
                                        >
                                        {{ $metodo->nombre }}
                                    </label>
                                @empty
                                    <div class="rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-black text-red-700 sm:col-span-3">
                                        No hay metodos de pago activos.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-[#52698f]">
                                Monto pagado
                                <input
                                    id="quick-pay-received"
                                    name="recibido"
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    step="1"
                                    value="{{ $totalRapidoPesos }}"
                                    placeholder="0"
                                    class="h-14 rounded-2xl border border-[#d8e5f2] bg-white px-4 text-3xl font-black text-[#14233e] outline-none focus:border-[#174a92] focus:ring-4 focus:ring-[#174a92]/10"
                                >
                            </label>

                            <div class="rounded-2xl bg-emerald-50 p-3 text-center">
                                <div class="text-xs font-black uppercase tracking-wide text-emerald-700">Cambio a dar</div>
                                <div id="quick-pay-change" class="mt-2 text-4xl font-black text-emerald-700">$0.00</div>
                            </div>
                        </div>

                        <label id="quick-pay-reference-wrap" class="hidden grid gap-1 text-xs font-black uppercase tracking-wide text-[#52698f]">
                            Referencia / autorizacion
                            <input
                                id="quick-pay-reference"
                                name="referencia"
                                maxlength="120"
                                placeholder="Folio, autorizacion o referencia"
                                class="h-12 rounded-2xl border border-[#d8e5f2] bg-white px-4 text-sm font-bold text-[#14233e] outline-none focus:border-[#174a92] focus:ring-4 focus:ring-[#174a92]/10"
                            >
                        </label>

                        <div id="quick-pay-error" class="hidden rounded-2xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-black text-red-700"></div>

                        <div class="grid grid-cols-2 gap-2">
                            <button id="quick-pay-cancel" type="button" class="h-12 rounded-2xl border border-[#d8e5f2] bg-white text-sm font-black text-[#14233e] active:scale-[0.98]">
                                Cancelar
                            </button>
                            <button id="quick-pay-submit" type="submit" @disabled(! $cajaAbierta || ! $puedeCobrarRapido || ! $metodoPagoInicial) class="h-12 rounded-2xl bg-emerald-500 text-sm font-black text-white shadow-[0_14px_28px_rgba(34,197,94,0.24)] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-slate-400">
                                Cobrar e imprimir
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        (function () {
            const productForms = Array.from(document.querySelectorAll('form[data-product-card]'));
            const modal = document.getElementById('modifier-modal');
            const modalForm = document.getElementById('modifier-modal-form');
            const modalTitle = document.getElementById('modifier-modal-title');
            const modalPrice = document.getElementById('modifier-modal-price');
            const modalOptions = document.getElementById('modifier-modal-options');
            const modalQuantity = document.getElementById('modifier-modal-quantity');
            const modalNote = document.getElementById('modifier-modal-note');
            const modalError = document.getElementById('modifier-modal-error');
            const modalSubmit = document.getElementById('modifier-modal-submit');
            const modalClose = document.getElementById('modifier-modal-close');
            const modalCancel = document.getElementById('modifier-modal-cancel');
            const modalPrev = document.getElementById('modifier-modal-prev');
            const searchInput = document.getElementById('quick-service-search');
            const clearSearch = document.getElementById('quick-service-clear');
            const emptyState = document.getElementById('quick-service-empty');
            const productCatalog = document.getElementById('quick-product-catalog');
            const productPagination = document.getElementById('quick-product-pagination');
            const productPaginationInfo = document.getElementById('quick-product-pagination-info');
            const productPaginationPage = document.getElementById('quick-product-pagination-page');
            const productPaginationPrev = document.getElementById('quick-product-pagination-prev');
            const productPaginationNext = document.getElementById('quick-product-pagination-next');
            const categoryBlocks = Array.from(document.querySelectorAll('[data-category-block]'));
            const summaryToggle = document.getElementById('quick-summary-toggle');
            const summaryPanel = document.getElementById('quick-summary-panel');
            const summaryClose = document.getElementById('quick-summary-close');
            const quickPayModal = document.getElementById('quick-pay-modal');
            const quickPayForm = document.getElementById('quick-pay-form');
            const quickPayOpenButtons = Array.from(document.querySelectorAll('[data-quick-pay-open]'));
            const quickPayClose = document.getElementById('quick-pay-close');
            const quickPayCancel = document.getElementById('quick-pay-cancel');
            const quickPayReceived = document.getElementById('quick-pay-received');
            const quickPayChange = document.getElementById('quick-pay-change');
            const quickPayReferenceWrap = document.getElementById('quick-pay-reference-wrap');
            const quickPayReference = document.getElementById('quick-pay-reference');
            const quickPayError = document.getElementById('quick-pay-error');
            const quickPaySubmit = document.getElementById('quick-pay-submit');
            const quickPayMethodCards = Array.from(document.querySelectorAll('[data-quick-pay-method-card]'));
            let activeForm = null;
            let activeModifiers = [];
            let activeBasePrice = 0;
            let activeUnitIndex = 0;
            let unitSelections = [];
            let unitNotes = [];
            let autoAdvanceTimer = null;
            let catalogPage = 1;
            let searchDebounceTimer = null;
            const catalogPageSize = 20;

            function money(value) {
                return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(Number(value || 0));
            }

            function pesos(value) {
                return Math.max(0, Math.floor(Number(value || 0)));
            }

            function normalizePesosInput(input) {
                if (! input || input.value === '') {
                    return;
                }

                const normalized = String(pesos(input.value));

                if (input.value !== normalized) {
                    input.value = normalized;
                }
            }

            function selectedQuickPayMethod() {
                const input = quickPayForm?.querySelector('input[name="metodo_pago_id"]:checked');
                const card = input?.closest('[data-quick-pay-method-card]');

                return {
                    input,
                    card,
                    code: String(card?.dataset.methodCode || '').toUpperCase(),
                    requiresReference: card?.dataset.requiresReference === '1',
                };
            }

            function quickPayTotal() {
                return pesos(quickPayModal?.dataset.total || 0);
            }

            function quickPayAmount() {
                normalizePesosInput(quickPayReceived);

                return pesos(quickPayReceived?.value || 0);
            }

            function showQuickPayError(message) {
                if (! quickPayError) {
                    return;
                }

                quickPayError.textContent = message || '';
                quickPayError.classList.toggle('hidden', !message);
            }

            function refreshQuickPayMethodCards() {
                const method = selectedQuickPayMethod();

                quickPayMethodCards.forEach((card) => {
                    const active = card === method.card;

                    card.classList.toggle('border-[#154a9a]', active);
                    card.classList.toggle('bg-[#154a9a]', active);
                    card.classList.toggle('text-white', active);
                    card.classList.toggle('border-[#d8e5f2]', !active);
                    card.classList.toggle('bg-white', !active);
                    card.classList.toggle('text-[#174a92]', !active);
                });
            }

            function updateQuickPay() {
                if (! quickPayModal || ! quickPayForm) {
                    return true;
                }

                const total = quickPayTotal();
                const method = selectedQuickPayMethod();
                const amount = quickPayAmount();
                const isCash = method.code === 'EFECTIVO';
                const needsReference = method.requiresReference;
                const referenceMissing = needsReference && (quickPayReference?.value || '').trim() === '';
                let error = '';

                refreshQuickPayMethodCards();

                if (quickPayReferenceWrap) {
                    quickPayReferenceWrap.classList.toggle('hidden', !needsReference);
                }

                if (quickPayReference) {
                    quickPayReference.required = needsReference;
                }

                if (! method.input) {
                    error = 'Selecciona un metodo de pago.';
                } else if (amount < total) {
                    error = 'El monto pagado no puede ser menor al total.';
                } else if (! isCash && amount !== total) {
                    error = 'Para tarjeta o transferencia, el monto debe ser igual al total.';
                } else if (referenceMissing) {
                    error = 'Captura la referencia o autorizacion del pago.';
                }

                if (quickPayChange) {
                    quickPayChange.textContent = money(isCash ? Math.max(0, amount - total) : 0);
                }

                showQuickPayError(error);

                if (quickPaySubmit) {
                    quickPaySubmit.disabled = Boolean(error);
                }

                return !error;
            }

            function openQuickPay() {
                if (! quickPayModal) {
                    return;
                }

                closeSummary();

                if (quickPayReceived && ! quickPayReceived.value) {
                    quickPayReceived.value = String(quickPayTotal());
                }

                updateQuickPay();
                quickPayModal.classList.remove('hidden');
                quickPayReceived?.focus();
                quickPayReceived?.select();
            }

            function closeQuickPay() {
                quickPayModal?.classList.add('hidden');
                showQuickPayError('');
            }

            function parseModifiers(form) {
                try {
                    const modifiers = JSON.parse(form.dataset.productModifiers || '[]');

                    return Array.isArray(modifiers) ? modifiers : [];
                } catch (error) {
                    return [];
                }
            }

            function normalizeText(value) {
                return String(value || '')
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '');
            }

            function applySearch() {
                const rawTerm = normalizeText(searchInput?.value || '').trim();
                const term = rawTerm.length >= 2 ? rawTerm : '';
                const matchingForms = [];

                productForms.forEach((form) => {
                    const haystack = normalizeText(form.dataset.productSearch || form.dataset.productTitle || '');
                    const visible = term === '' || haystack.includes(term);

                    if (visible) {
                        matchingForms.push(form);
                    }
                });

                const totalPages = Math.max(1, Math.ceil(matchingForms.length / catalogPageSize));
                catalogPage = Math.min(Math.max(1, catalogPage), totalPages);
                const start = (catalogPage - 1) * catalogPageSize;
                const end = start + catalogPageSize;

                productForms.forEach((form) => {
                    const index = matchingForms.indexOf(form);
                    form.classList.toggle('hidden', index < start || index >= end);
                });

                categoryBlocks.forEach((block) => {
                    block.classList.toggle('hidden', block.querySelector('[data-product-card]:not(.hidden)') === null);
                });

                emptyState?.classList.toggle('hidden', matchingForms.length > 0);
                productPagination?.classList.toggle('hidden', matchingForms.length <= catalogPageSize);

                if (productPaginationInfo) {
                    productPaginationInfo.textContent = matchingForms.length === 0
                        ? 'Sin productos'
                        : 'Mostrando ' + (start + 1) + '-' + Math.min(end, matchingForms.length) + ' de ' + matchingForms.length;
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

            function openSummary() {
                summaryPanel?.classList.remove('hidden');
            }

            function closeSummary() {
                summaryPanel?.classList.add('hidden');
            }

            function quantity() {
                const value = Math.max(1, Math.min(99, Math.floor(Number(modalQuantity?.value || 1)) || 1));

                if (modalQuantity && modalQuantity.value !== String(value)) {
                    modalQuantity.value = String(value);
                }

                return value;
            }

            function resetSelections() {
                activeUnitIndex = 0;
                unitSelections = Array.from({ length: quantity() }, () => ({}));
                unitNotes = Array.from({ length: quantity() }, () => '');
            }

            function clearError() {
                modalError.textContent = '';
                modalError.classList.add('hidden');
            }

            function showError(message) {
                modalError.textContent = message;
                modalError.classList.remove('hidden');
            }

            function saveCurrentSelection() {
                if (! unitSelections[activeUnitIndex]) {
                    unitSelections[activeUnitIndex] = {};
                }

                unitNotes[activeUnitIndex] = (modalNote?.value || '').trim();

                activeModifiers.forEach((modifier) => {
                    unitSelections[activeUnitIndex][modifier.id] = Array.from(modalOptions.querySelectorAll('input[name="modal_modifier_' + modifier.id + '"]:checked'))
                        .map((input) => input.value);
                });
            }

            function optionDelta(optionId) {
                for (const modifier of activeModifiers) {
                    for (const option of modifier.opciones || []) {
                        if (String(option.id) === String(optionId)) {
                            return Number(option.precio_delta || 0);
                        }
                    }
                }

                return 0;
            }

            function updatePrice() {
                saveCurrentSelection();
                const selectedDelta = unitSelections.reduce((total, selections) => {
                    Object.values(selections || {}).forEach((optionIds) => {
                        (Array.isArray(optionIds) ? optionIds : []).forEach((optionId) => {
                            total += optionDelta(optionId);
                        });
                    });

                    return total;
                }, 0);

                modalPrice.textContent = quantity() + ' unidad' + (quantity() === 1 ? '' : 'es') + ' - Total ' + money((activeBasePrice * quantity()) + selectedDelta);
                const isLastUnit = activeUnitIndex >= quantity() - 1;
                modalSubmit.textContent = isLastUnit ? 'Agregar' : 'Siguiente';
                modalSubmit.classList.remove('hidden');
                modalPrev?.classList.toggle('hidden', activeUnitIndex <= 0);
            }

            const escapeModifierText = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            function renderOptions() {
                modalOptions.innerHTML = '';
                activeUnitIndex = Math.min(activeUnitIndex, quantity() - 1);
                const selections = unitSelections[activeUnitIndex] || {};
                modalNote.value = unitNotes[activeUnitIndex] || '';
                modalNote.placeholder = 'Nota solo para unidad ' + (activeUnitIndex + 1);
                const section = document.createElement('section');
                section.className = 'rounded-2xl border border-[#d8e5f2] bg-white p-3 shadow-sm';
                section.innerHTML = '<div class="mb-3 flex items-center justify-between gap-2"><div class="text-base font-black text-[#14233e]">Unidad ' + (activeUnitIndex + 1) + ' de ' + quantity() + '</div><div class="rounded-full bg-[#edf4fb] px-2 py-1 text-[11px] font-black uppercase text-[#174a92]">' + (activeUnitIndex < quantity() - 1 ? 'Sigue unidad ' + (activeUnitIndex + 2) : 'Ultima unidad') + '</div></div>';

                activeModifiers.forEach((modifier) => {
                    const group = document.createElement('section');
                    group.className = 'mb-3 rounded-xl border border-[#d8e5f2] bg-[#f8fbff] p-3 last:mb-0';
                    group.innerHTML = '<div class="mb-2 flex items-center justify-between gap-2 text-sm font-black text-[#14233e]"><span>' + escapeModifierText(modifier.nombre) + '</span>' + (modifier.obligatorio ? '<span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] uppercase text-red-700">Obligatorio</span>' : '') + '</div>';

                    const options = document.createElement('div');
                    options.className = 'grid gap-2 sm:grid-cols-2';
                    const inputType = modifier.tipo === 'MULTIPLE' ? 'checkbox' : 'radio';
                    const selectedValues = (selections[modifier.id] || []).map(String);

                    (modifier.opciones || []).forEach((option) => {
                        const label = document.createElement('label');
                        label.className = 'flex min-h-11 items-center justify-between gap-2 rounded-xl border border-[#d8e5f2] bg-white px-3 py-2 text-sm font-black text-[#14233e] active:scale-[0.99]';

                        const left = document.createElement('span');
                        left.className = 'flex min-w-0 items-center gap-2';

                        const input = document.createElement('input');
                        input.type = inputType;
                        input.name = 'modal_modifier_' + modifier.id;
                        input.value = option.id;
                        input.checked = selectedValues.includes(String(option.id));
                        input.className = 'h-4 w-4 accent-[#071a35]';
                        input.addEventListener('change', () => {
                            saveCurrentSelection();
                            clearError();
                            updatePrice();
                            autoAdvanceUnit();
                        });

                        const name = document.createElement('span');
                        name.className = 'min-w-0 break-words leading-tight';
                        name.textContent = option.nombre;

                        const delta = document.createElement('span');
                        delta.className = 'shrink-0 text-xs text-[#174a92]';
                        delta.textContent = Number(option.precio_delta || 0) > 0 ? '+' + money(option.precio_delta) : '';

                        left.appendChild(input);
                        left.appendChild(name);
                        label.appendChild(left);
                        label.appendChild(delta);
                        options.appendChild(label);
                    });

                    group.appendChild(options);
                    section.appendChild(group);
                });

                modalOptions.appendChild(section);
                updatePrice();
            }

            function openModal(form, modifiers) {
                activeForm = form;
                activeModifiers = modifiers;
                activeBasePrice = Number(form.dataset.productPrice || 0);
                modalTitle.textContent = form.dataset.productTitle || 'Producto';
                modalQuantity.value = form.querySelector('input[name="cantidad"]')?.value || 1;
                modalNote.value = '';
                resetSelections();
                clearError();
                renderOptions();
                modal.classList.remove('hidden');
            }

            function closeModal() {
                window.clearTimeout(autoAdvanceTimer);
                modal.classList.add('hidden');
                activeForm = null;
                activeModifiers = [];
                activeBasePrice = 0;
                activeUnitIndex = 0;
                unitSelections = [];
                unitNotes = [];
            }

            function appendHidden(form, name, value) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                input.dataset.dynamicInput = 'true';
                form.appendChild(input);
            }

            function validateCurrentUnit() {
                saveCurrentSelection();

                for (const modifier of activeModifiers) {
                    const selected = unitSelections[activeUnitIndex]?.[modifier.id] || [];
                    const min = Math.max(1, Number(modifier.min || 0));
                    const max = modifier.max ? Number(modifier.max) : null;

                    if (modifier.obligatorio && selected.length < min) {
                        showError('Escoge ' + modifier.nombre + ' para la unidad ' + (activeUnitIndex + 1) + '.');

                        return false;
                    }

                    if (max && selected.length > max) {
                        showError('Unidad ' + (activeUnitIndex + 1) + ': ' + modifier.nombre + ' permite maximo ' + max + ' opciones.');

                        return false;
                    }
                }

                return true;
            }

            function currentUnitIsValid(showErrors) {
                saveCurrentSelection();

                for (const modifier of activeModifiers) {
                    const selected = unitSelections[activeUnitIndex]?.[modifier.id] || [];
                    const min = Math.max(1, Number(modifier.min || 0));
                    const max = modifier.max ? Number(modifier.max) : null;

                    if (modifier.obligatorio && selected.length < min) {
                        if (showErrors) {
                            showError('Escoge ' + modifier.nombre + ' para la unidad ' + (activeUnitIndex + 1) + '.');
                        }

                        return false;
                    }

                    if (max && selected.length > max) {
                        if (showErrors) {
                            showError('Unidad ' + (activeUnitIndex + 1) + ': ' + modifier.nombre + ' permite maximo ' + max + ' opciones.');
                        }

                        return false;
                    }
                }

                return true;
            }

            function autoAdvanceUnit() {
                window.clearTimeout(autoAdvanceTimer);

                autoAdvanceTimer = window.setTimeout(() => {
                    if (! activeForm || activeUnitIndex >= quantity() - 1) {
                        updatePrice();

                        return;
                    }

                    if (! currentUnitIsValid(false)) {
                        updatePrice();

                        return;
                    }

                    activeUnitIndex += 1;
                    clearError();
                    renderOptions();
                    modalOptions.scrollTo({ top: 0, behavior: 'smooth' });
                }, 220);
            }

            function advanceUnit() {
                window.clearTimeout(autoAdvanceTimer);

                if (! currentUnitIsValid(true)) {
                    return;
                }

                if (activeUnitIndex >= quantity() - 1) {
                    updatePrice();

                    return;
                }

                activeUnitIndex += 1;
                clearError();
                renderOptions();
                modalOptions.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function allUnitsAreValid(totalUnits) {
                saveCurrentSelection();

                for (let unitIndex = 0; unitIndex < totalUnits; unitIndex += 1) {
                    const selections = unitSelections[unitIndex] || {};

                    for (const modifier of activeModifiers) {
                        const selected = selections[modifier.id] || [];
                        const min = Math.max(1, Number(modifier.min || 0));
                        const max = modifier.max ? Number(modifier.max) : null;

                        if (modifier.obligatorio && selected.length < min) {
                            activeUnitIndex = unitIndex;
                            renderOptions();
                            showError('Escoge ' + modifier.nombre + ' para la unidad ' + (unitIndex + 1) + '.');

                            return false;
                        }

                        if (max && selected.length > max) {
                            activeUnitIndex = unitIndex;
                            renderOptions();
                            showError('Unidad ' + (unitIndex + 1) + ': ' + modifier.nombre + ' permite maximo ' + max + ' opciones.');

                            return false;
                        }
                    }
                }

                return true;
            }

            function previousUnit() {
                if (activeUnitIndex <= 0) {
                    return;
                }

                saveCurrentSelection();
                activeUnitIndex -= 1;
                clearError();
                renderOptions();
                modalOptions.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function submitSelection() {
                if (! activeForm || ! currentUnitIsValid(true)) {
                    return;
                }

                if (activeUnitIndex < quantity() - 1) {
                    advanceUnit();

                    return;
                }

                if (! allUnitsAreValid(quantity())) {
                    return;
                }

                activeForm.querySelectorAll('[data-dynamic-input]').forEach((input) => input.remove());
                activeForm.querySelector('input[name="cantidad"]').value = String(quantity());

                for (let unitIndex = 0; unitIndex < quantity(); unitIndex += 1) {
                    const selections = unitSelections[unitIndex] || {};
                    const note = (unitNotes[unitIndex] || '').trim();

                    appendHidden(activeForm, 'modificadores_unidades[' + unitIndex + '][__present]', '1');

                    if (note !== '') {
                        appendHidden(activeForm, 'observaciones_unidades[' + unitIndex + ']', note);
                    }

                    activeModifiers.forEach((modifier) => {
                        (selections[modifier.id] || []).forEach((optionId) => {
                            appendHidden(activeForm, 'modificadores_unidades[' + unitIndex + '][' + modifier.id + '][]', optionId);
                        });
                    });
                }

                HTMLFormElement.prototype.submit.call(activeForm);
            }

            productForms.forEach((form) => {
                form.addEventListener('click', (event) => {
                    if (event.target.closest('button, a, input, textarea, select, label')) {
                        return;
                    }

                    if (form.dataset.productLocked === '1') {
                        return;
                    }

                    form.requestSubmit();
                });

                form.addEventListener('submit', (event) => {
                    if (form.dataset.productLocked === '1') {
                        event.preventDefault();

                        return;
                    }

                    const modifiers = parseModifiers(form);

                    if (modifiers.length === 0) {
                        return;
                    }

                    event.preventDefault();
                    openModal(form, modifiers);
                });
            });

            searchInput?.addEventListener('input', () => {
                window.clearTimeout(searchDebounceTimer);
                searchDebounceTimer = window.setTimeout(() => {
                    catalogPage = 1;
                    applySearch();
                }, 350);
            });
            clearSearch?.addEventListener('click', () => {
                if (searchInput) {
                    searchInput.value = '';
                    searchInput.focus();
                }

                catalogPage = 1;
                applySearch();
            });
            productPaginationPrev?.addEventListener('click', () => {
                catalogPage = Math.max(1, catalogPage - 1);
                applySearch();
                productCatalog?.scrollTo({ top: 0, behavior: 'smooth' });
            });
            productPaginationNext?.addEventListener('click', () => {
                catalogPage += 1;
                applySearch();
                productCatalog?.scrollTo({ top: 0, behavior: 'smooth' });
            });
            summaryToggle?.addEventListener('click', () => {
                if (! summaryPanel) {
                    return;
                }

                summaryPanel.classList.toggle('hidden');
            });
            summaryClose?.addEventListener('click', closeSummary);

            quickPayOpenButtons.forEach((button) => {
                button.addEventListener('click', openQuickPay);
            });

            quickPayClose?.addEventListener('click', closeQuickPay);
            quickPayCancel?.addEventListener('click', closeQuickPay);
            quickPayModal?.addEventListener('click', (event) => {
                if (event.target === quickPayModal) {
                    closeQuickPay();
                }
            });
            quickPayReceived?.addEventListener('input', updateQuickPay);
            quickPayReference?.addEventListener('input', updateQuickPay);
            quickPayMethodCards.forEach((card) => {
                const input = card.querySelector('input[type="radio"]');

                card.addEventListener('click', () => {
                    if (input) {
                        input.checked = true;
                    }

                    if (input && quickPayReceived && String(card.dataset.methodCode || '').toUpperCase() !== 'EFECTIVO') {
                        quickPayReceived.value = String(quickPayTotal());
                    }

                    updateQuickPay();
                });
                input?.addEventListener('change', updateQuickPay);
            });

            quickPayForm?.addEventListener('submit', (event) => {
                if (! updateQuickPay()) {
                    event.preventDefault();
                    return;
                }

                if (quickPaySubmit) {
                    quickPaySubmit.disabled = true;
                    quickPaySubmit.textContent = 'Cobrando...';
                }
            });

            modalForm.addEventListener('submit', (event) => {
                event.preventDefault();
                submitSelection();
            });

            modalClose.addEventListener('click', closeModal);
            modalCancel.addEventListener('click', closeModal);
            modalPrev?.addEventListener('click', previousUnit);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });

            modalQuantity.addEventListener('input', () => {
                resetSelections();
                renderOptions();
            });

            document.querySelectorAll('[data-modal-qty]').forEach((button) => {
                button.addEventListener('click', () => {
                    modalQuantity.value = String(Math.max(1, Math.min(99, quantity() + Number(button.dataset.modalQty || 0))));
                    resetSelections();
                    renderOptions();
                });
            });

            applySearch();
            updateQuickPay();
        })();
    </script>
@endsection
