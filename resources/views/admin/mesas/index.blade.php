<x-layouts::app :title="'Mesas ocupadas'">
    @php
        $currentTeam = request()->route('current_team');
        $actionBase = 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg border px-3 py-2 text-center text-sm font-black leading-tight shadow-[0_8px_18px_rgba(7,63,54,0.08)] transition hover:-translate-y-0.5 hover:shadow-[0_12px_24px_rgba(7,63,54,0.12)] active:translate-y-0 active:scale-[0.98]';
        $actionPrimary = $actionBase.' btn-primary-green';
        $actionSecondary = $actionBase.' btn-secondary';
        $actionSuccess = $actionBase.' btn-primary-green';
        $actionWarning = $actionBase.' btn-pay-amber';
        $actionDanger = $actionBase.' btn-danger';
        $actionPrint = $actionBase.' btn-print-blue';
        $actionPay = $actionBase.' btn-pay-amber';
        $actionSpecial = $actionBase.' btn-special-purple';
        $lineActionBase = 'inline-flex h-9 w-full items-center justify-center rounded-md border px-2 text-xs font-black leading-none transition hover:-translate-y-0.5 active:translate-y-0 active:scale-95';
        $detallesActivos = $ordenSeleccionada
            ? $ordenSeleccionada->detalles->where('estado', '!=', 'CANCELADO')->values()
            : collect();
        $detallesAgrupados = $detallesActivos
            ->groupBy(fn ($detalle) => implode('|', [
                $detalle->producto_id,
                number_format((float) $detalle->precio_unitario, 2, '.', ''),
                md5(json_encode($detalle->modificadores_resumen ?? [])),
                md5((string) ($detalle->observaciones ?? '')),
            ]))
            ->map(function ($grupo) {
                return (object) [
                    'detalle' => $grupo->first(),
                    'cantidad' => $grupo->sum(fn ($detalle) => (int) $detalle->cantidad),
                    'descuento' => $grupo->sum(fn ($detalle) => (float) $detalle->descuento),
                    'total' => $grupo->sum(fn ($detalle) => max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento)),
                ];
            })
            ->values();
        $pendientesSeleccionada = $detallesActivos
            ->where('estado', 'PENDIENTE')
            ->sum(fn ($detalle) => (int) $detalle->cantidad);
        $cuentaBloqueada = $ordenSeleccionada && (bool) ($ordenSeleccionada->cuenta_bloqueada ?? false);
        $referenciaSeleccionada = $ordenSeleccionada
            ? ($ordenSeleccionada->mesa ? 'Mesa '.$ordenSeleccionada->mesa->numero : ($ordenSeleccionada->cliente_nombre ?: 'Cuenta sin mesa'))
            : null;
        $disabledAction = $actionBase.' cursor-not-allowed border-[var(--border)] bg-[var(--bg-soft)] text-[#64748B] opacity-70 shadow-none hover:translate-y-0 hover:shadow-none';
        $estadoListaOrden = function ($orden): array {
            $estado = strtoupper((string) ($orden?->estado ?? 'ABIERTA'));
            $bloqueada = (bool) ($orden?->cuenta_bloqueada ?? false);

            if ($estado === 'CUENTA_SOLICITADA' && ! $bloqueada) {
                return ['label' => 'CUENTA', 'icon' => '🧾', 'class' => 'border-amber-200 bg-amber-50 text-amber-800', 'rank' => 1];
            }

            if ($bloqueada) {
                return ['label' => 'IMPRESA', 'icon' => '🖨', 'class' => 'border-sky-200 bg-sky-50 text-sky-800', 'rank' => 2];
            }

            if (in_array($estado, ['ATENCION', 'REQUIERE_ATENCION'], true)) {
                return ['label' => 'ATENCION', 'icon' => '⚠', 'class' => 'border-red-200 bg-red-50 text-red-700', 'rank' => 3];
            }

            return ['label' => $orden?->mesa_id ? 'OCUPADA' : 'ABIERTA', 'icon' => '●', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-700', 'rank' => 4];
        };
        $numeroMesaOrdenable = fn ($mesa) => is_numeric($mesa->numero) ? (int) $mesa->numero : (string) $mesa->numero;
        $mesasListado = $mesas->sortBy(fn ($mesa) => sprintf(
            '%02d|%s',
            $estadoListaOrden($mesa->ordenes->first())['rank'],
            str_pad((string) $numeroMesaOrdenable($mesa), 10, '0', STR_PAD_LEFT)
        ))->values();
        $cuentasListado = $cuentasAbiertas->sortBy(fn ($cuenta) => sprintf(
            '%02d|%s',
            $estadoListaOrden($cuenta)['rank'],
            $cuenta->cliente_nombre ?: $cuenta->folio
        ))->values();
    @endphp

    <div
        class="admin-comedor-page ux-operations h-[calc(100dvh-96px)] min-h-0 overflow-hidden bg-[var(--bg-main)] px-3 py-3 text-[#111827] lg:px-5"
        data-mesas-control
        data-state-url="{{ route('admin.mesas-control.estado', ['current_team' => $currentTeam]) }}"
        data-initial-signature="{{ $estadoMesasSignature }}"
    >
        <main class="mx-auto grid h-full min-h-0 max-w-[1580px] gap-3 overflow-hidden lg:grid-cols-[390px_1fr] xl:grid-cols-[430px_1fr]">
            <section class="admin-comedor-panel flex min-h-0 flex-col overflow-hidden rounded-lg border bg-white/95 p-3">
                <header class="mb-3 shrink-0 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-black uppercase tracking-wide text-[var(--action-amber)]">Comedor</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="admin-comedor-title break-words text-2xl font-black leading-tight">Mesas ocupadas</h1>
                            <span class="rounded-full bg-[#eef4fb] px-2.5 py-1 text-xs font-black text-[#31527f]">{{ $mesas->count() }} ocupadas</span>
                        </div>
                        <p class="mt-1 text-[11px] font-black uppercase tracking-wide text-emerald-700" data-mesas-control-status>
                            Actualizacion automatica activa
                        </p>
                    </div>
                </header>

                <button type="button" class="{{ $actionSpecial }} mb-3 shrink-0" data-open-account-button>
                    ➕ Abrir una cuenta
                </button>

                @if (session('status'))
                    <div class="mb-3 shrink-0 rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-2 text-xs font-black text-emerald-700">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-3 shrink-0 rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-xs font-black text-red-700">
                        {{ session('error') }}
                    </div>
                @endif

                <div id="admin-occupied-tables-grid" class="min-h-0 flex-1 space-y-2 overflow-y-auto overscroll-contain pr-1">
                    <div class="text-[11px] font-black uppercase tracking-wide text-[#9a6200]">Mesas</div>
                    @forelse ($mesasListado as $mesa)
                        @php
                            $orden = $mesa->ordenes->first();
                            $active = $ordenSeleccionada?->id === $orden?->id;
                            $minutos = $orden?->abierta_at ? (int) $orden->abierta_at->diffInMinutes(now()) : 0;
                            $pendientes = $orden
                                ? $orden->detalles->where('estado', 'PENDIENTE')->sum(fn ($detalle) => (int) $detalle->cantidad)
                                : 0;
                            $estadoVisual = $estadoListaOrden($orden);
                        @endphp

                        <a
                            href="{{ route('admin.mesas-control.index', ['current_team' => $currentTeam, 'orden' => $orden->id]) }}"
                            data-admin-table-card
                            class="group flex min-h-[48px] items-center justify-between gap-3 rounded-lg border bg-white px-3 py-2 shadow-[0_5px_14px_rgba(40,74,110,0.06)] transition hover:bg-[#f8fbff] active:scale-[0.98] {{ $active ? 'border-[#154a9a] bg-[#f8fbff] ring-2 ring-[#154a9a]/15' : 'border-[#d9e5f3]' }}"
                        >
                            @if ($active)
                                <span class="block h-8 w-1 shrink-0 rounded-full bg-[#c78a00]"></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-[15px] font-black leading-tight text-[#10264a]">Mesa {{ $mesa->numero }}</div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                @if ($pendientes > 0)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-black text-emerald-700">{{ $pendientes }}</span>
                                @endif
                                <span class="inline-flex h-7 items-center gap-1 rounded-full border px-2.5 text-[10px] font-black uppercase {{ $estadoVisual['class'] }}">
                                    <span>{{ $estadoVisual['icon'] }}</span>
                                    {{ $estadoVisual['label'] }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <div class="grid min-h-52 place-items-center rounded-xl border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-5 text-center">
                            <div>
                                <div class="text-xl font-black">Sin mesas ocupadas</div>
                                <div class="mt-1 text-xs font-bold text-[#5e7397]">Cuando haya una orden abierta aparecera aqui.</div>
                            </div>
                        </div>
                    @endforelse

                    <div class="mt-3 text-[11px] font-black uppercase tracking-wide text-[#9a6200]">Cuentas sin mesa</div>
                    @forelse ($cuentasListado as $cuenta)
                        @php
                            $active = $ordenSeleccionada?->id === $cuenta->id;
                            $estadoVisual = $estadoListaOrden($cuenta);
                        @endphp
                        <a
                            href="{{ route('admin.mesas-control.index', ['current_team' => $currentTeam, 'orden' => $cuenta->id]) }}"
                            data-admin-table-card
                            class="group flex min-h-[48px] items-center justify-between gap-3 rounded-lg border bg-white px-3 py-2 shadow-[0_5px_14px_rgba(40,74,110,0.06)] transition hover:bg-[#f8fbff] active:scale-[0.98] {{ $active ? 'border-[#154a9a] bg-[#f8fbff] ring-2 ring-[#154a9a]/15' : 'border-[#d9e5f3]' }}"
                        >
                            @if ($active)
                                <span class="block h-8 w-1 shrink-0 rounded-full bg-[#c78a00]"></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-[15px] font-black leading-tight text-[#10264a]">🧾 {{ $cuenta->cliente_nombre ?: 'Cuenta sin mesa' }}</div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <span class="inline-flex h-7 items-center gap-1 rounded-full border px-2.5 text-[10px] font-black uppercase {{ $estadoVisual['class'] }}">
                                    <span>{{ $estadoVisual['icon'] }}</span>
                                    {{ $estadoVisual['label'] }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <div class="rounded-xl border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-3 text-center text-xs font-black text-[#5e7397]">Sin cuentas sin mesa.</div>
                    @endforelse
                </div>
                <div id="admin-occupied-tables-pagination" class="mt-3 flex shrink-0 items-center justify-between gap-2 rounded-xl border border-[#d9e5f3] bg-[#f8fbff] px-3 py-2 text-xs font-black text-[#31527f]">
                    <button id="admin-occupied-tables-prev" type="button" class="h-8 rounded-lg border border-[#d9e5f3] bg-white px-3 active:scale-95">Ant.</button>
                    <span id="admin-occupied-tables-page" class="min-w-20 text-center text-[#10264a]">1 / 1</span>
                    <button id="admin-occupied-tables-next" type="button" class="h-8 rounded-lg border border-[#d9e5f3] bg-white px-3 active:scale-95">Sig.</button>
                </div>
            </section>

            <section class="admin-comedor-panel grid min-h-0 min-w-0 grid-rows-[auto_minmax(0,1fr)_auto] overflow-hidden rounded-lg border bg-white/95 p-3">
                @if ($ordenSeleccionada)
                    @php
                        $minutosSeleccionada = $ordenSeleccionada->abierta_at ? (int) $ordenSeleccionada->abierta_at->diffInMinutes(now()) : 0;
                    @endphp

                    <header class="mb-3 min-w-0 shrink-0 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="break-words text-2xl font-black leading-tight text-[#10264a] xl:text-3xl">Cuenta de {{ $referenciaSeleccionada }}</h2>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs font-black text-[#46648e]">
                                <span class="rounded-full bg-[#eef4fb] px-3 py-1.5">{{ $ordenSeleccionada->numero_personas }} comensales</span>
                                <span class="rounded-full bg-[#eef4fb] px-3 py-1.5">{{ $minutosSeleccionada }} min</span>
                                <span class="rounded-full {{ $cuentaBloqueada ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' }} px-3 py-1.5">{{ $cuentaBloqueada ? 'TICKET IMPRESO' : str_replace('_', ' ', $ordenSeleccionada->estado) }}</span>
                                @if ($ordenSeleccionada->mesa_id === null)
                                    <span class="rounded-full bg-[#eef4fb] px-3 py-1.5 text-[#154a9a]">CUENTA SIN MESA</span>
                                @endif
                                <span class="break-all rounded-full bg-[#eef4fb] px-3 py-1.5">{{ $ordenSeleccionada->folio }}</span>
                                @if ($cuentaBloqueada)
                                    <span class="rounded-full bg-amber-50 px-3 py-1.5 text-amber-800">{{ (int) $ordenSeleccionada->ticket_impresiones_count }} impresiones</span>
                                @endif
                            </div>
                            @if ($cuentaBloqueada)
                                <div class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-black text-amber-800">
                                    Esta cuenta está bloqueada porque el ticket ya fue impreso. Para modificarla, primero debe reabrirla un administrador.
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($pendientesSeleccionada > 0 && ! $cuentaBloqueada)
                                <form
                                    method="POST"
                                    action="{{ route('admin.mesas-control.enviar-orden', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}"
                                    data-pretty-confirm
                                    data-pretty-title="Enviar productos nuevos"
                                    data-pretty-message="Se enviaran {{ $pendientesSeleccionada }} producto(s) pendiente(s) a cocina y barra."
                                    data-pretty-action="Enviar"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex h-11 items-center justify-center rounded-xl bg-[#087F5B] px-4 text-sm font-black text-white shadow-[0_12px_26px_rgba(8,127,91,0.20)] active:scale-[0.98]"
                                    >
                                        Enviar nuevos
                                    </button>
                                </form>
                            @endif

                            @if ($cuentaBloqueada)
                                <button type="button" disabled class="{{ $disabledAction }} sm:w-auto">➕ Agregar producto</button>
                            @else
                                <a
                                    href="{{ route('admin.mesas-control.productos', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}"
                                    class="{{ $actionPrimary }} sm:w-auto"
                                >
                                    ➕ Agregar producto
                                </a>
                            @endif
                        </div>
                    </header>

                    <div class="grid min-h-0 grid-rows-[auto_minmax(0,1fr)] overflow-hidden rounded-xl border border-[#d9e5f3]">
                        <div
                            class="hidden gap-2 bg-[#f6f9fd] px-3 py-2 text-xs font-black uppercase tracking-wide text-[#31527f] md:grid"
                            style="grid-template-columns: 54px minmax(220px, 1fr) minmax(150px, 0.7fr) 96px 150px; align-items: center;"
                        >
                            <div>Cant.</div>
                            <div>Producto</div>
                            <div>Nota</div>
                            <div class="text-right">Importe</div>
                            <div></div>
                        </div>

                        <div class="min-h-0 overflow-y-auto overscroll-contain">
                            @forelse ($detallesAgrupados as $linea)
                                @php
                                    $detalle = $linea->detalle;
                                @endphp
                                <article class="grid gap-2 border-t border-[#e5eef8] px-3 py-2 text-sm md:grid-cols-[54px_minmax(220px,1fr)_minmax(150px,0.7fr)_96px_150px] md:items-center">
                                    <div class="text-left text-xl font-black md:text-center md:text-2xl">
                                        <span class="md:hidden text-xs font-black uppercase text-[#5e7397]">Cant. </span>{{ (int) $linea->cantidad }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="break-words font-black leading-tight">{{ $detalle->producto?->nombre ?? 'Producto' }}</div>
                                        <div class="break-words text-xs font-bold leading-tight text-[#5e7397]">{{ $detalle->estacionPreparacion?->nombre ?? 'Sin estacion' }} - {{ $detalle->estado }}</div>
                                        <div class="break-words text-xs font-black leading-tight text-[#5e7397]">${{ number_format((float) $detalle->precio_unitario, 2) }} c/u</div>
                                        @if ((float) $linea->descuento > 0)
                                            <div class="mt-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-black text-amber-700">
                                                Desc. -${{ number_format((float) $linea->descuento, 2) }}
                                            </div>
                                        @endif
                                        @if (! empty($detalle->modificadores_resumen))
                                            <div class="mt-1 space-y-0.5">
                                                @foreach ($detalle->modificadores_resumen as $modificadorResumen)
                                                    <div class="break-words text-[11px] font-black leading-tight text-[#154a9a]">
                                                        {{ $modificadorResumen['modificador'] ?? 'Opcion' }}: {{ $modificadorResumen['opcion'] ?? '' }}
                                                        @if ((float) ($modificadorResumen['precio_delta'] ?? 0) > 0)
                                                            +${{ number_format((float) $modificadorResumen['precio_delta'], 2) }}
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    <div class="break-words text-xs font-bold leading-tight text-[#46648e]">
                                        <span class="md:hidden font-black uppercase text-[#5e7397]">Nota: </span>{{ $detalle->observaciones ?: '-' }}
                                    </div>
                                    <div class="text-left text-base font-black md:text-right">
                                        <span class="md:hidden text-xs font-black uppercase text-[#5e7397]">Importe: </span>${{ number_format((float) $linea->total, 2) }}
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <form
                                            method="POST"
                                            action="{{ route('admin.mesas-control.aplicar-descuento-detalle', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada, 'detalle' => $detalle]) }}"
                                        >
                                            @csrf
                                            <input type="hidden" name="tipo_descuento" value="monto">
                                            <input type="hidden" name="valor_descuento" value="0">
                                            <button
                                                type="button"
                                                @disabled($cuentaBloqueada)
                                                class="{{ $lineActionBase }} {{ $cuentaBloqueada ? 'cursor-not-allowed border-[#d9e5f3] bg-[#f7f9fb] text-[#64748B] opacity-70' : 'border-amber-200 bg-amber-50 text-amber-800' }}"
                                                title="Aplicar descuento"
                                                data-discount-product-button
                                                data-product-name="{{ e($detalle->producto?->nombre ?? 'Producto') }}"
                                                data-max-discount="{{ number_format((float) $linea->total + (float) $linea->descuento, 2, '.', '') }}"
                                            >
                                                🏷️ Desc.
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.mesas-control.cancelar-detalle', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada, 'detalle' => $detalle]) }}"
                                        >
                                            @csrf
                                            <input type="hidden" name="motivo" value="Cancelado desde control de administrador">
                                            <input type="hidden" name="cantidad_cancelar" value="{{ (int) $linea->cantidad }}">
                                            <button
                                                type="button"
                                                @disabled($cuentaBloqueada)
                                                class="{{ $lineActionBase }} {{ $cuentaBloqueada ? 'cursor-not-allowed border-[#d9e5f3] bg-[#f7f9fb] text-[#64748B] opacity-70' : 'border-red-200 bg-red-50 text-red-700' }}"
                                                title="Cancelar cantidad"
                                                data-cancel-product-button
                                                data-product-name="{{ e($detalle->producto?->nombre ?? 'Producto') }}"
                                                data-max-quantity="{{ (int) $linea->cantidad }}"
                                            >
                                                ❌ Cancelar
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @empty
                                <div class="grid min-h-56 place-items-center p-6 text-center">
                                    <div>
                                        <div class="text-xl font-black">Sin productos activos</div>
                                        <div class="mt-1 text-xs font-bold text-[#5e7397]">La orden no tiene productos por cobrar.</div>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-3 grid shrink-0 gap-3 xl:grid-cols-[minmax(0,1fr)_300px]">
                        <div class="grid content-start gap-2">
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-5">
                            @if ($cuentaBloqueada)
                                <button type="button" disabled class="{{ $disabledAction }}">➕ Nuevo producto</button>
                            @else
                                <a href="{{ route('admin.mesas-control.productos', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionPrimary }}">
                                    ➕ Nuevo producto
                                </a>
                            @endif
                            @if ($pendientesSeleccionada > 0 && ! $cuentaBloqueada)
                                <form method="POST" action="{{ route('admin.mesas-control.enviar-orden', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" data-pretty-confirm data-pretty-title="Enviar productos nuevos" data-pretty-message="Se enviaran {{ $pendientesSeleccionada }} producto(s) pendiente(s) a cocina y barra." data-pretty-action="Enviar">
                                    @csrf
                                    <button type="submit" class="{{ $actionSuccess }}">
                                        🚀 Enviar nuevos
                                    </button>
                                </form>
                            @else
                                <button type="button" disabled class="{{ $actionBase }} cursor-not-allowed border-[#d9e5f3] bg-[#f7f9fb] text-[#64748B] opacity-70 shadow-none">
                                    ✅ Sin nuevos
                                </button>
                            @endif
                            @if ($cuentaBloqueada)
                                <button type="button" class="{{ $actionPrint }}" data-reprint-button>🖨️ Reimprimir ticket</button>
                            @else
                                <a href="{{ route('admin.mesas-control.imprimir', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionPrint }}" data-workspace-modal data-modal-title="Vista previa cuenta - {{ $referenciaSeleccionada }}" data-modal-size="lg">
                                    🖨️ Imprimir cuenta
                                </a>
                            @endif
                            @if ($cuentaBloqueada || $ordenSeleccionada->mesa_id === null)
                                <button type="button" disabled class="{{ $disabledAction }}">🔄 Cambiar mesa</button>
                            @else
                                <a href="{{ route('admin.mesas-control.cambiar-mesa.modal', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionSecondary }}" data-workspace-modal data-modal-title="Cambiar mesa - {{ $referenciaSeleccionada }}" data-modal-size="lg" data-refresh-on-close="true">
                                    🔄 Cambiar mesa
                                </a>
                            @endif
                            <a href="{{ route('admin.mesas-control.cambiar-mesero.modal', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionSecondary }}" data-workspace-modal data-modal-title="Cambiar mesero - {{ $referenciaSeleccionada }}" data-modal-size="lg" data-refresh-on-close="true">
                                👤 Cambiar mesero
                            </a>
                            @if ($cuentaBloqueada)
                                <button type="button" disabled class="{{ $disabledAction }}">🔗 Juntar cuentas</button>
                            @else
                                <a href="{{ route('admin.mesas-control.juntar-cuentas.modal', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionSecondary }}" data-workspace-modal data-modal-title="Juntar cuentas - {{ $referenciaSeleccionada }}" data-modal-size="xl" data-refresh-on-close="true">
                                    🔗 Juntar cuentas
                                </a>
                            @endif
                            <a href="{{ route('admin.mesas-control.index', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionSecondary }}">
                                🔄 Actualizar
                            </a>
                            <a href="{{ route('caja.cobrar.modal', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionPay }}" data-workspace-modal data-modal-title="Cobrar - {{ $referenciaSeleccionada }}" data-modal-size="xl" data-refresh-on-close="true" data-requires-printed="{{ $cuentaBloqueada ? 'false' : 'true' }}" data-blocked-message="Mesa no impresa. Por favor, antes de cobrarla imprimela.">
                                💰 Cobrar
                            </a>
                            @if ($cuentaBloqueada)
                                <button type="button" class="{{ $actionWarning }}" data-reopen-button>🔓 Reabrir mesa</button>
                            @else
                                <a href="{{ route('caja.cobrar.modal', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionSecondary }}" data-workspace-modal data-modal-title="Dividir cuenta - {{ $referenciaSeleccionada }}" data-modal-size="xl" data-refresh-on-close="true" data-requires-printed="{{ $cuentaBloqueada ? 'false' : 'true' }}" data-blocked-message="Mesa no impresa. Por favor, antes de cobrarla imprimela.">
                                    ✂️ Dividir cuenta
                                </a>
                            @endif
                            </div>

                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @if ($cuentaBloqueada)
                                <button type="button" disabled class="{{ $disabledAction }}">🎁 Cortesia</button>
                            @else
                                <a href="{{ route('caja.cobrar.modal', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="{{ $actionWarning }}" data-workspace-modal data-modal-title="Cortesia - {{ $referenciaSeleccionada }}" data-modal-size="xl" data-refresh-on-close="true" data-requires-printed="{{ $cuentaBloqueada ? 'false' : 'true' }}" data-blocked-message="Mesa no impresa. Por favor, antes de cobrarla imprimela.">
                                    🎁 Cortesia
                                </a>
                            @endif
                            <form
                                method="POST"
                                action="{{ route('admin.mesas-control.aplicar-descuento-orden', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}"
                            >
                                @csrf
                                <input type="hidden" name="tipo_descuento" value="monto">
                                <input type="hidden" name="valor_descuento" value="{{ number_format((float) $ordenSeleccionada->descuento, 2, '.', '') }}">
                                <button
                                    type="button"
                                    @disabled($cuentaBloqueada)
                                    class="{{ $cuentaBloqueada ? $disabledAction : $actionWarning }}"
                                    data-discount-order-button
                                    data-current-discount="{{ number_format((float) $ordenSeleccionada->descuento, 2, '.', '') }}"
                                    data-max-discount="{{ number_format((float) $ordenSeleccionada->subtotal, 2, '.', '') }}"
                                >
                                    🏷️ Descuento cuenta
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.mesas-control.cancelar-orden', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" data-pretty-confirm data-pretty-title="Cancelar orden" data-pretty-message="Se cancelaran todos los productos y la mesa quedara libre. Continua solo si estas seguro." data-pretty-action="Cancelar orden">
                                @csrf
                                <input type="hidden" name="motivo" value="Cancelada desde control de administrador">
                                <button type="submit" @disabled($cuentaBloqueada) class="{{ $cuentaBloqueada ? $disabledAction : $actionDanger }}">
                                    🚫 Cancelar orden
                                </button>
                            </form>
                            </div>
                        </div>

                        <div class="rounded-xl border border-[#d9e5f3] bg-[#f8fbff] p-3">
                            <div class="flex items-center justify-between text-sm font-bold text-[#46648e]">
                                <span>Subtotal</span>
                                <span>${{ number_format((float) $ordenSeleccionada->subtotal, 2) }}</span>
                            </div>
                            @if ((float) $ordenSeleccionada->descuento > 0)
                                <div class="mt-1 flex items-center justify-between text-sm font-bold text-emerald-700">
                                    <span>Descuento</span>
                                    <span>-${{ number_format((float) $ordenSeleccionada->descuento, 2) }}</span>
                                </div>
                            @endif
                            <div class="mt-2 flex items-center justify-between border-t border-[#d9e5f3] pt-2 text-2xl font-black text-[#10264a]">
                                <span>Total</span>
                                <span>${{ number_format((float) $ordenSeleccionada->total, 2) }}</span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="row-span-3 grid min-h-0 place-items-center rounded-xl border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-8 text-center">
                        <div>
                            <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="mx-auto h-20 w-20 rounded-xl bg-black object-contain p-1">
                            <div class="mt-4 text-3xl font-black">Sin mesas ocupadas</div>
                            <div class="mt-2 text-sm font-bold text-[#5e7397]">Cuando un mesero abra una mesa, el administrador la vera aqui.</div>
                        </div>
                    </div>
                @endif
            </section>
        </main>
    </div>

    <div class="fixed inset-0 z-[130] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm" data-open-account-modal>
        <div class="grid min-h-full place-items-center">
            <form method="POST" action="{{ route('admin.mesas-control.cuentas.store', ['current_team' => $currentTeam]) }}" class="w-full max-w-lg rounded-2xl border border-white/80 bg-white p-5 text-[#10264a] shadow-[0_28px_70px_rgba(7,26,53,0.28)]">
                @csrf
                <h2 class="text-2xl font-black">Abrir cuenta sin mesa</h2>
                <p class="mt-1 text-sm font-bold text-[#52698f]">Funciona como una mesa virtual para consumo normal. Cocina y barra la veran como <strong>CUENTA SIN MESA</strong>. Para pedidos para llevar usa <strong>Servicio rapido</strong>.</p>
                <div class="mt-4 grid gap-3">
                    <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                        Nombre o referencia
                        <input name="cliente_nombre" required maxlength="120" placeholder="Cliente barra, Cuenta Juan..." class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black">
                    </label>
                    <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                        Mesero responsable
                        <select name="mesero_id" required class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black">
                            @foreach ($meseros as $mesero)
                                <option value="{{ $mesero->id }}">{{ $mesero->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                        Personas
                        <input name="numero_personas" type="number" min="1" max="99" value="1" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black">
                    </label>
                    <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                        Notas
                        <textarea name="notas" maxlength="255" rows="2" class="rounded-xl border border-[#d9e5f3] px-3 py-2 text-sm font-bold"></textarea>
                    </label>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <button type="button" class="h-12 rounded-xl border border-[#d9e5f3] bg-white text-sm font-black" data-open-account-close>✖️ Cerrar</button>
                    <button class="h-12 rounded-xl bg-[#10264a] text-sm font-black text-white">➕ Abrir cuenta</button>
                </div>
            </form>
        </div>
    </div>

    @if ($ordenSeleccionada)
        <div class="fixed inset-0 z-[130] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm" data-reprint-modal>
            <div class="grid min-h-full place-items-center">
                <form method="POST" action="{{ route('admin.mesas-control.reimprimir', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="w-full max-w-lg rounded-2xl border border-white/80 bg-white p-5 text-[#10264a] shadow-[0_28px_70px_rgba(7,26,53,0.28)]">
                    @csrf
                    <h2 class="text-2xl font-black">Reimprimir ticket</h2>
                    <p class="mt-1 text-sm font-bold text-[#52698f]">Requiere contraseña de administrador. La cuenta seguirá bloqueada.</p>
                    <div class="mt-4 grid gap-3">
                        <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                            Motivo
                            <select name="motivo" required class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black" data-reason-select>
                                <option>Ticket perdido</option>
                                <option>Ticket dañado</option>
                                <option>Impresora sin papel</option>
                                <option>Error de impresión</option>
                                <option>Solicitud del cliente</option>
                                <option>Otro</option>
                            </select>
                        </label>
                        <label class="grid hidden gap-1 text-xs font-black uppercase text-[#52698f]" data-reason-other-wrap>
                            Especifica motivo
                            <input name="motivo_otro" maxlength="255" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black" data-reason-other>
                        </label>
                        <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                            Usuario o correo del administrador
                            <input name="admin_login" type="text" required autocomplete="username" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black">
                        </label>
                        <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                            Contraseña administrador
                            <input name="admin_password" type="password" required autocomplete="current-password" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black">
                        </label>
                    </div>
                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <button type="button" class="h-12 rounded-xl border border-[#d9e5f3] bg-white text-sm font-black" data-reprint-close>✖️ Cerrar</button>
                        <button class="h-12 rounded-xl bg-[#10264a] text-sm font-black text-white">✅ Autorizar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="fixed inset-0 z-[130] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm" data-reopen-modal>
            <div class="grid min-h-full place-items-center">
                <form method="POST" action="{{ route('admin.mesas-control.reabrir', ['current_team' => $currentTeam, 'orden' => $ordenSeleccionada]) }}" class="w-full max-w-lg rounded-2xl border border-white/80 bg-white p-5 text-[#10264a] shadow-[0_28px_70px_rgba(7,26,53,0.28)]">
                    @csrf
                    <h2 class="text-2xl font-black">Reabrir mesa</h2>
                    <p class="mt-1 text-sm font-bold text-[#52698f]">Quita el bloqueo y permite modificar la cuenta nuevamente.</p>
                    <div class="mt-4 grid gap-3">
                        <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                            Motivo de reapertura
                            <textarea name="motivo" required maxlength="255" rows="3" class="rounded-xl border border-[#d9e5f3] px-3 py-2 text-sm font-bold"></textarea>
                        </label>
                        <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                            Usuario o correo del administrador
                            <input name="admin_login" type="text" required autocomplete="username" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black">
                        </label>
                        <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                            Contraseña administrador
                            <input name="admin_password" type="password" required autocomplete="current-password" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-sm font-black">
                        </label>
                    </div>
                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <button type="button" class="h-12 rounded-xl border border-[#d9e5f3] bg-white text-sm font-black" data-reopen-close>✖️ Cerrar</button>
                        <button class="h-12 rounded-xl bg-[#10264a] text-sm font-black text-white">🔓 Reabrir</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div
        class="fixed inset-0 z-[130] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm"
        data-cancel-product-modal
    >
        <div class="grid min-h-full place-items-center">
            <section class="w-full max-w-md rounded-2xl border border-white/80 bg-white p-5 text-[#10264a] shadow-[0_28px_70px_rgba(7,26,53,0.28)]">
                <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-red-50 text-2xl font-black text-red-600">!</div>
                <h2 class="mt-4 text-center text-2xl font-black">Cuantas desea cancelar</h2>
                <p class="mt-2 text-center text-sm font-bold leading-6 text-[#52698f]" data-cancel-product-copy>
                    Selecciona la cantidad que se quitara de este producto.
                </p>

                <label class="mt-5 block">
                    <span class="text-xs font-black uppercase tracking-wide text-[#5e7397]">Cantidad a cancelar</span>
                    <input
                        type="number"
                        inputmode="numeric"
                        min="1"
                        step="1"
                        value="1"
                        class="mt-2 h-12 w-full rounded-xl border border-[#d9e5f3] bg-white px-4 text-center text-2xl font-black text-[#10264a] outline-none focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10"
                        data-cancel-product-input
                    >
                </label>

                <p class="mt-2 text-center text-xs font-black text-red-600" data-cancel-product-error></p>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <button type="button" class="h-12 rounded-xl border border-[#d9e5f3] bg-white text-sm font-black text-[#10264a] active:scale-[0.98]" data-cancel-product-close>
                        ✖️ Cerrar
                    </button>
                    <button type="button" class="h-12 rounded-xl bg-red-600 text-sm font-black text-white shadow-[0_14px_28px_rgba(220,38,38,0.22)] active:scale-[0.98]" data-cancel-product-confirm>
                        ❌ Cancelar producto
                    </button>
                </div>
            </section>
        </div>
    </div>

    <div
        class="fixed inset-0 z-[130] hidden bg-[#071a35]/55 p-3 backdrop-blur-sm"
        data-discount-modal
    >
        <div class="grid min-h-full place-items-center">
            <section class="w-full max-w-md rounded-2xl border border-white/80 bg-white p-5 text-[#10264a] shadow-[0_28px_70px_rgba(7,26,53,0.28)]">
                <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-amber-50 text-2xl font-black text-amber-700">%</div>
                <h2 class="mt-4 text-center text-2xl font-black" data-discount-title>Aplicar descuento</h2>
                <p class="mt-2 text-center text-sm font-bold leading-6 text-[#52698f]" data-discount-copy>
                    Captura el descuento que se aplicara.
                </p>

                <div class="mt-5 grid grid-cols-2 gap-2">
                    <button type="button" class="h-11 rounded-xl bg-[#10264a] text-sm font-black text-white active:scale-[0.98]" data-discount-type="monto">
                        💵 Monto $
                    </button>
                    <button type="button" class="h-11 rounded-xl border border-[#d9e5f3] bg-white text-sm font-black text-[#154a9a] active:scale-[0.98]" data-discount-type="porcentaje">
                        % Porcentaje
                    </button>
                </div>

                <label class="mt-4 block">
                    <span class="text-xs font-black uppercase tracking-wide text-[#5e7397]" data-discount-label>Importe de descuento</span>
                    <input
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="0.01"
                        value="0"
                        class="mt-2 h-12 w-full rounded-xl border border-[#d9e5f3] bg-white px-4 text-center text-2xl font-black text-[#10264a] outline-none focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10"
                        data-discount-input
                    >
                </label>

                <p class="mt-2 text-center text-xs font-black text-red-600" data-discount-error></p>

                <div class="mt-5 grid grid-cols-2 gap-3">
                    <button type="button" class="h-12 rounded-xl border border-[#d9e5f3] bg-white text-sm font-black text-[#10264a] active:scale-[0.98]" data-discount-close>
                        ✖️ Cerrar
                    </button>
                    <button type="button" class="h-12 rounded-xl bg-[#087F5B] text-sm font-black text-white shadow-[0_14px_28px_rgba(8,127,91,0.20)] active:scale-[0.98]" data-discount-confirm>
                        ✅ Aplicar
                    </button>
                </div>
            </section>
        </div>
    </div>

    <div class="fixed inset-0 z-[140] hidden bg-[#071a35]/50 p-3 backdrop-blur-sm" data-workspace-modal-shell>
        <section
            class="mx-auto flex h-[min(92dvh,760px)] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-white/80 bg-white text-[#10264a] shadow-[0_28px_90px_rgba(7,26,53,0.34)]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="workspace-modal-title"
            data-workspace-modal-panel
        >
            <header class="flex h-14 shrink-0 items-center justify-between gap-3 border-b border-[#d9e5f3] bg-white px-4">
                <h2 id="workspace-modal-title" class="min-w-0 truncate text-base font-black" data-workspace-modal-title>Operacion</h2>
                <div class="flex shrink-0 items-center gap-2">
                    <button type="button" class="grid h-9 w-9 place-items-center rounded-lg border border-[#d9e5f3] bg-white text-lg font-black text-[#10264a] active:scale-95" data-workspace-modal-minimize aria-label="Minimizar">-</button>
                    <button type="button" class="grid h-9 w-9 place-items-center rounded-lg border border-[#d9e5f3] bg-white text-lg font-black text-[#10264a] active:scale-95" data-workspace-modal-maximize aria-label="Agrandar">□</button>
                    <button type="button" class="grid h-9 w-9 place-items-center rounded-lg border border-red-100 bg-red-50 text-lg font-black text-red-700 active:scale-95" data-workspace-modal-close aria-label="Cerrar">x</button>
                </div>
            </header>
            <div class="grid min-h-0 flex-1 bg-[#f8fbff]" data-workspace-modal-body>
                <div class="grid place-items-center p-6 text-sm font-black text-[#52698f]" data-workspace-modal-loading>Cargando...</div>
                <div class="hidden min-h-0 h-full" data-workspace-modal-content></div>
                <iframe class="hidden h-full w-full bg-white" title="Contenido de impresion o producto" data-workspace-modal-frame></iframe>
            </div>
            <footer class="flex h-12 shrink-0 items-center justify-between gap-3 border-t border-[#d9e5f3] bg-white px-4 text-xs font-black text-[#52698f]" data-workspace-modal-footer>
                <span>Comedor permanece abierto al fondo.</span>
                <button type="button" class="h-9 rounded-lg border border-[#d9e5f3] bg-white px-3 text-[#154a9a] active:scale-95" data-workspace-modal-close>Terminar</button>
            </footer>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const root = document.querySelector('[data-mesas-control]');
            if (!root) return;

            const stateUrl = root.dataset.stateUrl;
            const status = root.querySelector('[data-mesas-control-status]');
            const cancelModal = document.querySelector('[data-cancel-product-modal]');
            const cancelCopy = document.querySelector('[data-cancel-product-copy]');
            const cancelInput = document.querySelector('[data-cancel-product-input]');
            const cancelError = document.querySelector('[data-cancel-product-error]');
            const cancelClose = document.querySelector('[data-cancel-product-close]');
            const cancelConfirm = document.querySelector('[data-cancel-product-confirm]');
            const discountModal = document.querySelector('[data-discount-modal]');
            const discountTitle = document.querySelector('[data-discount-title]');
            const discountCopy = document.querySelector('[data-discount-copy]');
            const discountLabel = document.querySelector('[data-discount-label]');
            const discountInput = document.querySelector('[data-discount-input]');
            const discountError = document.querySelector('[data-discount-error]');
            const discountClose = document.querySelector('[data-discount-close]');
            const discountConfirm = document.querySelector('[data-discount-confirm]');
            const discountTypeButtons = Array.from(document.querySelectorAll('[data-discount-type]'));
            const openAccountModal = document.querySelector('[data-open-account-modal]');
            const reprintModal = document.querySelector('[data-reprint-modal]');
            const reopenModal = document.querySelector('[data-reopen-modal]');
            const reasonSelect = document.querySelector('[data-reason-select]');
            const reasonOtherWrap = document.querySelector('[data-reason-other-wrap]');
            const reasonOther = document.querySelector('[data-reason-other]');
            let cancelForm = null;
            let cancelMax = 1;
            let discountForm = null;
            let discountMax = 0;
            let discountType = 'monto';
            let signature = root.dataset.initialSignature || '';
            let loading = false;
            let realtimeBound = false;
            let pollTimer = null;
            const fallbackRefreshMs = @json((int) config('restaurant_realtime.fallback_poll_ms', 12000));
            const safetyRefreshMs = @json((int) config('restaurant_realtime.safety_poll_ms', 60000));
            const tableGrid = document.getElementById('admin-occupied-tables-grid');
            const tableCards = Array.from(document.querySelectorAll('[data-admin-table-card]'));
            const tablePagination = document.getElementById('admin-occupied-tables-pagination');
            const tablePageLabel = document.getElementById('admin-occupied-tables-page');
            const tablePrev = document.getElementById('admin-occupied-tables-prev');
            const tableNext = document.getElementById('admin-occupied-tables-next');
            const tablePageSize = 1000;
            let tablePage = 1;
            const workspaceModal = document.querySelector('[data-workspace-modal-shell]');
            const workspacePanel = document.querySelector('[data-workspace-modal-panel]');
            const workspaceTitle = document.querySelector('[data-workspace-modal-title]');
            const workspaceFrame = document.querySelector('[data-workspace-modal-frame]');
            const workspaceContent = document.querySelector('[data-workspace-modal-content]');
            const workspaceLoading = document.querySelector('[data-workspace-modal-loading]');
            const workspaceMinimize = document.querySelector('[data-workspace-modal-minimize]');
            const workspaceMaximize = document.querySelector('[data-workspace-modal-maximize]');
            let workspaceInvoker = null;
            let workspaceRefreshOnClose = false;
            let workspaceOpen = false;
            let workspaceMinimized = false;
            let workspaceMaximized = false;
            let productWorkspaceState = {
                view: 'categories',
                filter: 'todo',
                categoryId: null,
                search: '',
                reviewOpen: false,
                scrollTop: 0,
            };

            const openModal = (modal) => {
                modal?.classList.remove('hidden');
                document.documentElement.classList.add('overflow-hidden');
                document.body.classList.add('overflow-hidden');
                modal?.querySelector('input, select, textarea')?.focus();
            };

            const closeModal = (modal) => {
                modal?.classList.add('hidden');
                if (!workspaceOpen && !document.querySelector('.fixed.inset-0.z-\\[130\\]:not(.hidden)')) {
                    document.documentElement.classList.remove('overflow-hidden');
                    document.body.classList.remove('overflow-hidden');
                }
            };

            const setWorkspaceSize = (size) => {
                if (!workspacePanel) return;

                workspacePanel.classList.remove('max-w-3xl', 'max-w-5xl', 'max-w-7xl', 'h-[min(92dvh,760px)]', 'h-[calc(100dvh-1.5rem)]');
                workspacePanel.classList.add('h-[min(92dvh,760px)]');

                if (size === 'lg') {
                    workspacePanel.classList.add('max-w-3xl');
                    return;
                }

                if (size === 'fullscreen') {
                    workspacePanel.classList.remove('h-[min(92dvh,760px)]');
                    workspacePanel.classList.add('h-[calc(100dvh-1.5rem)]', 'max-w-7xl');
                    return;
                }

                workspacePanel.classList.add(size === 'xl' ? 'max-w-7xl' : 'max-w-5xl');
            };

            const applyWorkspaceState = () => {
                if (!workspacePanel || !workspaceModal) return;

                workspaceModal.classList.toggle('items-end', workspaceMinimized);
                workspaceModal.classList.toggle('p-0', workspaceMaximized);
                workspacePanel.classList.toggle('h-14', workspaceMinimized);
                workspacePanel.classList.toggle('max-w-md', workspaceMinimized);
                workspacePanel.classList.toggle('rounded-t-2xl', workspaceMinimized);
                workspacePanel.classList.toggle('h-[calc(100dvh-1.5rem)]', workspaceMaximized && !workspaceMinimized);
                workspacePanel.classList.toggle('max-w-none', workspaceMaximized && !workspaceMinimized);
                workspacePanel.classList.toggle('rounded-none', workspaceMaximized && !workspaceMinimized);
                workspaceFrame?.classList.toggle('hidden', workspaceMinimized || workspaceFrame.src === '' || workspaceFrame.src === 'about:blank');
                workspaceContent?.classList.toggle('hidden', workspaceMinimized || workspaceContent.innerHTML.trim() === '');
                workspaceLoading?.classList.toggle('hidden', workspaceMinimized || (workspaceContent?.innerHTML.trim() || !workspaceFrame?.classList.contains('hidden')));
                document.querySelector('[data-workspace-modal-footer]')?.classList.toggle('hidden', workspaceMinimized);
                document.querySelector('[data-workspace-modal-body]')?.classList.toggle('hidden', workspaceMinimized);
            };

            const runWorkspaceScripts = () => {
                workspaceContent?.querySelectorAll('script').forEach((oldScript) => {
                    const script = document.createElement('script');
                    Array.from(oldScript.attributes).forEach((attr) => script.setAttribute(attr.name, attr.value));
                    script.textContent = oldScript.textContent;
                    oldScript.replaceWith(script);
                });
            };

            const bindProductWorkspace = () => {
                const productRoot = workspaceContent?.querySelector('[data-modal-fragment="productos"]');
                if (!productRoot || productRoot.dataset.productsBound === '1') return;
                productRoot.dataset.productsBound = '1';

                const toolbar = productRoot.querySelector('[data-admin-catalog-toolbar]');
                const searchOpen = productRoot.querySelector('[data-admin-catalog-search-open]');
                const searchPanel = productRoot.querySelector('[data-admin-catalog-search-panel]');
                const searchClose = productRoot.querySelector('[data-admin-catalog-search-close]');
                const search = productRoot.querySelector('#admin-product-modal-search');
                const categoryView = productRoot.querySelector('[data-admin-category-view]');
                const productsView = productRoot.querySelector('[data-admin-products-view]');
                const searchView = productRoot.querySelector('[data-admin-search-view]');
                const searchResults = productRoot.querySelector('[data-admin-search-results]');
                const searchEmpty = productRoot.querySelector('[data-admin-search-empty]');
                const searchCount = productRoot.querySelector('[data-admin-search-count]');
                const feedback = productRoot.querySelector('[data-admin-product-feedback]');
                const catalogScroll = productRoot.querySelector('[data-admin-catalog-scroll]');
                const categoryTiles = Array.from(productRoot.querySelectorAll('[data-admin-category-tile]'));
                const productSections = Array.from(productRoot.querySelectorAll('[data-admin-product-section]'));
                const cards = Array.from(productRoot.querySelectorAll('[data-product-modal-card]'));
                const filters = Array.from(productRoot.querySelectorAll('[data-admin-catalog-filter]'));
                const backButton = productRoot.querySelector('[data-admin-category-back]');
                const activeCategoryName = productRoot.querySelector('[data-admin-active-category]');
                const review = productRoot.querySelector('[data-admin-order-review]');
                const reviewOpen = productRoot.querySelector('[data-admin-order-review-open]');
                const reviewClose = productRoot.querySelector('[data-admin-order-review-close]');
                const modifierModal = productRoot.querySelector('[data-admin-modifier-modal]');
                const modifierForm = productRoot.querySelector('[data-admin-modifier-form]');
                const modifierTitle = productRoot.querySelector('[data-admin-modifier-title]');
                const modifierPrice = productRoot.querySelector('[data-admin-modifier-price]');
                const modifierOptions = productRoot.querySelector('[data-admin-modifier-options]');
                const modifierQuantity = productRoot.querySelector('[data-admin-modifier-quantity]');
                const modifierNote = productRoot.querySelector('[data-admin-modifier-note]');
                const modifierError = productRoot.querySelector('[data-admin-modifier-error]');
                const modifierSubmit = productRoot.querySelector('[data-admin-modifier-submit]');
                const modifierCloseButtons = Array.from(productRoot.querySelectorAll('[data-admin-modifier-close], [data-admin-modifier-cancel]'));
                const modifierQtyButtons = Array.from(productRoot.querySelectorAll('[data-admin-modifier-qty]'));
                let activeFilter = productWorkspaceState.filter || 'todo';
                let activeForm = null;
                let activeModifiers = [];

                const money = (value) => new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(Number(value || 0));
                const normalize = (value) => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
                const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
                const rememberScroll = () => {
                    productWorkspaceState.scrollTop = catalogScroll?.scrollTop || 0;
                };

                const parseModifiers = (form) => {
                    try {
                        const parsed = JSON.parse(form.dataset.productModifiers || '[]');
                        return Array.isArray(parsed) ? parsed : [];
                    } catch (error) {
                        return [];
                    }
                };

                const switchView = (view) => {
                    categoryView?.classList.toggle('hidden', view !== 'categories');
                    productsView?.classList.toggle('hidden', view !== 'products');
                    searchView?.classList.toggle('hidden', view !== 'search');
                    review?.classList.add('hidden');
                    productWorkspaceState.view = view;
                    productWorkspaceState.reviewOpen = false;
                };

                const setFilterButtonState = () => {
                    filters.forEach((button) => {
                        const active = button.dataset.adminCatalogFilter === activeFilter;
                        button.classList.toggle('border-[#154a9a]', active);
                        button.classList.toggle('bg-[#154a9a]', active);
                        button.classList.toggle('text-white', active);
                        button.classList.toggle('border-[#d9e5f3]', !active);
                        button.classList.toggle('bg-white', !active);
                        button.classList.toggle('text-[#10264a]', !active);
                    });
                };

                const applyCategoryFilter = () => {
                    categoryTiles.forEach((tile) => {
                        const sections = String(tile.dataset.categorySections || '').split(' ');
                        tile.classList.toggle('hidden', activeFilter !== 'todo' && !sections.includes(activeFilter));
                    });
                    setFilterButtonState();
                };

                const openCategory = (categoryId) => {
                    let selectedName = 'Productos';
                    productSections.forEach((section) => {
                        const active = String(section.dataset.categoryId) === String(categoryId);
                        section.classList.toggle('hidden', !active);
                        if (active) selectedName = section.dataset.categoryName || selectedName;
                    });
                    if (activeCategoryName) activeCategoryName.textContent = selectedName;
                    productWorkspaceState.categoryId = String(categoryId);
                    switchView('products');
                };

                const openSearch = (reset = true) => {
                    toolbar?.classList.add('hidden');
                    searchOpen?.classList.add('hidden');
                    searchPanel?.classList.remove('hidden');
                    searchPanel?.classList.add('flex');
                    switchView('search');
                    if (search) {
                        search.value = reset ? '' : (productWorkspaceState.search || '');
                        search.focus();
                    }
                    renderSearch();
                };

                const closeSearch = () => {
                    toolbar?.classList.remove('hidden');
                    searchOpen?.classList.remove('hidden');
                    searchPanel?.classList.add('hidden');
                    searchPanel?.classList.remove('flex');
                    if (search) search.value = '';
                    productWorkspaceState.search = '';
                    switchView('categories');
                    applyCategoryFilter();
                };

                const submitCard = (form) => {
                    const modifiers = parseModifiers(form);
                    const needsOptions = modifiers.length > 0;
                    rememberScroll();
                    if (!needsOptions) {
                        form.requestSubmit();
                        return;
                    }
                    openModifierModal(form, modifiers);
                };

                const renderSearch = () => {
                    if (!searchResults) return;
                    const term = normalize(search?.value || '');
                    productWorkspaceState.search = search?.value || '';
                    searchResults.innerHTML = '';
                    if (!term) {
                        searchEmpty?.classList.add('hidden');
                        if (searchCount) searchCount.textContent = 'Escribe para buscar';
                        return;
                    }
                    const matches = cards.filter((form) => normalize(form.dataset.productName).includes(term)).slice(0, 40);
                    if (searchCount) searchCount.textContent = `${matches.length} resultado${matches.length === 1 ? '' : 's'}`;
                    searchEmpty?.classList.toggle('hidden', matches.length > 0);
                    matches.forEach((form) => {
                        const row = document.createElement('button');
                        row.type = 'button';
                        row.className = 'grid w-full grid-cols-[1fr_auto] gap-3 rounded-xl border border-[#d9e5f3] bg-white px-4 py-3 text-left shadow-sm active:scale-[0.99]';
                        row.dataset.searchProductId = form.dataset.productId || '';
                        row.innerHTML = '<span class="min-w-0"><span class="block truncate text-base font-black text-[#10264a]">' + escapeHtml(form.dataset.productTitle || 'Producto') + '</span><span class="mt-1 block truncate text-xs font-black uppercase text-[#5e7397]">' + escapeHtml(form.dataset.productCategory || '') + ' · ' + escapeHtml(form.dataset.productStation || '') + '</span></span><span class="self-center text-sm font-black text-[#154a9a]">' + money(form.dataset.productPrice || 0) + ' +</span>';
                        row.addEventListener('click', () => submitCard(form));
                        searchResults.appendChild(row);
                    });
                };

                const appendDynamicInput = (form, name, value) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    input.dataset.dynamicInput = 'true';
                    form.appendChild(input);
                };

                const modalQuantity = () => Math.max(1, Math.min(99, Math.floor(Number(modifierQuantity?.value || 1)) || 1));

                const selectedOptionIds = (modifier) => Array.from(modifierOptions?.querySelectorAll(`[data-modifier-id="${modifier.id}"] input:checked`) || []).map((input) => Number(input.value));

                const modifierTotal = () => {
                    const base = Number(activeForm?.dataset.productPrice || 0);
                    const optionDelta = activeModifiers.reduce((sum, modifier) => {
                        const selected = selectedOptionIds(modifier);
                        return sum + modifier.opciones.filter((option) => selected.includes(Number(option.id))).reduce((inner, option) => inner + Number(option.precio_delta || 0), 0);
                    }, 0);
                    return (base + optionDelta) * modalQuantity();
                };

                const updateModifierPrice = () => {
                    if (modifierQuantity) modifierQuantity.value = String(modalQuantity());
                    if (modifierPrice) modifierPrice.textContent = money(modifierTotal());
                    if (modifierSubmit) modifierSubmit.textContent = 'Agregar ' + money(modifierTotal());
                };

                const showModifierError = (message) => {
                    if (!modifierError) return;
                    modifierError.textContent = message;
                    modifierError.classList.remove('hidden');
                };

                const clearModifierError = () => {
                    modifierError?.classList.add('hidden');
                    if (modifierError) modifierError.textContent = '';
                };

                const openModifierModal = (form, modifiers) => {
                    activeForm = form;
                    activeModifiers = modifiers;
                    clearModifierError();
                    if (modifierTitle) modifierTitle.textContent = form.dataset.productTitle || 'Producto';
                    if (modifierQuantity) modifierQuantity.value = '1';
                    if (modifierNote) modifierNote.value = '';
                    if (modifierOptions) {
                        modifierOptions.innerHTML = modifiers.map((modifier) => {
                            const type = modifier.tipo === 'UNICA' ? 'radio' : 'checkbox';
                            const required = modifier.obligatorio ? '<span class="rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-black uppercase text-red-700">Requerido</span>' : '';
                            const help = modifier.max ? `Min ${Math.max(1, Number(modifier.min || 0))} · Max ${modifier.max}` : (modifier.obligatorio ? `Min ${Math.max(1, Number(modifier.min || 0))}` : 'Opcional');
                            const options = modifier.opciones.map((option) => '<label class="grid min-h-12 cursor-pointer grid-cols-[24px_1fr_auto] items-center gap-3 rounded-xl border border-[#d8e5f2] bg-white px-3 py-2 text-sm font-black"><input type="' + type + '" name="modifier-' + modifier.id + '" value="' + option.id + '" class="h-5 w-5 accent-[#154a9a]"><span class="min-w-0 break-words">' + escapeHtml(option.nombre) + '</span><span class="text-[#154a9a]">' + (Number(option.precio_delta || 0) > 0 ? '+' + money(option.precio_delta) : '') + '</span></label>').join('');
                            return '<section class="rounded-xl border border-[#d9e5f3] bg-[#f8fbff] p-3" data-modifier-id="' + modifier.id + '"><div class="mb-2 flex flex-wrap items-center justify-between gap-2"><div><div class="text-base font-black">' + escapeHtml(modifier.nombre) + '</div><div class="text-xs font-bold text-[#5e7397]">' + escapeHtml(help) + '</div></div>' + required + '</div><div class="grid gap-2">' + options + '</div></section>';
                        }).join('');
                    }
                    modifierModal?.classList.remove('hidden');
                    updateModifierPrice();
                };

                const closeModifierModal = () => {
                    modifierModal?.classList.add('hidden');
                    activeForm = null;
                    activeModifiers = [];
                };

                const submitModifier = () => {
                    if (!activeForm) return;
                    clearModifierError();
                    const quantity = modalQuantity();
                    for (const modifier of activeModifiers) {
                        const selected = selectedOptionIds(modifier);
                        const min = Math.max(1, Number(modifier.min || 0));
                        if (modifier.obligatorio && selected.length < min) {
                            showModifierError('Selecciona ' + modifier.nombre + '.');
                            return;
                        }
                        if (modifier.tipo === 'UNICA' && selected.length > 1) {
                            showModifierError(modifier.nombre + ' solo permite una opcion.');
                            return;
                        }
                        if (modifier.max && selected.length > Number(modifier.max)) {
                            showModifierError(modifier.nombre + ' permite maximo ' + modifier.max + ' opciones.');
                            return;
                        }
                    }
                    activeForm.querySelectorAll('[data-dynamic-input]').forEach((input) => input.remove());
                    const quantityInput = activeForm.querySelector('input[name="cantidad"]');
                    if (quantityInput) quantityInput.value = String(quantity);
                    for (let unitIndex = 0; unitIndex < quantity; unitIndex += 1) {
                        appendDynamicInput(activeForm, 'modificadores_unidades[' + unitIndex + '][__present]', '1');
                        const note = (modifierNote?.value || '').trim();
                        if (note !== '') appendDynamicInput(activeForm, 'observaciones_unidades[' + unitIndex + ']', note);
                        activeModifiers.forEach((modifier) => {
                            selectedOptionIds(modifier).forEach((optionId) => {
                                appendDynamicInput(activeForm, 'modificadores_unidades[' + unitIndex + '][' + modifier.id + '][]', String(optionId));
                            });
                        });
                    }
                    activeForm.dataset.modifiersReady = '1';
                    const formToSubmit = activeForm;
                    closeModifierModal();
                    formToSubmit.requestSubmit();
                };

                filters.forEach((button) => {
                    button.addEventListener('click', () => {
                        activeFilter = button.dataset.adminCatalogFilter || 'todo';
                        productWorkspaceState.filter = activeFilter;
                        productWorkspaceState.categoryId = null;
                        applyCategoryFilter();
                        switchView('categories');
                    });
                });
                categoryTiles.forEach((tile) => tile.addEventListener('click', () => openCategory(tile.dataset.categoryId)));
                backButton?.addEventListener('click', () => {
                    productWorkspaceState.categoryId = null;
                    switchView('categories');
                    applyCategoryFilter();
                });
                searchOpen?.addEventListener('click', () => openSearch(true));
                searchClose?.addEventListener('click', closeSearch);
                search?.addEventListener('input', () => window.setTimeout(renderSearch, 80));
                cards.forEach((card) => {
                    card.addEventListener('click', (event) => {
                        if (event.target.closest('button, a, input, textarea, select, label')) return;
                        submitCard(card);
                    });
                });
                reviewOpen?.addEventListener('click', () => {
                    review?.classList.remove('hidden');
                    productWorkspaceState.reviewOpen = true;
                });
                reviewClose?.addEventListener('click', () => {
                    review?.classList.add('hidden');
                    productWorkspaceState.reviewOpen = false;
                });
                modifierOptions?.addEventListener('change', updateModifierPrice);
                modifierQuantity?.addEventListener('input', updateModifierPrice);
                modifierQtyButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        if (!modifierQuantity) return;
                        modifierQuantity.value = String(Math.max(1, Math.min(99, modalQuantity() + Number(button.dataset.adminModifierQty || 0))));
                        updateModifierPrice();
                    });
                });
                modifierCloseButtons.forEach((button) => button.addEventListener('click', closeModifierModal));
                modifierModal?.addEventListener('click', (event) => {
                    if (event.target === modifierModal) closeModifierModal();
                });
                modifierForm?.addEventListener('submit', (event) => {
                    event.preventDefault();
                    submitModifier();
                });

                catalogScroll?.addEventListener('scroll', () => {
                    productWorkspaceState.scrollTop = catalogScroll.scrollTop;
                }, { passive: true });

                const shouldRestoreReview = productWorkspaceState.reviewOpen;

                applyCategoryFilter();
                if (productWorkspaceState.view === 'search') {
                    openSearch(false);
                } else if (productWorkspaceState.view === 'products' && productWorkspaceState.categoryId) {
                    openCategory(productWorkspaceState.categoryId);
                } else {
                    switchView('categories');
                }
                if (shouldRestoreReview) {
                    review?.classList.remove('hidden');
                    productWorkspaceState.reviewOpen = true;
                }
                if (feedback && !feedback.classList.contains('hidden')) {
                    window.setTimeout(() => feedback.classList.add('hidden'), 1800);
                }
                window.requestAnimationFrame(() => {
                    if (catalogScroll) catalogScroll.scrollTop = productWorkspaceState.scrollTop || 0;
                });
            };

            const loadWorkspaceFragment = async (url, options = {}) => {
                if (!workspaceContent || !workspaceLoading) return;

                workspaceLoading.textContent = 'Cargando...';
                workspaceLoading.classList.remove('hidden');
                workspaceContent.classList.add('hidden');

                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                    credentials: 'same-origin',
                });
                const html = await response.text();
                if (!response.ok) {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const message = doc.querySelector('.text-red-700, [data-workspace-form-error], body')?.textContent?.trim()
                        || 'No se pudo cargar el modal.';
                    throw new Error(message);
                }
                if (response.redirected && !response.url.includes('/productos') && !response.url.includes('/cobrar') && !response.url.includes('/cambiar-mesa') && !response.url.includes('/cambiar-mesero') && !response.url.includes('/juntar-cuentas')) {
                    throw new Error('La sesion redirigio la solicitud del modal.');
                }
                workspaceContent.innerHTML = html;
                workspaceLoading.classList.add('hidden');
                workspaceContent.classList.remove('hidden');
                runWorkspaceScripts();
                bindProductWorkspace();
                bindWorkspaceForms();
                if (!options.preserveProductState) {
                    workspaceContent.querySelector('input, select, textarea, button')?.focus();
                }
                applyWorkspaceState();
            };

            const bindWorkspaceForms = () => {
                workspaceContent?.querySelectorAll('[data-workspace-async-form]').forEach((form) => {
                    if (form.dataset.bound === '1') return;
                    form.dataset.bound = '1';
                    form.addEventListener('submit', async (event) => {
                        const productRoot = form.closest('[data-modal-fragment="productos"]');
                        if (productRoot) {
                            const catalogScroll = productRoot.querySelector('[data-admin-catalog-scroll]');
                            const searchInput = productRoot.querySelector('#admin-product-modal-search');
                            const review = productRoot.querySelector('[data-admin-order-review]');
                            const searchView = productRoot.querySelector('[data-admin-search-view]');
                            const productsView = productRoot.querySelector('[data-admin-products-view]');

                            productWorkspaceState.scrollTop = catalogScroll?.scrollTop || productWorkspaceState.scrollTop || 0;
                            productWorkspaceState.search = searchInput?.value || productWorkspaceState.search || '';
                            productWorkspaceState.reviewOpen = Boolean(review && !review.classList.contains('hidden'));
                            if (searchView && !searchView.classList.contains('hidden')) {
                                productWorkspaceState.view = 'search';
                            } else if (productsView && !productsView.classList.contains('hidden')) {
                                productWorkspaceState.view = 'products';
                            }
                        }

                        let modifiers = [];
                        try {
                            const parsedModifiers = JSON.parse(form.dataset.productModifiers || '[]');
                            modifiers = Array.isArray(parsedModifiers) ? parsedModifiers : [];
                        } catch (error) {
                            modifiers = [];
                        }

                        if (modifiers.length > 0 && form.dataset.modifiersReady !== '1') {
                            event.preventDefault();
                            setStatus('Configura las opciones del producto antes de agregarlo.', 'error');
                            form.classList.add('ring-4', 'ring-red-200');
                            window.setTimeout(() => form.classList.remove('ring-4', 'ring-red-200'), 1600);
                            return;
                        }

                        event.preventDefault();
                        if (form.dataset.modifiersReady === '1') {
                            delete form.dataset.modifiersReady;
                        }

                        const submitter = form.querySelector('button[type="submit"]');
                        const errorBox = form.querySelector('[data-workspace-form-error]');
                        const previousText = submitter?.textContent;
                        if (submitter) {
                            submitter.disabled = true;
                            submitter.textContent = 'Procesando...';
                        }
                        errorBox?.classList.add('hidden');
                        try {
                            const formData = new FormData(form);
                            const productFragmentForm = Boolean(productRoot);
                            if (productFragmentForm && !formData.has('modal')) {
                                formData.append('modal', '1');
                            }

                            const response = await fetch(form.action, {
                                method: (form.method || 'POST').toUpperCase(),
                                body: formData,
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'text/html',
                                },
                                credentials: 'same-origin',
                            });
                            if (!response.ok) {
                                const html = await response.text();
                                const doc = new DOMParser().parseFromString(html, 'text/html');
                                const message = doc.querySelector('.text-red-700, [data-workspace-form-error]')?.textContent?.trim()
                                    || 'No se pudo completar la operacion.';
                                if (errorBox) {
                                    errorBox.textContent = message;
                                    errorBox.classList.remove('hidden');
                                }
                                return;
                            }
                            if (form.dataset.workspaceSuccess) {
                                closeWorkspaceModal(true);
                                return;
                            }
                            await loadWorkspaceFragment(response.redirected ? response.url : (workspaceInvoker?.href || window.location.href), { preserveProductState: productFragmentForm });
                        } catch (error) {
                            if (errorBox) {
                                errorBox.textContent = 'No se pudo conectar con el servidor.';
                                errorBox.classList.remove('hidden');
                            }
                        } finally {
                            if (submitter) {
                                submitter.disabled = false;
                                submitter.textContent = previousText;
                            }
                        }
                    });
                });
            };

            const openWorkspaceModal = async (trigger) => {
                if (!workspaceModal || !workspaceFrame || !workspaceLoading || !workspaceContent) return;

                if (trigger.dataset.requiresPrinted === 'true') {
                    setStatus(trigger.dataset.blockedMessage || 'Mesa no impresa. Por favor, antes de cobrarla imprimela.', 'error');
                    trigger.classList.add('ring-4', 'ring-red-200');
                    window.setTimeout(() => trigger.classList.remove('ring-4', 'ring-red-200'), 1800);
                    return;
                }

                workspaceInvoker = trigger;
                workspaceRefreshOnClose = trigger.dataset.refreshOnClose === 'true';
                workspaceOpen = true;
                workspaceMinimized = false;
                workspaceMaximized = trigger.dataset.modalSize === 'fullscreen';
                setWorkspaceSize(trigger.dataset.modalSize || 'xl');

                if (workspaceTitle) {
                    workspaceTitle.textContent = trigger.dataset.modalTitle || trigger.textContent.trim() || 'Operacion';
                }

                workspaceFrame.classList.add('hidden');
                workspaceFrame.src = 'about:blank';
                workspaceContent.classList.add('hidden');
                workspaceContent.innerHTML = '';
                workspaceLoading.textContent = 'Cargando...';
                workspaceLoading.classList.remove('hidden');
                workspaceModal.classList.remove('hidden');
                document.documentElement.classList.add('overflow-hidden');
                document.body.classList.add('overflow-hidden');
                applyWorkspaceState();
                workspaceMinimize?.focus();

                if (trigger.dataset.allowIframe === 'true') {
                    workspaceFrame.src = trigger.href;
                    return;
                }

                try {
                    await loadWorkspaceFragment(trigger.href);
                } catch (error) {
                    console.error(error);
                    workspaceLoading.textContent = error?.message || 'No se pudo cargar esta operacion. Cierra y vuelve a intentar.';
                    setStatus(workspaceLoading.textContent, 'error');
                }
            };

            const closeWorkspaceModal = (forceRefresh = false) => {
                if (!workspaceModal || !workspaceFrame) return;

                workspaceModal.classList.add('hidden');
                workspaceFrame.src = 'about:blank';
                if (workspaceContent) workspaceContent.innerHTML = '';
                workspaceOpen = false;
                workspaceMinimized = false;
                workspaceMaximized = false;
                document.documentElement.classList.remove('overflow-hidden');
                document.body.classList.remove('overflow-hidden');
                workspaceInvoker?.focus();

                if (forceRefresh || workspaceRefreshOnClose) {
                    window.location.reload();
                }
            };

            workspaceFrame?.addEventListener('load', () => {
                workspaceLoading?.classList.add('hidden');
                workspaceFrame.classList.remove('hidden');
            });

            document.querySelectorAll('[data-workspace-modal]').forEach((trigger) => {
                trigger.addEventListener('click', (event) => {
                    event.preventDefault();
                    openWorkspaceModal(trigger);
                });
            });

            document.querySelectorAll('[data-workspace-modal-close]').forEach((button) => {
                button.addEventListener('click', closeWorkspaceModal);
            });

            workspaceMinimize?.addEventListener('click', () => {
                workspaceMinimized = !workspaceMinimized;
                applyWorkspaceState();
            });

            workspaceMaximize?.addEventListener('click', () => {
                workspaceMinimized = false;
                workspaceMaximized = !workspaceMaximized;
                applyWorkspaceState();
            });

            workspaceModal?.addEventListener('click', (event) => {
                if (event.target === workspaceModal) {
                    closeWorkspaceModal();
                }
            });

            document.querySelector('[data-open-account-button]')?.addEventListener('click', () => openModal(openAccountModal));
            document.querySelector('[data-open-account-close]')?.addEventListener('click', () => closeModal(openAccountModal));
            document.querySelector('[data-reprint-button]')?.addEventListener('click', () => openModal(reprintModal));
            document.querySelector('[data-reprint-close]')?.addEventListener('click', () => closeModal(reprintModal));
            document.querySelector('[data-reopen-button]')?.addEventListener('click', () => openModal(reopenModal));
            document.querySelector('[data-reopen-close]')?.addEventListener('click', () => closeModal(reopenModal));

            [openAccountModal, reprintModal, reopenModal].forEach((modal) => {
                modal?.addEventListener('click', (event) => {
                    if (event.target === modal) {
                        closeModal(modal);
                    }
                });
            });

            reasonSelect?.addEventListener('change', () => {
                const isOther = reasonSelect.value === 'Otro';
                reasonOtherWrap?.classList.toggle('hidden', !isOther);
                if (reasonOther) {
                    reasonOther.required = isOther;
                    if (!isOther) {
                        reasonOther.value = '';
                    }
                }
            });

            const renderTablePagination = () => {
                const totalPages = Math.max(1, Math.ceil(tableCards.length / tablePageSize));
                tablePage = Math.min(Math.max(1, tablePage), totalPages);
                const start = (tablePage - 1) * tablePageSize;
                const end = start + tablePageSize;

                tableCards.forEach((card, index) => {
                    card.classList.toggle('hidden', index < start || index >= end);
                });

                tablePagination?.classList.toggle('hidden', tableCards.length <= tablePageSize);

                if (tablePageLabel) {
                    tablePageLabel.textContent = tablePage + ' / ' + totalPages;
                }

                if (tablePrev) {
                    tablePrev.disabled = tablePage <= 1;
                }

                if (tableNext) {
                    tableNext.disabled = tablePage >= totalPages;
                }
            };

            tablePrev?.addEventListener('click', () => {
                tablePage -= 1;
                renderTablePagination();
                tableGrid?.scrollTo({ top: 0, behavior: 'smooth' });
            });

            tableNext?.addEventListener('click', () => {
                tablePage += 1;
                renderTablePagination();
                tableGrid?.scrollTo({ top: 0, behavior: 'smooth' });
            });

            const setStatus = (text, tone = 'ok') => {
                if (!status) return;
                status.textContent = text;
                status.classList.toggle('text-emerald-700', tone === 'ok');
                status.classList.toggle('text-amber-700', tone === 'warning');
                status.classList.toggle('text-red-700', tone === 'error');
            };

            const checkMesas = async () => {
                if (loading || !stateUrl) return;
                loading = true;

                try {
                    const response = await fetch(stateUrl, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        setStatus('No se pudo revisar mesas', 'warning');
                        return;
                    }

                    const data = await response.json();

                    if (signature && data.signature && data.signature !== signature) {
                        setStatus('Cambio detectado, actualizando...', 'warning');
                        window.location.reload();
                        return;
                    }

                    signature = data.signature || signature;
                    setStatus(`Actualizado - ${data.total_mesas || 0} mesas ocupadas`, 'ok');
                } catch (error) {
                    setStatus('Esperando conexion para actualizar', 'error');
                } finally {
                    loading = false;
                }
            };

            const realtimeConnected = () => Boolean(window.restaurantRealtimeConnected?.());

            const bindRealtime = () => {
                if (realtimeBound || !window.Echo) return false;

                try {
                    const listen = window.restaurantRealtimeListen || ((channel, event, scope, handler) => {
                        window.Echo.channel(channel).listen(event, handler);
                    });

                    listen('restaurant.mesas', '.restaurant.updated', 'admin-mesas-index', () => {
                        checkMesas();
                    });

                    realtimeBound = true;
                    return true;
                } catch (error) {
                    return false;
                }
            };

            const schedulePanelPoll = () => {
                if (pollTimer) clearTimeout(pollTimer);
                const delay = realtimeConnected() ? safetyRefreshMs : fallbackRefreshMs;
                pollTimer = setTimeout(async () => {
                    if (!document.hidden) {
                        await checkMesas();
                    }
                    schedulePanelPoll();
                }, delay);
            };

            window.addEventListener('restaurant:realtime-state', (event) => {
                bindRealtime();
                if (event.detail?.connected) {
                    checkMesas();
                }
                schedulePanelPoll();
            });

            renderTablePagination();

            const closeCancelModal = () => {
                cancelForm = null;
                cancelMax = 1;
                cancelError.textContent = '';
                cancelModal.classList.add('hidden');
            };

            document.querySelectorAll('[data-cancel-product-button]').forEach((button) => {
                button.addEventListener('click', () => {
                    cancelForm = button.closest('form');
                    cancelMax = Number(button.dataset.maxQuantity || 1);
                    const productName = button.dataset.productName || 'este producto';

                    cancelCopy.textContent = `Selecciona cuantas unidades deseas cancelar de ${productName}. Disponible: ${cancelMax}.`;
                    cancelInput.max = String(cancelMax);
                    cancelInput.step = '1';
                    cancelInput.value = String(cancelMax);
                    cancelError.textContent = '';
                    cancelModal.classList.remove('hidden');
                    cancelInput.focus();
                    cancelInput.select();
                });
            });

            cancelClose?.addEventListener('click', closeCancelModal);
            cancelModal?.addEventListener('click', (event) => {
                if (event.target === cancelModal) {
                    closeCancelModal();
                }
            });

            cancelConfirm?.addEventListener('click', () => {
                if (!cancelForm) return;

                const rawQuantity = String(cancelInput.value || '').trim();
                const quantity = Number.parseInt(rawQuantity || '0', 10);

                if (!/^\d+$/.test(rawQuantity) || !Number.isInteger(quantity) || quantity <= 0) {
                    cancelError.textContent = 'Captura una cantidad entera valida.';
                    return;
                }

                if (quantity > cancelMax) {
                    cancelError.textContent = `Solo puedes cancelar hasta ${cancelMax}.`;
                    return;
                }

                const quantityField = cancelForm.querySelector('input[name="cantidad_cancelar"]');
                quantityField.value = String(quantity);
                HTMLFormElement.prototype.submit.call(cancelForm);
            });

            const paintDiscountType = () => {
                discountTypeButtons.forEach((button) => {
                    const active = button.dataset.discountType === discountType;
                    button.classList.toggle('bg-[#10264a]', active);
                    button.classList.toggle('text-white', active);
                    button.classList.toggle('border', !active);
                    button.classList.toggle('border-[#d9e5f3]', !active);
                    button.classList.toggle('bg-white', !active);
                    button.classList.toggle('text-[#154a9a]', !active);
                });

                if (discountLabel) {
                    discountLabel.textContent = discountType === 'porcentaje'
                        ? 'Porcentaje de descuento'
                        : 'Importe de descuento';
                }

                if (discountInput) {
                    discountInput.max = discountType === 'porcentaje' ? '100' : String(discountMax);
                    discountInput.step = discountType === 'porcentaje' ? '1' : '0.01';
                }
            };

            const closeDiscountModal = () => {
                discountForm = null;
                discountMax = 0;
                discountType = 'monto';
                discountError.textContent = '';
                discountModal.classList.add('hidden');
            };

            const openDiscountModal = (button, title) => {
                discountForm = button.closest('form');
                discountMax = Number(button.dataset.maxDiscount || 0);
                discountType = 'monto';
                discountTitle.textContent = title;
                discountCopy.textContent = button.dataset.productName
                    ? `Descuento para ${button.dataset.productName}. Maximo $${discountMax.toFixed(2)}.`
                    : `Descuento para la cuenta completa. Maximo $${discountMax.toFixed(2)}.`;
                discountInput.value = button.dataset.currentDiscount || '0';
                discountError.textContent = '';
                paintDiscountType();
                discountModal.classList.remove('hidden');
                discountInput.focus();
                discountInput.select();
            };

            document.querySelectorAll('[data-discount-product-button]').forEach((button) => {
                button.addEventListener('click', () => openDiscountModal(button, 'Descuento de producto'));
            });

            document.querySelectorAll('[data-discount-order-button]').forEach((button) => {
                button.addEventListener('click', () => openDiscountModal(button, 'Descuento de cuenta'));
            });

            discountTypeButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    discountType = button.dataset.discountType || 'monto';
                    discountInput.value = discountType === 'porcentaje' ? '0' : discountInput.value;
                    discountError.textContent = '';
                    paintDiscountType();
                    discountInput.focus();
                    discountInput.select();
                });
            });

            discountClose?.addEventListener('click', closeDiscountModal);
            discountModal?.addEventListener('click', (event) => {
                if (event.target === discountModal) {
                    closeDiscountModal();
                }
            });

            discountConfirm?.addEventListener('click', () => {
                if (!discountForm) return;

                const value = Number.parseFloat(String(discountInput.value || '').trim());

                if (!Number.isFinite(value) || value < 0) {
                    discountError.textContent = 'Captura un descuento valido.';
                    return;
                }

                if (discountType === 'porcentaje' && value > 100) {
                    discountError.textContent = 'El porcentaje no puede ser mayor a 100.';
                    return;
                }

                if (discountType === 'monto' && value > discountMax) {
                    discountError.textContent = `El descuento maximo es $${discountMax.toFixed(2)}.`;
                    return;
                }

                discountForm.querySelector('input[name="tipo_descuento"]').value = discountType;
                discountForm.querySelector('input[name="valor_descuento"]').value = String(value);
                HTMLFormElement.prototype.submit.call(discountForm);
            });

            document.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;

                if (workspaceOpen) {
                    event.preventDefault();
                    closeWorkspaceModal();
                    return;
                }

                [openAccountModal, reprintModal, reopenModal, cancelModal, discountModal].forEach((modal) => {
                    if (modal && !modal.classList.contains('hidden')) {
                        closeModal(modal);
                    }
                });
            });

            setTimeout(checkMesas, 1500);
            bindRealtime();
            setTimeout(bindRealtime, 1200);
            schedulePanelPoll();
        });
    </script>
</x-layouts::app>
