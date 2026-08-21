<x-layouts::app :title="'Supervisor'">
    @php
        $currentTeam = request()->route('current_team');
    @endphp

    <div class="min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1320px] space-y-4">
            @include('admin.partials.flash')

            <section class="rounded-2xl border border-white/80 bg-white p-4 shadow-[0_18px_54px_rgba(16,38,74,0.12)]">
                <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Control operativo</p>
                <h1 class="mt-1 text-4xl font-black">Supervisor</h1>

                <div class="mt-4 grid gap-3 md:grid-cols-4">
                    <div class="rounded-xl bg-[#eafaf7] p-4"><div class="text-xs font-black uppercase text-[#52698f]">Ventas hoy</div><div class="mt-2 text-2xl font-black text-[#0f766e]">${{ number_format($ventasHoy, 2) }}</div></div>
                    <div class="rounded-xl bg-[#eef5ff] p-4"><div class="text-xs font-black uppercase text-[#52698f]">Pagos hoy</div><div class="mt-2 text-2xl font-black text-[#154a9a]">{{ $pagosHoy }}</div></div>
                    <div class="rounded-xl bg-[#fff7df] p-4"><div class="text-xs font-black uppercase text-[#52698f]">Ordenes abiertas</div><div class="mt-2 text-2xl font-black text-[#9a5b11]">{{ $ordenesAbiertas }}</div></div>
                    <div class="rounded-xl bg-[#f4f0ff] p-4"><div class="text-xs font-black uppercase text-[#52698f]">Cajas abiertas</div><div class="mt-2 text-2xl font-black text-[#6d28d9]">{{ $cajasAbiertas->count() }}</div></div>
                </div>
            </section>

            <section class="grid gap-4 xl:grid-cols-2">
                <div class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-2xl font-black">Cuentas solicitadas</h2>
                        <a href="{{ route('caja.index', ['current_team' => $currentTeam]) }}" class="rounded-xl bg-[#10264a] px-4 py-2 text-sm font-black text-white">Ir a caja</a>
                    </div>
                    <div class="mt-3 space-y-2">
                        @forelse ($cuentasSolicitadas as $orden)
                            <div class="rounded-xl bg-[#f8fbff] p-3">
                                <div class="flex justify-between gap-3 text-lg font-black">
                                    <span>Mesa {{ $orden->mesa?->numero ?? 'S/M' }}</span>
                                    <span>${{ number_format((float) $orden->total, 2) }}</span>
                                </div>
                                <div class="text-xs font-bold text-[#52698f]">{{ $orden->mesero?->name ?? 'Sin mesero' }} · {{ $orden->cuenta_solicitada_at?->format('H:i') }}</div>
                            </div>
                        @empty
                            <div class="rounded-xl bg-[#f8fbff] p-4 text-sm font-bold text-[#52698f]">No hay cuentas solicitadas.</div>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_40px_rgba(16,38,74,0.10)]">
                    <h2 class="text-2xl font-black">Cajas abiertas</h2>
                    <div class="mt-3 space-y-2">
                        @forelse ($cajasAbiertas as $caja)
                            <div class="rounded-xl bg-[#f8fbff] p-3">
                                <div class="flex justify-between gap-3 text-lg font-black">
                                    <span>{{ $caja->cajero?->name ?? 'Cajero' }}</span>
                                    <span>${{ number_format((float) $caja->fondo_inicial, 2) }}</span>
                                </div>
                                <div class="text-xs font-bold text-[#52698f]">{{ $caja->turno ?? 'Sin turno' }} · abierta {{ $caja->abierta_at?->format('H:i') }}</div>
                            </div>
                        @empty
                            <div class="rounded-xl bg-[#f8fbff] p-4 text-sm font-bold text-[#52698f]">No hay cajas abiertas.</div>
                        @endforelse
                    </div>
                </div>
            </section>
        </main>
    </div>
</x-layouts::app>
