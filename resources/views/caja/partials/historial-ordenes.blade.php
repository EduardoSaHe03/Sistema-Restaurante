@php
    $fechaCarbon = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $fecha)->locale('es');
    $hoy = now()->toDateString();
    $paginaActual = $ordenesCobradas->currentPage();
    $ultimaPagina = $ordenesCobradas->lastPage();
    $paginaInicio = max(1, min($paginaActual - 2, max(1, $ultimaPagina - 4)));
    $paginaFin = min($ultimaPagina, $paginaInicio + 4);
@endphp

<div class="space-y-5" data-history-panel data-history-base-url="{{ route('caja.historial', ['current_team' => $currentTeam]) }}">
    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-[#dbe7f4] bg-[#f7faff] p-4">
            <div class="text-[11px] font-black uppercase tracking-[0.08em] text-[#6d82a5]">Ordenes</div>
            <div class="mt-2 text-3xl font-black text-[#10264a]">{{ number_format((int) data_get($resumen, 'ordenes', 0)) }}</div>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
            <div class="text-[11px] font-black uppercase tracking-[0.08em] text-emerald-700">Total cobrado</div>
            <div class="mt-2 text-3xl font-black text-emerald-800">${{ number_format((float) data_get($resumen, 'total_cobrado', 0), 2) }}</div>
        </div>
        <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
            <div class="text-[11px] font-black uppercase tracking-[0.08em] text-sky-700">Efectivo</div>
            <div class="mt-2 text-3xl font-black text-sky-800">${{ number_format((float) data_get($resumen, 'efectivo', 0), 2) }}</div>
        </div>
        <div class="rounded-2xl border border-violet-100 bg-violet-50 p-4">
            <div class="text-[11px] font-black uppercase tracking-[0.08em] text-violet-700">Tarjeta / otros</div>
            <div class="mt-2 text-3xl font-black text-violet-800">${{ number_format((float) data_get($resumen, 'otros', 0), 2) }}</div>
        </div>
    </section>

    <form action="{{ route('caja.historial', ['current_team' => $currentTeam]) }}" method="GET" class="rounded-2xl border border-[#dbe7f4] bg-[#f8fbff] p-4" data-history-filters>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-xs font-black uppercase tracking-[0.08em] text-[#6d82a5]">Fecha consultada</div>
                <div class="mt-1 text-lg font-black text-[#10264a]">{{ ucfirst($fechaCarbon->translatedFormat('d \d\e F \d\e Y')) }}</div>
            </div>
            <button type="button" class="h-11 rounded-xl border border-[#c9d8ec] bg-white px-4 text-sm font-black text-[#154a9a] shadow-sm active:scale-[0.98]" data-history-today data-today="{{ $hoy }}">
                {{ $fecha === $hoy ? 'Hoy' : 'Volver a hoy' }}
            </button>
        </div>

        <div class="mt-4 grid gap-3 lg:grid-cols-[190px_minmax(220px,1fr)_190px_190px_auto]">
            <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-[#52698f]">
                Fecha
                <input type="date" name="fecha" value="{{ $fecha }}" class="h-12 rounded-xl border border-[#cfdceb] bg-white px-3 text-base font-black normal-case text-[#10264a] outline-none focus:border-[#154a9a] focus:ring-2 focus:ring-[#154a9a]/15" data-history-auto>
            </label>

            <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-[#52698f]">
                Buscar orden
                <input type="search" name="buscar" value="{{ $buscar }}" placeholder="Folio, pago, mesa o cliente..." autocomplete="off" class="h-12 rounded-xl border border-[#cfdceb] bg-white px-3 text-base font-bold normal-case text-[#10264a] outline-none placeholder:font-semibold placeholder:text-[#8a9bb6] focus:border-[#154a9a] focus:ring-2 focus:ring-[#154a9a]/15" data-history-search>
            </label>

            <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-[#52698f]">
                Tipo
                <select name="tipo" class="h-12 rounded-xl border border-[#cfdceb] bg-white px-3 text-sm font-black normal-case text-[#10264a] outline-none focus:border-[#154a9a]" data-history-auto>
                    <option value="TODOS" @selected($tipo === 'TODOS')>Todos</option>
                    <option value="MESA" @selected($tipo === 'MESA')>Mesa</option>
                    <option value="SERVICIO_RAPIDO" @selected($tipo === 'SERVICIO_RAPIDO')>Servicio rapido</option>
                    <option value="ORDEN_PARA_LLEVAR" @selected($tipo === 'ORDEN_PARA_LLEVAR')>Orden para llevar</option>
                    <option value="CUENTA_SIN_MESA" @selected($tipo === 'CUENTA_SIN_MESA')>Cuenta sin mesa</option>
                </select>
            </label>

            <label class="grid gap-1 text-xs font-black uppercase tracking-wide text-[#52698f]">
                Metodo de pago
                <select name="metodo" class="h-12 rounded-xl border border-[#cfdceb] bg-white px-3 text-sm font-black normal-case text-[#10264a] outline-none focus:border-[#154a9a]" data-history-auto>
                    <option value="TODOS" @selected($metodo === 'TODOS')>Todos</option>
                    <option value="EFECTIVO" @selected($metodo === 'EFECTIVO')>Efectivo</option>
                    <option value="TARJETA" @selected($metodo === 'TARJETA')>Tarjeta</option>
                    <option value="TRANSFERENCIA" @selected($metodo === 'TRANSFERENCIA')>Transferencia</option>
                    <option value="MIXTO" @selected($metodo === 'MIXTO')>Mixto</option>
                </select>
            </label>

            <button type="submit" class="self-end h-12 rounded-xl bg-[#10264a] px-5 text-sm font-black text-white shadow-[0_10px_22px_rgba(16,38,74,0.18)] active:scale-[0.98]">
                Consultar
            </button>
        </div>
    </form>

    @if ($ordenesCobradas->count())
        <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($ordenesCobradas as $orden)
                @php
                    $pagosOrden = $orden->pagos->where('estado', 'REGISTRADO')->values();
                    $ultimoPago = $pagosOrden->sortByDesc(fn ($pago) => $pago->pagado_at?->timestamp ?? 0)->first();
                    $detallesPago = $pagosOrden->flatMap(fn ($pago) => $pago->detalles);
                    $metodosNombres = $detallesPago
                        ->map(fn ($detalle) => $detalle->metodoPago?->nombre)
                        ->filter()
                        ->unique()
                        ->values();
                    $metodoEtiqueta = $metodosNombres->count() > 1 ? 'Mixto' : ($metodosNombres->first() ?? 'Sin metodo');
                    $ticketsOrden = $pagosOrden->flatMap(fn ($pago) => $pago->tickets);
                    $ticketPrincipal = $ticketsOrden->where('tipo', 'ORIGINAL')->sortByDesc('id')->first()
                        ?? $ticketsOrden->sortByDesc('id')->first();
                    $tipoEtiqueta = $orden->mesa
                        ? 'MESA '.$orden->mesa->numero
                        : match ($orden->tipo_servicio) {
                            'PARA_LLEVAR' => 'SERVICIO RAPIDO',
                            'SERVICIO_A_DOMICILIO' => 'ORDEN A DOMICILIO',
                            'RECOGER_EN_SUCURSAL' => 'ORDEN PARA RECOGER',
                            'COMER_EN_RESTAURANTE' => 'CUENTA SIN MESA',
                            default => strtoupper($orden->etiquetaUbicacion()),
                        };
                    $esDomicilio = in_array($orden->tipo_servicio, ['SERVICIO_A_DOMICILIO', 'RECOGER_EN_SUCURSAL'], true);
                @endphp

                <article class="flex min-h-[292px] flex-col rounded-2xl border border-[#dbe7f4] bg-white p-4 shadow-[0_10px_28px_rgba(16,38,74,0.08)] transition hover:-translate-y-0.5 hover:shadow-[0_16px_36px_rgba(16,38,74,0.12)]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="truncate text-lg font-black text-[#10264a]">{{ $tipoEtiqueta }}</div>
                            <div class="mt-1 truncate text-xs font-black text-[#6d82a5]">{{ $orden->folio }}</div>
                        </div>
                        <div class="shrink-0 rounded-full bg-[#eef4fb] px-3 py-1 text-xs font-black text-[#31527f]">
                            {{ $orden->cerrada_at?->format('g:i A') ?? $ultimoPago?->pagado_at?->format('g:i A') ?? '--:--' }}
                        </div>
                    </div>

                    <div class="mt-3 rounded-xl bg-[#f8fbff] p-3">
                        <div class="text-xs font-black uppercase text-[#6d82a5]">Pago</div>
                        <div class="mt-1 truncate text-sm font-black text-[#10264a]">
                            {{ $ultimoPago?->folio ?? 'Sin folio de pago' }}
                            @if ($pagosOrden->count() > 1)
                                <span class="font-bold text-[#6d82a5]">(+{{ $pagosOrden->count() - 1 }})</span>
                            @endif
                        </div>
                        @if ($esDomicilio && ($orden->cliente_nombre || $orden->entrega))
                            <div class="mt-2 truncate text-sm font-bold text-[#31527f]">{{ $orden->cliente_nombre ?: 'Cliente sin nombre' }}</div>
                            @if ($orden->entrega)
                                <div class="mt-0.5 truncate text-xs font-bold text-[#6d82a5]">{{ $orden->entrega->calle }} #{{ $orden->entrega->numero }}</div>
                            @endif
                        @else
                            <div class="mt-2 truncate text-xs font-bold text-[#6d82a5]">
                                {{ $orden->cliente_nombre ?: ($orden->mesero?->name ? 'Atendio: '.$orden->mesero->name : 'Cuenta registrada') }}
                            </div>
                        @endif
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <div class="rounded-xl border border-[#edf2f8] px-3 py-2">
                            <div class="text-[10px] font-black uppercase tracking-wide text-[#7d8fa9]">Productos</div>
                            <div class="mt-1 font-black text-[#10264a]">{{ (int) ($orden->productos_cantidad ?? 0) }}</div>
                        </div>
                        <div class="rounded-xl border border-[#edf2f8] px-3 py-2">
                            <div class="text-[10px] font-black uppercase tracking-wide text-[#7d8fa9]">Metodo</div>
                            <div class="mt-1 truncate font-black text-[#10264a]">{{ $metodoEtiqueta }}</div>
                        </div>
                    </div>

                    <div class="mt-3 flex items-end justify-between gap-3">
                        <div>
                            <div class="text-[10px] font-black uppercase tracking-wide text-[#7d8fa9]">Total</div>
                            <div class="text-2xl font-black text-[#10264a]">${{ number_format((float) $orden->total, 2) }}</div>
                        </div>
                        <div class="flex flex-col items-end gap-1 text-[10px] font-black uppercase">
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700">Cobrada</span>
                            @if ($ticketPrincipal)
                                <span class="rounded-full bg-sky-50 px-2.5 py-1 text-sky-700">Ticket impreso</span>
                            @else
                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-amber-700">Sin ticket</span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
                        <button
                            type="button"
                            class="h-11 rounded-xl border border-[#cfdceb] bg-white px-3 text-sm font-black text-[#154a9a] active:scale-[0.98]"
                            data-history-detail-url="{{ route('caja.historial.detalle', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                        >
                            Ver detalle
                        </button>

                        @if ($ticketPrincipal)
                            <form method="POST" action="{{ route('caja.tickets.reimprimir', ['current_team' => $currentTeam, 'ticket' => $ticketPrincipal]) }}" target="_blank">
                                @csrf
                                <button class="h-11 w-full rounded-xl bg-[#10264a] px-3 text-sm font-black text-white shadow-sm active:scale-[0.98]">Reimprimir</button>
                            </form>
                        @else
                            <button type="button" disabled class="h-11 rounded-xl bg-[#e8eef6] px-3 text-sm font-black text-[#8a9bb6]">Sin ticket</button>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>

        <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#dbe7f4] bg-[#f8fbff] px-4 py-3">
            <div class="text-sm font-bold text-[#52698f]">
                Mostrando <strong class="text-[#10264a]">{{ $ordenesCobradas->firstItem() }} - {{ $ordenesCobradas->lastItem() }}</strong>
                de <strong class="text-[#10264a]">{{ $ordenesCobradas->total() }}</strong> ordenes
            </div>

            @if ($ultimaPagina > 1)
                <nav class="flex flex-wrap items-center gap-1.5" aria-label="Paginacion historial de ordenes">
                    <button
                        type="button"
                        @disabled($ordenesCobradas->onFirstPage())
                        data-history-link="{{ $ordenesCobradas->previousPageUrl() }}"
                        class="h-10 rounded-xl border border-[#cfdceb] bg-white px-3 text-xs font-black text-[#31527f] disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Anterior
                    </button>

                    @if ($paginaInicio > 1)
                        <button type="button" data-history-link="{{ $ordenesCobradas->url(1) }}" class="h-10 min-w-10 rounded-xl border border-[#cfdceb] bg-white px-3 text-xs font-black text-[#31527f]">1</button>
                        @if ($paginaInicio > 2)
                            <span class="px-1 text-[#8a9bb6]">...</span>
                        @endif
                    @endif

                    @for ($pagina = $paginaInicio; $pagina <= $paginaFin; $pagina++)
                        <button
                            type="button"
                            data-history-link="{{ $ordenesCobradas->url($pagina) }}"
                            class="h-10 min-w-10 rounded-xl px-3 text-xs font-black {{ $pagina === $paginaActual ? 'bg-[#10264a] text-white shadow-sm' : 'border border-[#cfdceb] bg-white text-[#31527f]' }}"
                        >
                            {{ $pagina }}
                        </button>
                    @endfor

                    @if ($paginaFin < $ultimaPagina)
                        @if ($paginaFin < $ultimaPagina - 1)
                            <span class="px-1 text-[#8a9bb6]">...</span>
                        @endif
                        <button type="button" data-history-link="{{ $ordenesCobradas->url($ultimaPagina) }}" class="h-10 min-w-10 rounded-xl border border-[#cfdceb] bg-white px-3 text-xs font-black text-[#31527f]">{{ $ultimaPagina }}</button>
                    @endif

                    <button
                        type="button"
                        @disabled(! $ordenesCobradas->hasMorePages())
                        data-history-link="{{ $ordenesCobradas->nextPageUrl() }}"
                        class="h-10 rounded-xl border border-[#cfdceb] bg-white px-3 text-xs font-black text-[#31527f] disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Siguiente
                    </button>
                </nav>
            @endif
        </section>
    @else
        <section class="grid min-h-[320px] place-items-center rounded-2xl border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-8 text-center">
            <div class="max-w-md">
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-white text-3xl shadow-sm">🧾</div>
                <h3 class="mt-4 text-2xl font-black text-[#10264a]">No hay ordenes cobradas</h3>
                <p class="mt-2 text-sm font-bold leading-6 text-[#6d82a5]">
                    No se encontraron operaciones cobradas para {{ $fechaCarbon->translatedFormat('d \d\e F \d\e Y') }} con los filtros seleccionados.
                </p>
                @if ($fecha !== $hoy || $buscar !== '' || $tipo !== 'TODOS' || $metodo !== 'TODOS')
                    <button type="button" class="mt-5 h-11 rounded-xl bg-[#10264a] px-5 text-sm font-black text-white shadow-sm active:scale-[0.98]" data-history-reset data-today="{{ $hoy }}">
                        Ver ordenes de hoy
                    </button>
                @endif
            </div>
        </section>
    @endif
</div>
