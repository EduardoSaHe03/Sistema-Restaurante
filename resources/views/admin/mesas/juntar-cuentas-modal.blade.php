@php
    $currentTeam = request()->route('current_team');
    $detallesDestino = $orden->detalles->where('estado', '!=', 'CANCELADO');
    $productosDestino = $detallesDestino->sum(fn ($detalle) => (int) $detalle->cantidad);
    $referenciaDestino = $orden->mesa ? 'Mesa '.$orden->mesa->numero : ($orden->cliente_nombre ?: 'Cuenta sin mesa');
@endphp

<form method="POST" action="{{ route('admin.mesas-control.guardar-juntar-cuentas', ['current_team' => $currentTeam, 'orden' => $orden]) }}" class="grid h-full min-h-0 grid-rows-[minmax(0,1fr)_auto] bg-white" data-workspace-async-form data-workspace-success="Cuentas juntadas correctamente.">
    @csrf

    <div class="min-h-0 overflow-y-auto p-4">
        <div class="grid gap-3 lg:grid-cols-[300px_1fr]">
            <aside class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                <div class="text-xs font-black uppercase text-emerald-700">Cuenta principal</div>
                <div class="mt-2 text-3xl font-black text-[#10264a]">{{ $referenciaDestino }}</div>
                <div class="mt-1 text-sm font-bold text-emerald-800">{{ $orden->mesero?->name ?? 'Sin mesero' }}</div>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    <div class="rounded-xl bg-white p-3">
                        <div class="text-2xl font-black" data-merge-base-count>{{ $productosDestino }}</div>
                        <div class="text-[11px] font-black uppercase text-[#52698f]">Productos</div>
                    </div>
                    <div class="rounded-xl bg-white p-3">
                        <div class="text-2xl font-black">${{ number_format((float) $orden->total, 2) }}</div>
                        <div class="text-[11px] font-black uppercase text-[#52698f]">Total actual</div>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border border-emerald-200 bg-white p-3">
                    <div class="text-xs font-black uppercase text-[#52698f]">Después de juntar</div>
                    <div class="mt-2 flex items-end justify-between gap-3">
                        <div>
                            <div class="text-3xl font-black text-[#10264a]" data-merge-preview-total>${{ number_format((float) $orden->total, 2) }}</div>
                            <div class="text-xs font-black text-[#52698f]" data-merge-preview-count>{{ $productosDestino }} productos</div>
                        </div>
                        <div class="rounded-lg bg-emerald-100 px-2 py-1 text-xs font-black text-emerald-800">Destino</div>
                    </div>
                </div>

                <p class="mt-3 text-xs font-bold leading-relaxed text-emerald-900">
                    Los productos se moveran a esta cuenta. La cuenta origen quedara cancelada con trazabilidad de fusion.
                </p>
            </aside>

            <section class="min-w-0 rounded-2xl border border-[#d9e5f3] bg-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-black uppercase text-[#52698f]">Cuenta a juntar</div>
                        <h3 class="mt-1 text-2xl font-black text-[#10264a]">Selecciona la cuenta origen</h3>
                    </div>
                    <span class="rounded-xl bg-blue-50 px-3 py-2 text-center text-sm font-black text-[#005f7f]">{{ $cuentasCompatibles->count() }} compatibles</span>
                </div>

                <div class="mt-4 hidden rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-sm font-black text-red-700" data-workspace-form-error></div>

                @if ($cuentasCompatibles->isNotEmpty())
                    <label class="mt-4 block">
                        <span class="text-xs font-black uppercase text-[#52698f]">Buscar cuenta</span>
                        <input type="search" class="mt-1 h-11 w-full rounded-xl border border-[#c9d8ec] px-3 text-sm font-bold outline-none focus:border-[#10264a] focus:ring-4 focus:ring-[#10264a]/10" placeholder="Mesa, folio o mesero" data-merge-search>
                    </label>

                    <div class="mt-4 max-h-[52dvh] space-y-2 overflow-y-auto pr-1" data-merge-list>
                        @foreach ($cuentasCompatibles as $cuenta)
                            @php
                                $detallesCuenta = $cuenta->detalles->where('estado', '!=', 'CANCELADO');
                                $productosCuenta = $detallesCuenta->sum(fn ($detalle) => (int) $detalle->cantidad);
                                $referenciaCuenta = $cuenta->mesa ? 'Mesa '.$cuenta->mesa->numero : ($cuenta->cliente_nombre ?: 'Cuenta sin mesa '.$cuenta->folio);
                                $textoBusqueda = \Illuminate\Support\Str::lower($referenciaCuenta.' '.$cuenta->folio.' '.($cuenta->mesero?->name ?? ''));
                            @endphp
                            <label class="block cursor-pointer" data-merge-option data-merge-search-text="{{ $textoBusqueda }}">
                                <input
                                    type="radio"
                                    name="orden_origen_id"
                                    value="{{ $cuenta->id }}"
                                    class="peer sr-only"
                                    required
                                    data-merge-radio
                                    data-label="{{ $referenciaCuenta }}"
                                    data-total="{{ number_format((float) $cuenta->total, 2, '.', '') }}"
                                    data-count="{{ $productosCuenta }}"
                                >
                                <span class="grid gap-3 rounded-xl border border-[#d9e5f3] bg-[#f8fbff] p-3 shadow-sm peer-checked:border-[#10264a] peer-checked:bg-[#eef5ff] peer-checked:ring-2 peer-checked:ring-[#10264a]/10 sm:grid-cols-[1fr_auto] sm:items-center">
                                    <span class="min-w-0">
                                        <span class="block text-lg font-black text-[#10264a]">🔗 {{ $referenciaCuenta }}</span>
                                        <span class="mt-1 block text-xs font-bold uppercase text-[#52698f]">
                                            {{ $cuenta->mesero?->name ?? 'Sin mesero' }} · {{ $productosCuenta }} productos · {{ $cuenta->folio }}
                                        </span>
                                    </span>
                                    <span class="text-right">
                                        <span class="block text-xl font-black text-[#10264a]">${{ number_format((float) $cuenta->total, 2) }}</span>
                                        <span class="text-xs font-black uppercase text-[#52698f]">{{ $cuenta->estado }}</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div class="mt-4 grid min-h-52 place-items-center rounded-xl border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-6 text-center">
                        <div>
                            <div class="text-xl font-black">No hay cuentas compatibles</div>
                            <p class="mt-1 text-sm font-bold text-[#52698f]">Solo se pueden juntar cuentas abiertas, sin pagos registrados y sin ticket impreso.</p>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <footer class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-[#d9e5f3] bg-white p-4">
        <div class="min-w-0 text-sm font-black text-[#52698f]" data-merge-confirm>Selecciona una cuenta origen para continuar.</div>
        <div class="flex gap-2">
            <button type="button" class="h-11 rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#10264a]" data-workspace-modal-close>Cancelar</button>
            <button type="submit" class="h-12 rounded-xl bg-[#10264a] px-5 text-sm font-black text-white shadow-[0_14px_30px_rgba(16,38,74,0.24)]" disabled data-merge-submit>
                🔗 Juntar cuentas
            </button>
        </div>
    </footer>
</form>

<script>
(() => {
    const root = document.currentScript.closest('[data-workspace-modal-content]') || document;
    const baseTotal = {{ number_format((float) $orden->total, 2, '.', '') }};
    const baseCount = {{ (int) $productosDestino }};
    const destinationLabel = {{ \Illuminate\Support\Js::from($referenciaDestino) }};
    const search = root.querySelector('[data-merge-search]');
    const options = Array.from(root.querySelectorAll('[data-merge-option]'));
    const submit = root.querySelector('[data-merge-submit]');
    const confirm = root.querySelector('[data-merge-confirm]');
    const previewTotal = root.querySelector('[data-merge-preview-total]');
    const previewCount = root.querySelector('[data-merge-preview-count]');

    const money = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

    search?.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        options.forEach((option) => {
            option.classList.toggle('hidden', term !== '' && !option.dataset.mergeSearchText.includes(term));
        });
    });

    root.querySelectorAll('[data-merge-radio]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const total = Number.parseFloat(radio.dataset.total || '0');
            const count = Number.parseInt(radio.dataset.count || '0', 10);

            if (submit) submit.disabled = false;
            if (confirm) confirm.textContent = `Se juntara ${radio.dataset.label} en ${destinationLabel}.`;
            if (previewTotal) previewTotal.textContent = money.format(baseTotal + total);
            if (previewCount) previewCount.textContent = `${baseCount + count} productos`;
        });
    });
})();
</script>
