@php
    $currentTeam = request()->route('current_team');
    $detallesActivos = $orden->detalles->where('estado', '!=', 'CANCELADO');
    $totalProductos = $detallesActivos->sum(fn ($detalle) => (int) $detalle->cantidad);
    $mesasPorArea = $mesasDisponibles->groupBy(fn ($mesa) => $mesa->area?->nombre ?? 'Sin area');
@endphp

<form method="POST" action="{{ route('admin.mesas-control.guardar-cambio-mesa', ['current_team' => $currentTeam, 'orden' => $orden]) }}" class="grid h-full min-h-0 grid-rows-[minmax(0,1fr)_auto] bg-white" data-workspace-async-form data-workspace-success="Mesa cambiada.">
    @csrf

    <div class="min-h-0 overflow-y-auto p-4">
        <div class="grid gap-3 md:grid-cols-[260px_1fr]">
            <aside class="rounded-2xl border border-[#d9e5f3] bg-[#f8fbff] p-4">
                <div class="text-xs font-black uppercase text-[#52698f]">Mesa actual</div>
                <div class="mt-2 text-4xl font-black">Mesa {{ $orden->mesa?->numero }}</div>
                <div class="mt-1 text-sm font-bold text-[#52698f]">{{ $orden->mesa?->area?->nombre ?? 'Sin area' }}</div>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <div class="rounded-xl bg-white p-3">
                        <div class="text-2xl font-black">{{ $orden->numero_personas }}</div>
                        <div class="text-[11px] font-black uppercase text-[#52698f]">Comensales</div>
                    </div>
                    <div class="rounded-xl bg-white p-3">
                        <div class="text-2xl font-black">{{ $totalProductos }}</div>
                        <div class="text-[11px] font-black uppercase text-[#52698f]">Productos</div>
                    </div>
                </div>
                <div class="mt-4 rounded-xl bg-white p-3 text-sm font-bold text-[#52698f]">
                    <div class="flex justify-between gap-3">
                        <span>Total</span>
                        <span class="font-black text-[#10264a]">${{ number_format((float) $orden->total, 2) }}</span>
                    </div>
                </div>
            </aside>

            <section class="min-w-0 rounded-2xl border border-[#d9e5f3] bg-white p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-black uppercase text-[#52698f]">Cambiar a</div>
                        <h3 class="mt-1 text-2xl font-black text-[#10264a]">Selecciona una mesa libre</h3>
                    </div>
                    <span class="rounded-xl bg-emerald-50 px-3 py-2 text-center text-sm font-black text-emerald-700">{{ $mesasDisponibles->count() }} libres</span>
                </div>

                <div class="mt-4 hidden rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-sm font-black text-red-700" data-workspace-form-error></div>

                @if ($mesasDisponibles->isNotEmpty())
                    <div class="mt-4 max-h-[52dvh] space-y-4 overflow-y-auto pr-1">
                        @foreach ($mesasPorArea as $areaNombre => $mesas)
                            <section>
                                <h4 class="mb-2 text-sm font-black uppercase text-[#52698f]">{{ $areaNombre }}</h4>
                                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($mesas as $mesa)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="mesa_id" value="{{ $mesa->id }}" class="peer sr-only" required>
                                            <span class="block rounded-xl border border-[#d9e5f3] bg-[#f8fbff] p-3 shadow-sm peer-checked:border-[#10264a] peer-checked:bg-[#eef5ff] peer-checked:ring-2 peer-checked:ring-[#10264a]/10">
                                                <span class="block text-xl font-black">Mesa {{ $mesa->numero }}</span>
                                                <span class="mt-1 block text-xs font-bold text-[#52698f]">{{ $mesa->nombre ?: 'Disponible' }} · Cap. {{ $mesa->capacidad }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                @else
                    <div class="mt-4 grid min-h-52 place-items-center rounded-xl border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-6 text-center">
                        <div>
                            <div class="text-xl font-black">No hay mesas libres</div>
                            <p class="mt-1 text-sm font-bold text-[#52698f]">Libera una mesa antes de mover esta cuenta.</p>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <footer class="flex shrink-0 items-center justify-between gap-3 border-t border-[#d9e5f3] bg-white p-4">
        <button type="button" class="h-11 rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#10264a]" data-workspace-modal-close>Cancelar</button>
        <button type="submit" class="h-12 rounded-xl bg-[#10264a] px-5 text-sm font-black text-white shadow-[0_14px_30px_rgba(16,38,74,0.24)]" @disabled($mesasDisponibles->isEmpty())>
            Cambiar mesa
        </button>
    </footer>
</form>
