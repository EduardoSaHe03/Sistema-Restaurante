<x-layouts::app :title="'Reportes de ventas'">
    @php
        $currentTeam = request()->route('current_team');
        $metodosClave = [
            'EFECTIVO' => ['label' => 'Efectivo', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-100'],
            'TRANSFERENCIA' => ['label' => 'Transferencia', 'class' => 'bg-sky-50 text-sky-800 border-sky-100'],
            'TARJETA' => ['label' => 'Tarjeta', 'class' => 'bg-violet-50 text-violet-800 border-violet-100'],
            'PAGO_MIXTO' => ['label' => 'Pago mixto', 'class' => 'bg-blue-50 text-blue-800 border-blue-100'],
            'CORTESIA' => ['label' => 'Cortesia', 'class' => 'bg-amber-50 text-amber-800 border-amber-100'],
        ];
        $resumenPorCodigo = $resumenMetodos->keyBy('codigo');
        $hoy = now()->toDateString();
        $ayer = now()->subDay()->toDateString();
    @endphp

    <div class="min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1420px] space-y-4">
            @include('admin.partials.flash')

            <section class="rounded-2xl border border-white/80 bg-white p-4 shadow-[0_18px_54px_rgba(16,38,74,0.12)]">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Administracion</p>
                        <h1 class="mt-1 text-4xl font-black leading-tight text-[#10264a]">Reportes de ventas</h1>
                        <p class="mt-2 max-w-2xl text-sm font-bold text-[#52698f]">
                            Consulta lo vendido por metodo de pago y el total ganado en el periodo seleccionado.
                        </p>
                    </div>

                    <a href="{{ route('admin.index', ['current_team' => $currentTeam]) }}" class="rounded-xl border border-[#d9e5f3] bg-white px-4 py-3 text-sm font-black text-[#154a9a] shadow-sm active:scale-[0.98]">
                        Volver al inicio
                    </a>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <a
                        href="{{ route('admin.reportes.ventas', ['current_team' => $currentTeam, 'fecha_inicio' => $hoy, 'fecha_fin' => $hoy]) }}"
                        class="inline-flex h-10 items-center rounded-xl bg-emerald-50 px-4 text-sm font-black text-emerald-700 ring-1 ring-emerald-100 active:scale-[0.98]"
                    >
                        Hoy
                    </a>
                    <a
                        href="{{ route('admin.reportes.ventas', ['current_team' => $currentTeam, 'fecha_inicio' => $ayer, 'fecha_fin' => $ayer]) }}"
                        class="inline-flex h-10 items-center rounded-xl bg-amber-50 px-4 text-sm font-black text-amber-700 ring-1 ring-amber-100 active:scale-[0.98]"
                    >
                        Ayer
                    </a>
                </div>

                <form method="GET" action="{{ route('admin.reportes.ventas', ['current_team' => $currentTeam]) }}" class="mt-3 grid gap-3 md:grid-cols-[1fr_1fr_auto_auto]">
                    <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                        Desde
                        <input type="date" name="fecha_inicio" value="{{ $fechaInicio }}" class="h-12 rounded-xl border border-[#d9e5f3] px-3 text-base font-black text-[#10264a]">
                    </label>
                    <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                        Hasta
                        <input type="date" name="fecha_fin" value="{{ $fechaFin }}" class="h-12 rounded-xl border border-[#d9e5f3] px-3 text-base font-black text-[#10264a]">
                    </label>
                    <button class="self-end rounded-xl bg-[#10264a] px-6 py-3 text-sm font-black text-white shadow-[0_12px_26px_rgba(16,38,74,0.22)] active:scale-[0.98]">
                        Actualizar reporte
                    </button>
                    <a
                        href="{{ route('admin.reportes.ventas.ticket', ['current_team' => $currentTeam, 'fecha_inicio' => $fechaInicio, 'fecha_fin' => $fechaFin, 'autoprint' => 1]) }}"
                        target="_blank"
                        class="self-end rounded-xl border border-[#d9e5f3] bg-white px-6 py-3 text-center text-sm font-black text-[#154a9a] shadow-sm active:scale-[0.98]"
                    >
                        Imprimir ticket
                    </a>
                </form>
            </section>

            <section class="grid gap-3 md:grid-cols-3">
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4 shadow-[0_14px_40px_rgba(16,185,129,0.10)]">
                    <div class="text-xs font-black uppercase tracking-wide text-emerald-700">Total ganado</div>
                    <div class="mt-2 text-4xl font-black text-emerald-800">${{ number_format($totalGanado, 2) }}</div>
                    <div class="mt-2 text-xs font-bold text-emerald-700">No incluye cortesias.</div>
                </div>

                <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4 shadow-[0_14px_40px_rgba(245,158,11,0.10)]">
                    <div class="text-xs font-black uppercase tracking-wide text-amber-700">Cortesias registradas</div>
                    <div class="mt-2 text-4xl font-black text-amber-800">${{ number_format($totalCortesia, 2) }}</div>
                    <div class="mt-2 text-xs font-bold text-amber-700">Importe autorizado sin ingreso real.</div>
                </div>

                <div class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                    <div class="text-xs font-black uppercase tracking-wide text-[#52698f]">Ticket promedio</div>
                    <div class="mt-2 text-4xl font-black text-[#154a9a]">${{ number_format($ticketPromedio, 2) }}</div>
                    <div class="mt-2 text-xs font-bold text-[#52698f]">{{ $totalPagos ?? $pagos->total() }} pagos registrados.</div>
                </div>
            </section>

            <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                @foreach ($metodosClave as $codigo => $config)
                    @php
                        $metodo = $resumenPorCodigo->get($codigo);
                        $totalMetodo = (float) ($metodo->total ?? 0);
                        $operaciones = (int) ($metodo->operaciones ?? 0);
                    @endphp
                    <article class="rounded-2xl border p-4 shadow-[0_14px_40px_rgba(16,38,74,0.08)] {{ $config['class'] }}">
                        <div class="text-xs font-black uppercase tracking-wide">{{ $config['label'] }}</div>
                        <div class="mt-2 text-3xl font-black">${{ number_format($totalMetodo, 2) }}</div>
                        <div class="mt-2 text-xs font-bold">{{ $operaciones }} operacion{{ $operaciones === 1 ? '' : 'es' }}</div>
                    </article>
                @endforeach
            </section>

            <section class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Detalle del periodo</p>
                        <h2 class="text-2xl font-black">Ventas registradas</h2>
                    </div>
                    <span class="rounded-full bg-[#eef4fb] px-3 py-1 text-xs font-black text-[#52698f]">{{ $pagos->total() }} pagos</span>
                </div>

                <div class="overflow-x-auto rounded-xl border border-[#d9e5f3]">
                    <table class="min-w-[940px] w-full border-collapse text-sm">
                        <thead class="bg-[#f6f9fd] text-left text-xs font-black uppercase tracking-wide text-[#31527f]">
                            <tr>
                                <th class="px-3 py-3">Fecha</th>
                                <th class="px-3 py-3">Orden</th>
                                <th class="px-3 py-3">Mesa</th>
                                <th class="px-3 py-3">Metodos</th>
                                <th class="px-3 py-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pagos as $pago)
                                @php
                                    $metodos = $pago->detalles
                                        ->map(fn ($detalle) => ($detalle->metodoPago?->nombre ?? 'Metodo') . ' $' . number_format((float) $detalle->monto, 2))
                                        ->implode(' | ');
                                @endphp
                                <tr class="border-t border-[#e5eef8]">
                                    <td class="px-3 py-3 font-black text-[#52698f]">{{ $pago->pagado_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-3 py-3">
                                        <div class="font-black">{{ $pago->folio }} - {{ $pago->orden?->folio ?? 'Sin orden' }}</div>
                                        <div class="text-xs font-bold text-[#52698f]">Cajero: {{ $pago->cajero?->name ?? 'No registrado' }}</div>
                                    </td>
                                    <td class="px-3 py-3 font-black">
                                        {{ $pago->orden?->etiquetaUbicacion() ?? 'Sin orden' }}
                                    </td>
                                    <td class="px-3 py-3 text-xs font-bold text-[#52698f]">{{ $metodos ?: 'Sin metodo' }}</td>
                                    <td class="px-3 py-3 text-right text-lg font-black text-[#10264a]">${{ number_format((float) $pago->total_pagado, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-12 text-center">
                                        <div class="text-xl font-black">Sin ventas registradas</div>
                                        <div class="mt-1 text-sm font-bold text-[#52698f]">Cuando caja registre pagos apareceran aqui.</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $pagos->links() }}
                </div>
            </section>
        </main>
    </div>
</x-layouts::app>
