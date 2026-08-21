@php
    $currentTeam = request()->route('current_team');
    $detallesActivos = $orden->detalles->where('estado', '!=', 'CANCELADO');
    $totalProductos = $detallesActivos->sum(fn ($detalle) => (int) $detalle->cantidad);
@endphp

<form method="POST" action="{{ route('admin.mesas-control.guardar-cambio-mesero', ['current_team' => $currentTeam, 'orden' => $orden]) }}" class="grid h-full min-h-0 grid-rows-[minmax(0,1fr)_auto] bg-white" data-workspace-async-form data-workspace-success="Mesero cambiado.">
    @csrf

    <div class="min-h-0 overflow-y-auto p-4">
        <div class="grid gap-3 md:grid-cols-[280px_1fr]">
            <aside class="rounded-2xl border border-[#d9e5f3] bg-[#f8fbff] p-4">
                <div class="text-xs font-black uppercase text-[#52698f]">Cuenta actual</div>
                <div class="mt-2 text-3xl font-black text-[#10264a]">{{ $orden->mesa ? 'Mesa '.$orden->mesa->numero : ($orden->cliente_nombre ?: 'Cuenta sin mesa') }}</div>
                <div class="mt-1 text-sm font-bold text-[#52698f]">{{ $orden->mesa?->area?->nombre ?? 'Comedor' }}</div>

                <div class="mt-4 rounded-xl bg-white p-3">
                    <div class="text-xs font-black uppercase text-[#52698f]">Mesero actual</div>
                    <div class="mt-1 text-lg font-black text-[#10264a]">{{ $orden->mesero?->name ?? 'Sin mesero asignado' }}</div>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    <div class="rounded-xl bg-white p-3">
                        <div class="text-2xl font-black">{{ $totalProductos }}</div>
                        <div class="text-[11px] font-black uppercase text-[#52698f]">Productos</div>
                    </div>
                    <div class="rounded-xl bg-white p-3">
                        <div class="text-2xl font-black">{{ $orden->numero_personas }}</div>
                        <div class="text-[11px] font-black uppercase text-[#52698f]">Comensales</div>
                    </div>
                </div>

                <div class="mt-3 rounded-xl bg-white p-3 text-sm font-bold text-[#52698f]">
                    <div class="flex justify-between gap-3">
                        <span>Total</span>
                        <span class="font-black text-[#10264a]">${{ number_format((float) $orden->total, 2) }}</span>
                    </div>
                </div>
            </aside>

            <section class="min-w-0 rounded-2xl border border-[#d9e5f3] bg-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-black uppercase text-[#52698f]">Cambiar responsable</div>
                        <h3 class="mt-1 text-2xl font-black text-[#10264a]">Selecciona el nuevo mesero</h3>
                    </div>
                    <span class="rounded-xl bg-emerald-50 px-3 py-2 text-center text-sm font-black text-emerald-700">{{ $meserosDisponibles->count() }} disponibles</span>
                </div>

                <div class="mt-4 hidden rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-sm font-black text-red-700" data-workspace-form-error></div>

                @if ($meserosDisponibles->isNotEmpty())
                    <label class="mt-4 block">
                        <span class="text-xs font-black uppercase text-[#52698f]">Buscar mesero</span>
                        <input type="search" class="mt-1 h-11 w-full rounded-xl border border-[#c9d8ec] px-3 text-sm font-bold outline-none focus:border-[#10264a] focus:ring-4 focus:ring-[#10264a]/10" placeholder="Nombre del mesero" data-waiter-search>
                    </label>

                    <div class="mt-4 max-h-[52dvh] space-y-2 overflow-y-auto pr-1" data-waiter-list>
                        @foreach ($meserosDisponibles as $mesero)
                            <label class="block cursor-pointer" data-waiter-option data-waiter-name="{{ \Illuminate\Support\Str::lower($mesero->name) }}">
                                <input type="radio" name="mesero_id" value="{{ $mesero->id }}" class="peer sr-only" required data-waiter-radio data-waiter-label="{{ $mesero->name }}">
                                <span class="grid gap-1 rounded-xl border border-[#d9e5f3] bg-[#f8fbff] p-3 shadow-sm peer-checked:border-[#10264a] peer-checked:bg-[#eef5ff] peer-checked:ring-2 peer-checked:ring-[#10264a]/10">
                                    <span class="text-lg font-black text-[#10264a]">👤 {{ $mesero->name }}</span>
                                    <span class="text-xs font-bold uppercase text-[#52698f]">{{ $mesero->role?->nombre ?? 'Mesero' }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div class="mt-4 grid min-h-52 place-items-center rounded-xl border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-6 text-center">
                        <div>
                            <div class="text-xl font-black">No hay meseros disponibles</div>
                            <p class="mt-1 text-sm font-bold text-[#52698f]">Activa o asigna un usuario con rol MESERO antes de cambiar esta cuenta.</p>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>

    <footer class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-[#d9e5f3] bg-white p-4">
        <div class="min-w-0 text-sm font-black text-[#52698f]" data-waiter-confirm>Selecciona un mesero para continuar.</div>
        <div class="flex gap-2">
            <button type="button" class="h-11 rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#10264a]" data-workspace-modal-close>Cancelar</button>
            <button type="submit" class="h-12 rounded-xl bg-[#10264a] px-5 text-sm font-black text-white shadow-[0_14px_30px_rgba(16,38,74,0.24)]" disabled data-waiter-submit>
                👤 Cambiar mesero
            </button>
        </div>
    </footer>
</form>

<script>
(() => {
    const root = document.currentScript.closest('[data-workspace-modal-content]') || document;
    const search = root.querySelector('[data-waiter-search]');
    const options = Array.from(root.querySelectorAll('[data-waiter-option]'));
    const submit = root.querySelector('[data-waiter-submit]');
    const confirm = root.querySelector('[data-waiter-confirm]');

    search?.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        options.forEach((option) => {
            option.classList.toggle('hidden', term !== '' && !option.dataset.waiterName.includes(term));
        });
    });

    root.querySelectorAll('[data-waiter-radio]').forEach((radio) => {
        radio.addEventListener('change', () => {
            if (submit) submit.disabled = false;
            if (confirm) confirm.textContent = `Nuevo responsable: ${radio.dataset.waiterLabel}`;
        });
    });
})();
</script>
