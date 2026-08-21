<x-layouts::app :title="'Cambiar mesa'">
    @php
        $currentTeam = request()->route('current_team');
        $detallesActivos = $orden->detalles->where('estado', '!=', 'CANCELADO');
        $totalProductos = $detallesActivos->sum(fn ($detalle) => (int) $detalle->cantidad);
        $mesasPorArea = $mesasDisponibles->groupBy(fn ($mesa) => $mesa->area?->nombre ?? 'Sin area');
        $selectedMesa = (int) old('mesa_id');
    @endphp

    <div class="min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1380px] space-y-4">
            @include('admin.partials.flash')

            <section class="admin-fade-up overflow-hidden rounded-lg border border-white/80 bg-white shadow-[0_22px_70px_rgba(16,38,74,0.12)]">
                <div class="grid gap-0 xl:grid-cols-[360px_1fr]">
                    <aside class="border-b border-[#e5eef8] bg-[#f8fbff] p-4 xl:border-b-0 xl:border-r">
                        <a
                            href="{{ route('admin.mesas-control.index', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                            class="inline-flex h-10 items-center justify-center rounded-lg border border-[#cfe0f4] bg-white px-4 text-sm font-black text-[#154a9a] shadow-sm transition hover:-translate-y-0.5 hover:border-[#b9cce8] active:scale-[0.98]"
                        >
                            Volver a la cuenta
                        </a>

                        <div class="mt-5 rounded-lg border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_34px_rgba(16,38,74,0.08)]">
                            <p class="text-xs font-black uppercase tracking-wide text-[#5e7397]">Mesa actual</p>
                            <div class="mt-2 flex items-start justify-between gap-4">
                                <div>
                                    <h1 class="text-4xl font-black text-[#10264a]">Mesa {{ $orden->mesa?->numero }}</h1>
                                    <p class="mt-1 text-sm font-bold text-[#52698f]">{{ $orden->mesa?->area?->nombre ?? 'Sin area' }}</p>
                                </div>
                                <span class="rounded-full bg-sky-100 px-3 py-1 text-xs font-black uppercase text-sky-700">Ocupada</span>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <div class="rounded-lg bg-[#eef5ff] px-3 py-3">
                                    <div class="text-2xl font-black text-[#154a9a]">{{ $orden->numero_personas }}</div>
                                    <div class="text-[11px] font-black uppercase text-[#5e7397]">Comensales</div>
                                </div>
                                <div class="rounded-lg bg-[#fff7df] px-3 py-3">
                                    <div class="text-2xl font-black text-[#9a5b11]">{{ (float) $totalProductos }}</div>
                                    <div class="text-[11px] font-black uppercase text-[#5e7397]">Productos</div>
                                </div>
                            </div>

                            <div class="mt-4 rounded-lg bg-[#f8fbff] p-3">
                                <div class="flex items-center justify-between text-sm font-bold text-[#46648e]">
                                    <span>Folio</span>
                                    <span>{{ $orden->folio }}</span>
                                </div>
                                <div class="mt-2 flex items-center justify-between text-sm font-bold text-[#46648e]">
                                    <span>Mesero</span>
                                    <span class="max-w-44 break-words text-right leading-tight">{{ $orden->mesero?->name ?? 'Sin mesero' }}</span>
                                </div>
                                <div class="mt-2 flex items-center justify-between border-t border-[#d9e5f3] pt-2 text-xl font-black text-[#10264a]">
                                    <span>Total</span>
                                    <span>${{ number_format((float) $orden->total, 2) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 rounded-lg border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_34px_rgba(16,38,74,0.08)]">
                            <p class="text-xs font-black uppercase tracking-wide text-[#5e7397]">Que pasara</p>
                            <div class="mt-3 grid gap-2 text-sm font-bold text-[#31527f]">
                                <div class="rounded-lg bg-[#eef5ff] px-3 py-2">La cuenta se mueve completa.</div>
                                <div class="rounded-lg bg-[#eafaf7] px-3 py-2">La mesa nueva queda ocupada.</div>
                                <div class="rounded-lg bg-[#fff7df] px-3 py-2">La mesa anterior queda libre.</div>
                            </div>
                        </div>
                    </aside>

                    <section class="p-4 sm:p-5">
                        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <p class="text-xs font-black uppercase tracking-wide text-[#5e7397]">Destino</p>
                                <h2 class="text-3xl font-black text-[#10264a]">Selecciona una mesa libre</h2>
                                <p class="mt-1 text-sm font-bold text-[#52698f]">
                                    Solo aparecen mesas desocupadas y sin orden abierta.
                                </p>
                            </div>
                            <div class="rounded-lg bg-[#eafaf7] px-4 py-3 text-center">
                                <div class="text-2xl font-black text-[#0f766e]">{{ $mesasDisponibles->count() }}</div>
                                <div class="text-[11px] font-black uppercase text-[#5e7397]">Libres</div>
                            </div>
                        </div>

                        @error('mesa_id')
                            <div class="mb-4 rounded-lg border border-red-100 bg-red-50 px-4 py-3 text-sm font-black text-red-700">
                                {{ $message }}
                            </div>
                        @enderror

                        @if ($mesasDisponibles->isNotEmpty())
                            <form method="POST" action="{{ route('admin.mesas-control.guardar-cambio-mesa', ['current_team' => $currentTeam, 'orden' => $orden]) }}" class="space-y-5" data-mesa-switcher>
                                @csrf

                                <div id="mesa-switcher-grid" class="max-h-[calc(100vh-300px)] space-y-5 overflow-y-auto pr-1">
                                    @foreach ($mesasPorArea as $areaNombre => $mesas)
                                        <section class="admin-fade-up rounded-lg border border-[#d9e5f3] bg-[#fbfdff] p-3" style="animation-delay: {{ $loop->index * 70 }}ms" data-mesa-switcher-section>
                                            <div class="mb-3 flex items-center justify-between gap-3">
                                                <div>
                                                    <h3 class="text-lg font-black text-[#10264a]">{{ $areaNombre }}</h3>
                                                    <p class="text-xs font-bold text-[#6d82a5]">{{ $mesas->count() }} mesas disponibles</p>
                                                </div>
                                                <span class="rounded-full bg-white px-3 py-1 text-xs font-black uppercase text-[#52698f] shadow-sm">Libre</span>
                                            </div>

                                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                                                @foreach ($mesas as $mesa)
                                                    @php
                                                        $isSelected = $selectedMesa === $mesa->id;
                                                    @endphp

                                                    <label class="mesa-option relative block cursor-pointer" data-mesa-switcher-card>
                                                        <input
                                                            type="radio"
                                                            name="mesa_id"
                                                            value="{{ $mesa->id }}"
                                                            class="sr-only"
                                                            required
                                                            @checked($isSelected)
                                                        >

                                                        <span class="mesa-option-card block min-h-36 rounded-lg border border-[#d9e5f3] bg-white p-4 shadow-[0_12px_30px_rgba(16,38,74,0.08)]">
                                                            <span class="flex items-start justify-between gap-3">
                                                                <span>
                                                                    <span class="block text-3xl font-black">Mesa {{ $mesa->numero }}</span>
                                                                    <span class="mesa-option-muted mt-1 block text-xs font-black uppercase tracking-wide text-[#6d82a5]">{{ $mesa->nombre ?: 'Disponible' }}</span>
                                                                </span>
                                                                <span class="mesa-option-pill rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-black uppercase text-emerald-700">
                                                                    Libre
                                                                </span>
                                                            </span>

                                                            <span class="mt-4 grid grid-cols-2 gap-2">
                                                                <span class="mesa-option-soft rounded-lg bg-[#eef5ff] px-3 py-2">
                                                                    <span class="block text-xl font-black">{{ $mesa->capacidad }}</span>
                                                                    <span class="mesa-option-muted block text-[10px] font-black uppercase tracking-wide text-[#5e7397]">Capacidad</span>
                                                                </span>
                                                                <span class="mesa-option-soft rounded-lg bg-[#fff7df] px-3 py-2">
                                                                    <span class="block text-xl font-black">{{ $orden->numero_personas }}</span>
                                                                    <span class="mesa-option-muted block text-[10px] font-black uppercase tracking-wide text-[#5e7397]">Cuenta</span>
                                                                </span>
                                                            </span>

                                                            <span class="mesa-option-selected mt-3 hidden rounded-lg bg-[#10264a] px-3 py-2 text-center text-sm font-black text-white shadow-[0_10px_24px_rgba(16,38,74,0.18)]">
                                                                Mesa seleccionada
                                                            </span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </section>
                                    @endforeach
                                </div>

                                <div id="mesa-switcher-pagination" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#d9e5f3] bg-[#f8fbff] px-3 py-2 text-xs font-black text-[#31527f]">
                                    <span id="mesa-switcher-pagination-info">Mesas libres</span>
                                    <div class="flex items-center gap-2">
                                        <button id="mesa-switcher-pagination-prev" type="button" class="h-9 rounded-lg border border-[#d9e5f3] bg-white px-3 active:scale-95">Anterior</button>
                                        <span id="mesa-switcher-pagination-page" class="min-w-20 text-center text-[#10264a]">1 / 1</span>
                                        <button id="mesa-switcher-pagination-next" type="button" class="h-9 rounded-lg border border-[#d9e5f3] bg-white px-3 active:scale-95">Siguiente</button>
                                    </div>
                                </div>

                                <div class="sticky bottom-0 z-10 rounded-lg border border-[#d9e5f3] bg-white/95 p-3 shadow-[0_-14px_34px_rgba(16,38,74,0.10)] backdrop-blur">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="text-sm font-bold text-[#52698f]">
                                            Elige una mesa libre y confirma para mover la cuenta completa.
                                        </div>
                                        <button
                                            type="submit"
                                            class="inline-flex h-12 items-center justify-center rounded-lg bg-[#10264a] px-5 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.22)] transition hover:-translate-y-0.5 hover:shadow-[0_18px_34px_rgba(16,38,74,0.26)] active:scale-[0.98]"
                                        >
                                            Confirmar cambio de mesa
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @else
                            <div class="grid min-h-[420px] place-items-center rounded-lg border border-dashed border-[#c9d8ec] bg-[#f8fbff] p-8 text-center">
                                <div class="max-w-md">
                                    <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="mx-auto h-20 w-20 rounded-lg bg-black object-contain p-1">
                                    <div class="mt-4 text-3xl font-black text-[#10264a]">No hay mesas libres</div>
                                    <p class="mt-2 text-sm font-bold text-[#52698f]">
                                        Libera una mesa, cancela una orden o revisa el catalogo de mesas para poder mover esta cuenta.
                                    </p>
                                    <a
                                        href="{{ route('admin.mesas-control.index', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                                        class="mt-5 inline-flex h-11 items-center justify-center rounded-lg bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.22)] active:scale-[0.98]"
                                    >
                                        Volver a mesas ocupadas
                                    </a>
                                </div>
                            </div>
                        @endif
                    </section>
                </div>
            </section>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const grid = document.getElementById('mesa-switcher-grid');
            const cards = Array.from(document.querySelectorAll('[data-mesa-switcher-card]'));
            const sections = Array.from(document.querySelectorAll('[data-mesa-switcher-section]'));
            const pagination = document.getElementById('mesa-switcher-pagination');
            const info = document.getElementById('mesa-switcher-pagination-info');
            const pageLabel = document.getElementById('mesa-switcher-pagination-page');
            const prev = document.getElementById('mesa-switcher-pagination-prev');
            const next = document.getElementById('mesa-switcher-pagination-next');
            const pageSize = 12;
            let page = 1;

            function renderMesaSwitcher() {
                const totalPages = Math.max(1, Math.ceil(cards.length / pageSize));
                page = Math.min(Math.max(1, page), totalPages);
                const start = (page - 1) * pageSize;
                const end = start + pageSize;

                cards.forEach(function (card, index) {
                    card.classList.toggle('hidden', index < start || index >= end);
                });

                sections.forEach(function (section) {
                    const hasVisibleCards = Array.from(section.querySelectorAll('[data-mesa-switcher-card]'))
                        .some(function (card) {
                            return ! card.classList.contains('hidden');
                        });

                    section.classList.toggle('hidden', ! hasVisibleCards);
                });

                pagination?.classList.toggle('hidden', cards.length <= pageSize);

                if (info) {
                    info.textContent = cards.length === 0 ? 'Sin mesas libres' : 'Mostrando ' + (start + 1) + '-' + Math.min(end, cards.length) + ' de ' + cards.length + ' mesas libres';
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
                renderMesaSwitcher();
                grid?.scrollTo({ top: 0, behavior: 'smooth' });
            });

            next?.addEventListener('click', function () {
                page += 1;
                renderMesaSwitcher();
                grid?.scrollTo({ top: 0, behavior: 'smooth' });
            });

            renderMesaSwitcher();
        });
    </script>
</x-layouts::app>
