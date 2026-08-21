<x-layouts::app :title="'Caja'">
    @php
        $currentTeam = request()->route('current_team');
        $ventasCaja = (float) data_get($resumenCaja ?? [], 'total_ventas', 0);
        $ventasEfectivo = (float) data_get($resumenCaja ?? [], 'ventas_efectivo', 0);
        $cuentasSolicitadas = $ordenes->where('estado', 'CUENTA_SOLICITADA')->count();
        $puedeCerrarCaja = $caja && ($caja->cajero_id === auth()->id() || auth()->user()?->tieneRol('ADMINISTRADOR'));
        $terminalesCaja = $terminalesCaja ?? collect();
    @endphp

    <div class="min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1420px] space-y-4">
            @include('admin.partials.flash')

            @if ($errors->any())
                <div class="rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-black text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <section class="rounded-2xl border border-white/80 bg-white p-4 shadow-[0_18px_54px_rgba(16,38,74,0.12)]">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Operacion de cobro</p>
                        <h1 class="mt-1 text-4xl font-black leading-tight text-[#10264a]">Caja Restaurante Restaurante Demo</h1>
                    </div>

                    <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="h-16 w-16 rounded-xl bg-black object-contain p-1.5">
                </div>

                <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                    <div class="rounded-xl bg-[#eef5ff] p-4">
                        <div class="text-xs font-black uppercase text-[#52698f]">Caja</div>
                        <div class="mt-2 text-2xl font-black text-[#154a9a]">{{ $caja ? 'Abierta' : 'Cerrada' }}</div>
                        <div class="mt-1 text-xs font-black text-[#52698f]">{{ $terminal?->nombre ?? 'Navegador sin terminal' }}</div>
                    </div>
                    <div class="rounded-xl bg-[#fff7df] p-4">
                        <div class="text-xs font-black uppercase text-[#52698f]">Efectivo esperado</div>
                        <div class="mt-2 text-2xl font-black text-[#9a5b11]">${{ number_format($efectivoEsperado, 2) }}</div>
                    </div>
                    <div class="rounded-xl bg-[#eafaf7] p-4">
                        <div class="text-xs font-black uppercase text-[#52698f]">Ventas caja</div>
                        <div class="mt-2 text-2xl font-black text-[#0f766e]">${{ number_format($ventasCaja, 2) }}</div>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-4 ring-1 ring-emerald-100">
                        <div class="text-xs font-black uppercase text-emerald-700">Ventas en efectivo</div>
                        <div class="mt-2 text-2xl font-black text-emerald-800">${{ number_format($ventasEfectivo, 2) }}</div>
                        <div class="mt-1 text-[11px] font-bold text-emerald-700">Incluye la parte en efectivo de pagos mixtos</div>
                    </div>
                    <div class="rounded-xl bg-[#f4f0ff] p-4">
                        <div class="text-xs font-black uppercase text-[#52698f]">Cuentas solicitadas</div>
                        <div class="mt-2 text-2xl font-black text-[#6d28d9]">{{ $cuentasSolicitadas }}</div>
                    </div>
                </div>

                @if ($caja)
                    <div class="mt-4 grid gap-3 rounded-xl border border-emerald-100 bg-emerald-50 p-3 text-sm font-black text-emerald-900 md:grid-cols-4">
                        <div>
                            <div class="text-[11px] uppercase text-emerald-700">Usuario</div>
                            <div>{{ $caja->cajero?->name ?? 'Usuario no disponible' }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase text-emerald-700">Turno</div>
                            <div>{{ $caja->turno ?: 'Sin turno' }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase text-emerald-700">Fondo inicial</div>
                            <div>${{ number_format((float) $caja->fondo_inicial, 2) }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase text-emerald-700">Apertura</div>
                            <div>{{ $caja->abierta_at?->format('Y-m-d H:i') ?? 'Sin hora' }}</div>
                        </div>
                    </div>
                @endif
            </section>

            @if ($ultimoCorte)
                <section class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.08)]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Ultimo corte disponible</div>
                            <div class="mt-1 text-lg font-black text-[#10264a]">
                                Caja #{{ $ultimoCorte->id }} - {{ $ultimoCorte->cerrada_at?->format('d/m/Y H:i') ?? 'Sin hora de cierre' }}
                            </div>
                            <div class="mt-1 text-xs font-bold text-[#52698f]">
                                {{ $ultimoCorte->cajero?->name ?? 'Cajero no disponible' }} - Diferencia: ${{ number_format((float) ($ultimoCorte->diferencia ?? 0), 2) }}
                            </div>
                        </div>
                        <a
                            href="{{ route('caja.corte.ticket', ['current_team' => $currentTeam, 'caja' => $ultimoCorte, 'autoprint' => 1]) }}"
                            target="_blank"
                            rel="noopener"
                            class="rounded-xl bg-[#10264a] px-4 py-3 text-sm font-black text-white shadow-sm active:scale-[0.98]"
                        >
                            Reimprimir ultimo corte
                        </a>
                    </div>
                </section>
            @endif

            @if (! $terminal)
                <section class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-amber-900 shadow-[0_14px_40px_rgba(180,83,9,0.12)]">
                    <h2 class="text-2xl font-black">Este navegador no esta vinculado a una terminal de caja.</h2>
                    <p class="mt-2 text-sm font-bold leading-6">
                        Vincula este navegador a una terminal fisica registrada antes de abrir caja o cobrar. Cambiar cookies, localStorage o campos ocultos no concede acceso.
                    </p>

                    @if (auth()->user()?->tieneRol('ADMINISTRADOR'))
                        <form method="POST" action="{{ route('caja.terminales.vincular', ['current_team' => $currentTeam]) }}" class="mt-4 grid gap-3 md:grid-cols-[1fr_1fr_auto]">
                            @csrf
                            <label class="grid gap-1 text-sm font-black text-amber-900">
                                Terminal
                                <select name="terminal_caja_id" required class="h-12 rounded-xl border border-amber-200 bg-white px-3 text-base font-black text-[#10264a]">
                                    <option value="">Selecciona terminal</option>
                                    @foreach ($terminalesCaja as $terminalCaja)
                                        <option value="{{ $terminalCaja->id }}">{{ $terminalCaja->nombre }} - {{ $terminalCaja->codigo }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="grid gap-1 text-sm font-black text-amber-900">
                                Contrasena administrador
                                <input name="admin_password" type="password" required class="h-12 rounded-xl border border-amber-200 bg-white px-3 text-base font-black text-[#10264a]">
                            </label>
                            <button class="self-end rounded-xl bg-[#10264a] px-6 py-3 text-sm font-black text-white shadow-[0_12px_26px_rgba(16,38,74,0.22)] active:scale-[0.98]">
                                Vincular
                            </button>
                        </form>
                    @else
                        <div class="mt-3 rounded-xl bg-white/70 px-3 py-2 text-xs font-black">
                            Solicita a un administrador que vincule este navegador a CAJA-PRINCIPAL, CAJA-BARRA o CAJA-AUXILIAR.
                        </div>
                    @endif
                </section>
            @elseif (false)
                <section class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-amber-900 shadow-[0_14px_40px_rgba(180,83,9,0.12)]">
                    <h2 class="text-2xl font-black">Este dispositivo ya tiene una caja abierta</h2>
                    <p class="mt-2 text-sm font-bold leading-6">
                        La abrió {{ $cajaDispositivo->cajero?->name ?? 'otro usuario' }}
                        @if ($cajaDispositivo->abierta_at)
                            a las {{ $cajaDispositivo->abierta_at->format('H:i') }}
                        @endif.
                        Cierra esa caja antes de abrir otra en este mismo equipo.
                    </p>
                    <div class="mt-3 rounded-xl bg-white/70 px-3 py-2 text-xs font-black">
                        Si este navegador se copió de otra terminal, limpia el identificador de caja del navegador o usa otro equipo.
                    </div>
                </section>
            @elseif (! $caja)
                <section class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                    <h2 class="text-2xl font-black">Abrir caja</h2>
                    <div class="mt-3 rounded-xl border border-amber-100 bg-amber-50 px-4 py-3 text-sm font-black text-amber-800">
                        Abre la caja para {{ $terminal->nombre }}. Si otro navegador esta vinculado a esta misma terminal, vera la misma caja.
                    </div>
                    <form method="POST" action="{{ route('caja.abrir', ['current_team' => $currentTeam]) }}" class="mt-4 grid gap-3 md:grid-cols-[1fr_1fr_auto]">
                        @csrf
                        <label class="grid gap-1 text-sm font-black text-[#52698f]">
                            Fondo inicial
                            <input name="fondo_inicial" type="number" step="0.01" min="0" required class="h-12 rounded-xl border border-[#d9e5f3] px-3 text-lg font-black text-[#10264a]">
                        </label>
                        <label class="grid gap-1 text-sm font-black text-[#52698f]">
                            Turno
                            <input name="turno" type="text" placeholder="Matutino / Vespertino" class="h-12 rounded-xl border border-[#d9e5f3] px-3 text-lg font-black text-[#10264a]">
                        </label>
                        <button class="self-end rounded-xl bg-[#10264a] px-6 py-3 text-sm font-black text-white shadow-[0_12px_26px_rgba(16,38,74,0.22)] active:scale-[0.98]">
                            Abrir caja
                        </button>
                    </form>
                </section>
            @endif

            <section class="grid gap-4 xl:grid-cols-[1fr_380px]">
                <div class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Cuentas abiertas</p>
                            <h2 class="text-2xl font-black">Ordenes para cobrar</h2>
                        </div>
                        <span class="rounded-full bg-[#eef4fb] px-3 py-1 text-xs font-black text-[#52698f]">{{ $ordenes->count() }} ordenes</span>
                    </div>

                    <div id="cash-orders-grid" class="grid gap-3 lg:grid-cols-2">
                        @forelse ($ordenes as $orden)
                            @php
                                $pagado = (float) $orden->pagos->where('estado', 'REGISTRADO')->sum('total_pagado');
                                $saldo = max(0, (float) $orden->total - $pagado);
                                $pendientes = $orden->detalles->whereIn('estado', ['PENDIENTE', 'ENVIADO', 'ACEPTADO', 'PREPARANDO'])->count();
                                $cuentaImpresa = (bool) ($cuentasImpresas[$orden->id] ?? false);
                                $requiereCuentaImpresa = (bool) $orden->mesa_id;
                            @endphp

                            <article data-cash-order-card class="rounded-xl border border-[#d9e5f3] bg-[#fbfdff] p-3 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="text-2xl font-black">
                                            {{ $orden->etiquetaUbicacion() }}
                                        </div>
                                        <div class="mt-1 text-xs font-bold text-[#52698f]">
                                            {{ $orden->folio }} - {{ $orden->cliente_nombre ?: ($orden->mesero?->name ?? 'Sin mesero') }}
                                        </div>
                                    </div>
                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-black uppercase {{ $orden->estado === 'CUENTA_SOLICITADA' ? 'bg-amber-100 text-amber-700' : 'bg-[#eef4fb] text-[#52698f]' }}">
                                        {{ str_replace('_', ' ', $orden->estado) }}
                                    </span>
                                </div>

                                <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                                    <div class="rounded-lg bg-white px-2 py-2">
                                        <div class="text-xs font-black uppercase text-[#6d82a5]">Total</div>
                                        <div class="text-lg font-black">${{ number_format((float) $orden->total, 2) }}</div>
                                    </div>
                                    <div class="rounded-lg bg-white px-2 py-2">
                                        <div class="text-xs font-black uppercase text-[#6d82a5]">Pagado</div>
                                        <div class="text-lg font-black">${{ number_format($pagado, 2) }}</div>
                                    </div>
                                    <div class="rounded-lg bg-white px-2 py-2">
                                        <div class="text-xs font-black uppercase text-[#6d82a5]">Saldo</div>
                                        <div class="text-lg font-black text-[#154a9a]">${{ number_format($saldo, 2) }}</div>
                                    </div>
                                </div>

                                <div class="mt-3 flex items-center justify-between gap-3">
                                    @if ($requiereCuentaImpresa && ! $cuentaImpresa)
                                        <span class="text-xs font-black text-red-700">Imprime la cuenta antes de cobrar</span>
                                    @elseif ($pendientes > 0)
                                        <span class="text-xs font-black text-amber-700">{{ $pendientes }} pendientes, cobro permitido</span>
                                    @else
                                        <span class="text-xs font-black text-emerald-700">Sin pendientes</span>
                                    @endif

                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($requiereCuentaImpresa && ! $cuentaImpresa)
                                            <a
                                                href="{{ route('admin.mesas-control.imprimir', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                                                target="_blank"
                                                class="rounded-xl border border-[#cfe0f4] bg-white px-4 py-2 text-sm font-black text-[#154a9a] active:scale-[0.98]"
                                            >
                                                Imprimir
                                            </a>
                                        @endif
                                        <a
                                            href="{{ route('caja.cobrar', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                                            class="rounded-xl bg-[#10264a] px-4 py-2 text-sm font-black text-white shadow-[0_10px_22px_rgba(16,38,74,0.18)] active:scale-[0.98] {{ ! $caja || ($requiereCuentaImpresa && ! $cuentaImpresa) ? 'pointer-events-none opacity-50' : '' }}"
                                        >
                                            Cobrar
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="col-span-full grid min-h-52 place-items-center rounded-xl border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-6 text-center">
                                <div>
                                    <div class="text-xl font-black">Sin cuentas por cobrar</div>
                                    <div class="mt-1 text-sm font-bold text-[#52698f]">Cuando el mesero solicite cuenta aparecera aqui.</div>
                                </div>
                            </div>
                        @endforelse
                    </div>
                    <div id="cash-orders-pagination" class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#d9e5f3] bg-[#f8fbff] px-3 py-2 text-xs font-black text-[#31527f]">
                        <span id="cash-orders-pagination-info">Ordenes</span>
                        <div class="flex items-center gap-2">
                            <button id="cash-orders-prev" type="button" class="h-9 rounded-lg border border-[#d9e5f3] bg-white px-3 active:scale-95">Anterior</button>
                            <span id="cash-orders-page" class="min-w-20 text-center text-[#10264a]">1 / 1</span>
                            <button id="cash-orders-next" type="button" class="h-9 rounded-lg border border-[#d9e5f3] bg-white px-3 active:scale-95">Siguiente</button>
                        </div>
                    </div>
                </div>

                <aside class="space-y-4">
                    @if ($caja)
                        <section class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                            <h2 class="text-xl font-black">Movimiento rapido</h2>
                            <form method="POST" action="{{ route('caja.movimiento', ['current_team' => $currentTeam]) }}" class="mt-3 space-y-2" data-critical-form>
                                @csrf
                                <input type="hidden" name="request_uuid" data-request-uuid>
                                <select name="tipo" required class="h-11 w-full rounded-xl border border-[#d9e5f3] px-3 font-black">
                                    <option value="ENTRADA">Entrada</option>
                                    <option value="SALIDA">Salida</option>
                                    <option value="GASTO">Gasto</option>
                                </select>
                                <input name="monto" type="number" step="0.01" min="0.01" placeholder="Monto" required class="h-11 w-full rounded-xl border border-[#d9e5f3] px-3 font-black">
                                <input name="concepto" type="text" placeholder="Concepto" required class="h-11 w-full rounded-xl border border-[#d9e5f3] px-3 font-black">
                                <div class="rounded-xl border border-amber-100 bg-amber-50 p-2">
                                    <div class="text-xs font-black uppercase text-amber-700">Supervisor para salidas/gastos</div>
                                    <input name="supervisor_email" type="email" placeholder="correo supervisor" class="mt-2 h-10 w-full rounded-xl border border-amber-200 px-3 text-sm font-black">
                                    <input name="supervisor_pin" type="password" placeholder="PIN / contrasena" class="mt-2 h-10 w-full rounded-xl border border-amber-200 px-3 text-sm font-black">
                                </div>
                                <button class="w-full rounded-xl bg-[#154a9a] px-4 py-3 text-sm font-black text-white active:scale-[0.98]">Registrar movimiento</button>
                            </form>
                        </section>

                        @if ($puedeCerrarCaja)
                            <section class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                                <div class="flex items-center justify-between gap-3">
                                    <h2 class="text-xl font-black">Cerrar caja</h2>
                                    <a href="{{ route('caja.corte.ticket', ['current_team' => $currentTeam, 'caja' => $caja, 'autoprint' => 1]) }}" target="_blank" class="rounded-xl border border-[#d9e5f3] bg-white px-3 py-2 text-xs font-black text-[#154a9a]">Imprimir corte</a>
                                </div>
                                <form method="POST" action="{{ route('caja.cerrar', ['current_team' => $currentTeam, 'caja' => $caja]) }}" class="mt-3 space-y-2" data-pretty-confirm data-pretty-title="Cerrar caja" data-pretty-message="Verifica el efectivo contado antes de cerrar. Al terminar se abrira automaticamente el corte listo para imprimir." data-pretty-action="Cerrar caja">
                                    @csrf
                                    <input name="efectivo_contado" type="number" step="0.01" min="0" placeholder="Efectivo contado" required class="h-11 w-full rounded-xl border border-[#d9e5f3] px-3 font-black">
                                    <textarea name="observaciones" rows="2" placeholder="Observaciones si hay diferencia" class="w-full rounded-xl border border-[#d9e5f3] px-3 py-2 font-bold"></textarea>
                                    <button class="w-full rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-black text-red-700 active:scale-[0.98]">Cerrar caja</button>
                                </form>
                            </section>
                        @else
                            <section class="rounded-2xl border border-amber-100 bg-amber-50 p-4 text-sm font-black text-amber-900 shadow-[0_14px_40px_rgba(180,83,9,0.12)]">
                                Esta caja fue abierta por {{ $caja->cajero?->name ?? 'otro usuario' }}. Solo ese usuario o un administrador pueden cerrarla.
                            </section>
                        @endif
                    @endif

                    <section class="overflow-hidden rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                        <div class="border-b border-[#e7eef7] bg-gradient-to-br from-[#f8fbff] to-white p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="text-xs font-black uppercase tracking-[0.08em] text-[#6d82a5]">Historial de ordenes</div>
                                    <h2 class="mt-1 text-xl font-black text-[#10264a]">Ordenes cobradas</h2>
                                </div>
                                <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#eef4fb] text-xl" aria-hidden="true">🧾</div>
                            </div>
                            <p class="mt-2 text-sm font-bold leading-6 text-[#52698f]">Consulta las cuentas ya cobradas e impresas sin llenar la pantalla principal de Caja.</p>
                        </div>

                        <div class="p-4">
                            <div class="grid grid-cols-2 gap-2">
                                <div class="rounded-xl bg-[#f8fbff] p-3">
                                    <div class="text-[10px] font-black uppercase tracking-wide text-[#7d8fa9]">Hoy</div>
                                    <div class="mt-1 text-2xl font-black text-[#10264a]">{{ (int) data_get($resumenHistorialHoy ?? [], 'ordenes', 0) }}</div>
                                    <div class="text-[11px] font-bold text-[#6d82a5]">ordenes cobradas</div>
                                </div>
                                <div class="rounded-xl bg-emerald-50 p-3">
                                    <div class="text-[10px] font-black uppercase tracking-wide text-emerald-700">Total cobrado</div>
                                    <div class="mt-1 text-xl font-black text-emerald-800">${{ number_format((float) data_get($resumenHistorialHoy ?? [], 'total_cobrado', 0), 2) }}</div>
                                    <div class="text-[11px] font-bold text-emerald-700">en ordenes de hoy</div>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="mt-3 h-12 w-full rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_12px_26px_rgba(16,38,74,0.20)] active:scale-[0.98]"
                                data-open-cash-history
                                data-history-url="{{ route('caja.historial', ['current_team' => $currentTeam, 'fecha' => now()->toDateString()]) }}"
                            >
                                Ver ordenes del dia
                            </button>
                        </div>
                    </section>
                </aside>
            </section>
        </main>
    </div>

    <style>
        /* V8.1: scroll estable para el historial de Caja en desktop y pantallas tactiles. */
        #cash-history-modal:not(.hidden),
        #cash-history-detail-modal:not(.hidden) {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            overflow: hidden;
        }

        #cash-history-modal > section {
            height: calc(100dvh - 24px);
            max-height: calc(100dvh - 24px);
        }

        #cash-history-detail-modal > section {
            height: calc(100dvh - 32px);
            max-height: calc(100dvh - 32px);
        }

        #cash-history-content,
        #cash-history-detail-content {
            min-height: 0;
            overflow-y: scroll !important;
            overflow-x: hidden;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-y;
            scrollbar-gutter: stable;
            padding-bottom: 32px;
        }

        #cash-history-content::-webkit-scrollbar,
        #cash-history-detail-content::-webkit-scrollbar {
            width: 12px;
        }

        #cash-history-content::-webkit-scrollbar-track,
        #cash-history-detail-content::-webkit-scrollbar-track {
            background: #eaf0f7;
            border-radius: 999px;
        }

        #cash-history-content::-webkit-scrollbar-thumb,
        #cash-history-detail-content::-webkit-scrollbar-thumb {
            background: #8aa2c2;
            border: 3px solid #eaf0f7;
            border-radius: 999px;
        }

        #cash-history-content::-webkit-scrollbar-thumb:hover,
        #cash-history-detail-content::-webkit-scrollbar-thumb:hover {
            background: #526f98;
        }

        @supports not (height: 100dvh) {
            #cash-history-modal > section {
                height: calc(100vh - 24px);
                max-height: calc(100vh - 24px);
            }

            #cash-history-detail-modal > section {
                height: calc(100vh - 32px);
                max-height: calc(100vh - 32px);
            }
        }

        @media (max-width: 640px) {
            #cash-history-modal,
            #cash-history-detail-modal {
                padding: 6px !important;
            }

            #cash-history-modal > section,
            #cash-history-detail-modal > section {
                width: 100%;
                height: calc(100dvh - 12px);
                max-height: calc(100dvh - 12px);
                border-radius: 18px;
            }
        }
    </style>

    <div id="cash-history-modal" class="fixed inset-0 z-[100] hidden p-2 sm:p-4" aria-hidden="true" data-window-modal="work">
        <div class="absolute inset-0 bg-[#07152b]/70 backdrop-blur-sm" data-close-cash-history></div>
        <section class="relative z-10 mx-auto flex h-[94vh] w-[96vw] max-w-[1600px] flex-col overflow-hidden rounded-3xl border border-white/70 bg-white shadow-[0_30px_90px_rgba(3,15,35,0.38)]" data-window-modal-panel>
            <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#e4edf7] bg-white px-4 py-4 sm:px-6">
                <div>
                    <div class="text-xs font-black uppercase tracking-[0.10em] text-[#6d82a5]">Caja / Historial</div>
                    <h2 class="mt-1 text-2xl font-black text-[#10264a] sm:text-3xl">Ordenes cobradas</h2>
                    <p class="mt-1 text-sm font-bold text-[#6d82a5]">Consulta las ordenes cobradas e impresas de la caja.</p>
                </div>
                <x-modal-window-controls close-target="[data-close-cash-history]" />
            </header>
            <div id="cash-history-content" class="min-h-0 flex-1 overflow-y-auto bg-[#f3f7fc] p-3 sm:p-5" aria-live="polite" tabindex="0" data-window-modal-body data-window-modal-scroll>
                <div class="grid min-h-[320px] place-items-center">
                    <div class="text-center">
                        <div class="mx-auto h-11 w-11 animate-spin rounded-full border-4 border-[#dbe7f4] border-t-[#154a9a]"></div>
                        <div class="mt-3 text-sm font-black text-[#52698f]">Cargando historial...</div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div id="cash-history-detail-modal" class="fixed inset-0 z-[110] hidden p-2 sm:p-5" aria-hidden="true" data-window-modal="work">
        <div class="absolute inset-0 bg-[#07152b]/60 backdrop-blur-sm" data-close-cash-history-detail></div>
        <section class="relative z-10 mx-auto flex h-[92vh] w-[94vw] max-w-[1320px] flex-col overflow-hidden rounded-3xl border border-white/70 bg-white shadow-[0_30px_90px_rgba(3,15,35,0.42)]" data-window-modal-panel>
            <header class="flex shrink-0 items-center justify-between gap-4 border-b border-[#e4edf7] bg-white px-4 py-4 sm:px-6">
                <div>
                    <div class="text-xs font-black uppercase tracking-[0.10em] text-[#6d82a5]">Historial de caja</div>
                    <h2 class="mt-1 text-2xl font-black text-[#10264a]">Detalle de la orden</h2>
                </div>
                <x-modal-window-controls close-target="[data-close-cash-history-detail]" />
            </header>
            <div id="cash-history-detail-content" class="min-h-0 flex-1 overflow-y-auto bg-[#f3f7fc] p-3 sm:p-5" aria-live="polite" tabindex="0" data-window-modal-body data-window-modal-scroll></div>
        </section>
    </div>

    <script>
        (function () {
            const grid = document.getElementById('cash-orders-grid');
            const cards = Array.from(document.querySelectorAll('[data-cash-order-card]'));
            const pagination = document.getElementById('cash-orders-pagination');
            const info = document.getElementById('cash-orders-pagination-info');
            const pageLabel = document.getElementById('cash-orders-page');
            const prev = document.getElementById('cash-orders-prev');
            const next = document.getElementById('cash-orders-next');
            const pageSize = 8;
            let page = 1;

            function renderCashOrders() {
                const totalPages = Math.max(1, Math.ceil(cards.length / pageSize));
                page = Math.min(Math.max(1, page), totalPages);
                const start = (page - 1) * pageSize;
                const end = start + pageSize;

                cards.forEach(function (card, index) {
                    card.classList.toggle('hidden', index < start || index >= end);
                });

                pagination?.classList.toggle('hidden', cards.length <= pageSize);

                if (info) {
                    info.textContent = cards.length === 0 ? 'Sin ordenes' : 'Mostrando ' + (start + 1) + '-' + Math.min(end, cards.length) + ' de ' + cards.length;
                }

                if (pageLabel) {
                    pageLabel.textContent = page + ' / ' + totalPages;
                }

                if (prev) {
                    prev.disabled = page <= 1;
                }

                if (next) {
                    next.disabled = page >= totalPages;
                }
            }

            prev?.addEventListener('click', function () {
                page -= 1;
                renderCashOrders();
                grid?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });

            next?.addEventListener('click', function () {
                page += 1;
                renderCashOrders();
                grid?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });

            renderCashOrders();
        })();

        (function () {
            const historyModal = document.getElementById('cash-history-modal');
            const historyContent = document.getElementById('cash-history-content');
            const detailModal = document.getElementById('cash-history-detail-modal');
            const detailContent = document.getElementById('cash-history-detail-content');
            let historyController = null;
            let detailController = null;
            let searchTimer = null;
            let previousBodyOverflow = '';

            const loadingMarkup = `
                <div class="grid min-h-[320px] place-items-center">
                    <div class="text-center">
                        <div class="mx-auto h-11 w-11 animate-spin rounded-full border-4 border-[#dbe7f4] border-t-[#154a9a]"></div>
                        <div class="mt-3 text-sm font-black text-[#52698f]">Cargando historial...</div>
                    </div>
                </div>`;

            const detailLoadingMarkup = `
                <div class="grid min-h-[260px] place-items-center">
                    <div class="text-center">
                        <div class="mx-auto h-10 w-10 animate-spin rounded-full border-4 border-[#dbe7f4] border-t-[#154a9a]"></div>
                        <div class="mt-3 text-sm font-black text-[#52698f]">Cargando detalle...</div>
                    </div>
                </div>`;

            function errorMarkup(message) {
                const safeMessage = String(message || 'No fue posible cargar la informacion.');
                const wrapper = document.createElement('div');
                wrapper.className = 'grid min-h-[300px] place-items-center rounded-2xl border border-red-100 bg-red-50 p-6 text-center';
                const inner = document.createElement('div');
                const title = document.createElement('div');
                title.className = 'text-xl font-black text-red-800';
                title.textContent = 'No se pudo cargar el historial';
                const text = document.createElement('div');
                text.className = 'mt-2 text-sm font-bold text-red-700';
                text.textContent = safeMessage;
                inner.append(title, text);
                wrapper.append(inner);
                return wrapper;
            }

            function bindReliableScroll(modal, scrollArea) {
                if (! modal || ! scrollArea || modal.dataset.scrollFixBound === '1') return;
                modal.dataset.scrollFixBound = '1';

                modal.addEventListener('wheel', function (event) {
                    if (modal.classList.contains('hidden') || event.ctrlKey) return;
                    if (! scrollArea.contains(event.target)) return;
                    if (scrollArea.scrollHeight <= scrollArea.clientHeight + 1) return;

                    const factor = event.deltaMode === 1
                        ? 18
                        : (event.deltaMode === 2 ? scrollArea.clientHeight : 1);
                    scrollArea.scrollTop += event.deltaY * factor;
                    event.preventDefault();
                }, { passive: false });
            }

            bindReliableScroll(historyModal, historyContent);
            bindReliableScroll(detailModal, detailContent);

            function lockBody() {
                if (historyModal?.classList.contains('hidden')) {
                    previousBodyOverflow = document.body.style.overflow;
                }
                document.body.style.overflow = 'hidden';
            }

            function unlockBodyIfNeeded() {
                if (historyModal?.classList.contains('hidden') && detailModal?.classList.contains('hidden')) {
                    document.body.style.overflow = previousBodyOverflow;
                }
            }

            async function loadHistory(url) {
                if (! historyContent || ! url) return;

                historyController?.abort();
                historyController = new AbortController();
                historyContent.innerHTML = loadingMarkup;

                try {
                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'text/html',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: historyController.signal,
                    });

                    if (! response.ok) {
                        throw new Error('El servidor respondio con codigo ' + response.status + '.');
                    }

                    historyContent.innerHTML = await response.text();
                    historyContent.scrollTop = 0;
                } catch (error) {
                    if (error?.name === 'AbortError') return;
                    historyContent.replaceChildren(errorMarkup(error?.message));
                }
            }

            async function loadDetail(url) {
                if (! detailModal || ! detailContent || ! url) return;

                detailController?.abort();
                detailController = new AbortController();
                detailContent.innerHTML = detailLoadingMarkup;
                detailModal.classList.remove('hidden');
                detailModal.setAttribute('aria-hidden', 'false');
                lockBody();

                try {
                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'text/html',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: detailController.signal,
                    });

                    if (! response.ok) {
                        throw new Error('El servidor respondio con codigo ' + response.status + '.');
                    }

                    detailContent.innerHTML = await response.text();
                    detailContent.scrollTop = 0;
                } catch (error) {
                    if (error?.name === 'AbortError') return;
                    detailContent.replaceChildren(errorMarkup(error?.message));
                }
            }

            function openHistory(url) {
                if (! historyModal) return;
                historyModal.classList.remove('hidden');
                historyModal.setAttribute('aria-hidden', 'false');
                lockBody();
                loadHistory(url);
            }

            function closeHistory() {
                historyController?.abort();
                detailController?.abort();
                detailModal?.classList.add('hidden');
                detailModal?.setAttribute('aria-hidden', 'true');
                historyModal?.classList.add('hidden');
                historyModal?.setAttribute('aria-hidden', 'true');
                unlockBodyIfNeeded();
            }

            function closeDetail() {
                detailController?.abort();
                detailModal?.classList.add('hidden');
                detailModal?.setAttribute('aria-hidden', 'true');
                unlockBodyIfNeeded();
            }

            function submitHistoryFilters(form) {
                if (! form) return;
                const url = new URL(form.action, window.location.origin);
                const data = new FormData(form);
                for (const [key, value] of data.entries()) {
                    const text = String(value).trim();
                    if (text !== '') url.searchParams.set(key, text);
                }
                url.searchParams.delete('page');
                loadHistory(url.toString());
            }

            function resetHistoryToToday(button) {
                const panel = button.closest('[data-history-panel]');
                const baseUrl = panel?.dataset.historyBaseUrl;
                const today = button.dataset.today;
                if (! baseUrl || ! today) return;
                const url = new URL(baseUrl, window.location.origin);
                url.searchParams.set('fecha', today);
                loadHistory(url.toString());
            }

            document.addEventListener('click', function (event) {
                const openButton = event.target.closest('[data-open-cash-history]');
                if (openButton) {
                    openHistory(openButton.dataset.historyUrl);
                    return;
                }

                if (event.target.closest('[data-close-cash-history-detail]')) {
                    closeDetail();
                    return;
                }

                if (event.target.closest('[data-close-cash-history]')) {
                    closeHistory();
                    return;
                }

                const pageButton = event.target.closest('[data-history-link]');
                if (pageButton && pageButton.dataset.historyLink) {
                    loadHistory(pageButton.dataset.historyLink);
                    return;
                }

                const todayButton = event.target.closest('[data-history-today], [data-history-reset]');
                if (todayButton) {
                    resetHistoryToToday(todayButton);
                    return;
                }

                const detailButton = event.target.closest('[data-history-detail-url]');
                if (detailButton?.dataset.historyDetailUrl) {
                    loadDetail(detailButton.dataset.historyDetailUrl);
                }
            });

            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (! (form instanceof HTMLFormElement)) return;

                if (form.matches('[data-history-filters]')) {
                    event.preventDefault();
                    submitHistoryFilters(form);
                    return;
                }

                if (form.matches('[data-history-danger-form]')) {
                    const message = form.dataset.historyDangerMessage || '¿Confirmar esta operacion?';
                    if (! window.confirm(message)) {
                        event.preventDefault();
                    }
                }
            });

            document.addEventListener('change', function (event) {
                const input = event.target.closest('[data-history-auto]');
                if (! input) return;
                submitHistoryFilters(input.closest('[data-history-filters]'));
            });

            document.addEventListener('input', function (event) {
                const input = event.target.closest('[data-history-search]');
                if (! input) return;
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(function () {
                    submitHistoryFilters(input.closest('[data-history-filters]'));
                }, 350);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;
                if (detailModal && ! detailModal.classList.contains('hidden')) {
                    closeDetail();
                    return;
                }
                if (historyModal && ! historyModal.classList.contains('hidden')) {
                    closeHistory();
                }
            });
        })();
    </script>
</x-layouts::app>
