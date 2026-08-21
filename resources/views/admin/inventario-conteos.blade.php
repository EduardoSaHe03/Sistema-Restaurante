<x-layouts::app :title="'Contar inventario'">
    @php
        $currentTeam = request()->route('current_team');
        $input = 'h-11 w-full rounded-xl border border-[#cfe0f4] bg-white px-3 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $textarea = 'w-full rounded-xl border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $label = 'text-[11px] font-black uppercase tracking-wide text-[#5e7397]';
        $panel = 'rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_18px_48px_rgba(16,38,74,0.10)]';
        $button = 'inline-flex h-11 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.20)] transition hover:-translate-y-0.5 active:scale-[0.98]';
        $danger = 'inline-flex h-11 items-center justify-center rounded-xl bg-red-600 px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(220,38,38,0.18)] transition hover:bg-red-700 active:scale-[0.98]';
    @endphp

    <style>
        @keyframes inventoryRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .inventory-card { animation: inventoryRise .28s ease both; }
        .purchase-field-error { min-height: 1rem; color: #b91c1c; font-size: .72rem; font-weight: 900; }
    </style>

    <div class="min-h-screen bg-[#edf4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1580px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'conteos'])

            <section class="{{ $panel }} inventory-card p-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="{{ $label }}">Inventario fisico</p>
                        <h1 class="text-3xl font-black">Contar inventario y registrar perdidas</h1>
                    </div>
                    <form method="GET" class="grid w-full gap-2 sm:w-auto sm:grid-cols-[180px_180px_auto]">
                        <input type="date" name="desde" value="{{ $desde->toDateString() }}" class="{{ $input }}">
                        <input type="date" name="hasta" value="{{ $hasta->toDateString() }}" class="{{ $input }}">
                        <button class="{{ $button }}">Filtrar</button>
                    </form>
                </div>
            </section>

            <section class="{{ $panel }} inventory-card border-l-4 border-l-emerald-600 p-5">
                <div class="grid gap-4 xl:grid-cols-[1fr_1.2fr] xl:items-end">
                    <div>
                        <p class="{{ $label }}">Conteo con foto</p>
                        <h2 class="text-2xl font-black">Subir foto del inventario contado</h2>
                        <p class="mt-2 text-sm font-bold text-[#52698f]">Se muestra la foto primero, se comparan los renglones con el stock del sistema y se generan recomendaciones antes de aplicar diferencias.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.inventario.conteos.documentos.store', ['current_team' => $currentTeam]) }}" enctype="multipart/form-data" class="grid gap-3 md:grid-cols-[1fr_auto]">
                        @csrf
                        <input type="file" name="foto" accept="image/*,application/pdf" required class="{{ $input }} py-2">
                        <button class="{{ $button }}">Revisar conteo</button>
                    </form>
                </div>
            </section>

            <section class="grid gap-4 2xl:grid-cols-[1.15fr_.85fr]">
                <form method="POST" action="{{ route('admin.inventario.conteos.store', ['current_team' => $currentTeam]) }}" class="{{ $panel }} inventory-card p-5" data-simple-inventory-form data-critical-form>
                    @csrf
                    <input type="hidden" name="request_uuid" value="{{ old('request_uuid') }}" data-request-uuid>

                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="{{ $label }}">Contar inventario</p>
                            <h2 class="text-2xl font-black">Cantidad fisica encontrada</h2>
                        </div>
                        <label class="grid min-w-60 gap-1">
                            <span class="{{ $label }}">Tipo de conteo</span>
                            <select name="tipo" class="{{ $input }}">
                                <option value="NORMAL" @selected(old('tipo', 'NORMAL') === 'NORMAL')>Conteo normal</option>
                                <option value="INICIAL_PRODUCCION" @selected(old('tipo') === 'INICIAL_PRODUCCION')>Conteo inicial de produccion</option>
                            </select>
                        </label>
                    </div>

                    <p class="mt-4 rounded-2xl border border-[#d9e5f3] bg-[#eef5ff] px-4 py-3 text-sm font-black text-[#154a9a]">
                        El inventario se ajustara a la cantidad fisica encontrada cuando el conteo sea autorizado.
                    </p>

                    <div class="mt-5 grid gap-4 lg:grid-cols-[1.4fr_.7fr_.75fr]">
                        <div>
                            <label class="{{ $label }}" for="count-item-search">Insumo</label>
                            <input id="count-item-search" type="search" placeholder="Buscar o seleccionar insumo" class="{{ $input }} h-14 text-base" data-item-search>
                            <select name="detalles[0][inventario_item_id]" required class="{{ $input }} mt-2 h-14 text-base" data-item-select>
                                <option value="">Seleccionar insumo</option>
                                @foreach ($itemsCatalogo as $item)
                                    <option value="{{ $item->id }}" @selected(old('detalles.0.inventario_item_id') == $item->id)>{{ $item->nombre }} ({{ $item->unidad_medida }})</option>
                                @endforeach
                            </select>
                            @error('detalles.0.inventario_item_id')
                                <div class="purchase-field-error">{{ $message }}</div>
                            @enderror
                            @error('detalles')
                                <div class="purchase-field-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="count-quantity">Cantidad encontrada</label>
                            <input id="count-quantity" type="number" inputmode="decimal" step="0.0001" min="0.0001" name="detalles[0][stock_fisico]" value="{{ old('detalles.0.stock_fisico') }}" required placeholder="18" class="{{ $input }} h-14 text-base" data-capture-quantity>
                            @error('detalles.0.stock_fisico')
                                <div class="purchase-field-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="count-unit">Unidad</label>
                            <select id="count-unit" name="detalles[0][unidad_capturada]" required class="{{ $input }} h-14 text-base" data-capture-unit>
                                <option value="">Seleccionar unidad</option>
                                <option value="kilogramos" @selected(old('detalles.0.unidad_capturada') === 'kilogramos')>Kilogramo</option>
                                <option value="gramos" @selected(old('detalles.0.unidad_capturada') === 'gramos')>Gramo</option>
                                <option value="litros" @selected(old('detalles.0.unidad_capturada') === 'litros')>Litro</option>
                                <option value="mililitros" @selected(old('detalles.0.unidad_capturada') === 'mililitros')>Mililitro</option>
                                <option value="piezas" @selected(old('detalles.0.unidad_capturada', 'piezas') === 'piezas')>Pieza</option>
                            </select>
                            @error('detalles.0.unidad_capturada')
                                <div class="purchase-field-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-4 rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-4" data-piece-panel hidden>
                        <label class="flex cursor-pointer items-center gap-3 text-base font-black text-[#10264a]">
                            <input type="checkbox" name="detalles[0][indicar_contenido]" value="1" class="h-5 w-5 rounded border-[#cfe0f4]" data-piece-toggle @checked(old('detalles.0.indicar_contenido'))>
                            Indicar contenido por pieza?
                        </label>
                        <div class="mt-4 hidden grid gap-4 md:grid-cols-2" data-piece-fields>
                            <div>
                                <label class="{{ $label }}" for="count-piece-content">Contenido de cada pieza</label>
                                <input id="count-piece-content" type="number" inputmode="decimal" step="0.0001" min="0.0001" name="detalles[0][contenido_por_pieza]" value="{{ old('detalles.0.contenido_por_pieza') }}" placeholder="355" class="{{ $input }} h-14 text-base" data-piece-content disabled>
                                @error('detalles.0.contenido_por_pieza')
                                    <div class="purchase-field-error">{{ $message }}</div>
                                @enderror
                            </div>
                            <div>
                                <label class="{{ $label }}" for="count-content-unit">Unidad del contenido</label>
                                <select id="count-content-unit" name="detalles[0][unidad_contenido]" class="{{ $input }} h-14 text-base" data-content-unit disabled>
                                    <option value="">Seleccionar unidad</option>
                                    <option value="kilogramos" @selected(old('detalles.0.unidad_contenido') === 'kilogramos')>Kilogramo</option>
                                    <option value="gramos" @selected(old('detalles.0.unidad_contenido') === 'gramos')>Gramo</option>
                                    <option value="litros" @selected(old('detalles.0.unidad_contenido') === 'litros')>Litro</option>
                                    <option value="mililitros" @selected(old('detalles.0.unidad_contenido') === 'mililitros')>Mililitro</option>
                                </select>
                                @error('detalles.0.unidad_contenido')
                                    <div class="purchase-field-error">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="rounded-xl bg-[#eef5ff] px-4 py-3 text-base font-black text-[#154a9a] md:col-span-2" data-equivalence-summary hidden></div>
                        </div>
                    </div>

                    <textarea name="notas" rows="3" placeholder="Notas generales del conteo" class="{{ $textarea }} mt-4"></textarea>
                    <div class="mt-5 flex justify-end">
                        <button class="{{ $button }} h-12 px-6" data-submit-label="Guardar conteo">Guardar conteo</button>
                    </div>
                </form>

                <aside class="space-y-4">
                    <form method="POST" action="{{ route('admin.inventario.mermas.store', ['current_team' => $currentTeam]) }}" class="{{ $panel }} inventory-card p-5">
                        @csrf
                        <p class="{{ $label }}">Salida controlada</p>
                        <h2 class="text-2xl font-black">Registrar perdida o desperdicio</h2>
                        <div class="mt-4 grid gap-3">
                            <select name="inventario_item_id" required class="{{ $input }}">
                                <option value="">Seleccionar insumo</option>
                                @foreach ($itemsCatalogo as $item)
                                    <option value="{{ $item->id }}">{{ $item->nombre }} - stock {{ number_format((float) $item->stock_actual, 2) }}</option>
                                @endforeach
                            </select>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <input type="number" step="0.0001" min="0.0001" name="cantidad" required placeholder="Cantidad" class="{{ $input }}">
                                <input name="motivo" list="motivos-merma" required placeholder="Motivo" class="{{ $input }}">
                            </div>
                            <textarea name="descripcion" rows="4" placeholder="Detalle de la perdida, caducidad, dano o cortesia" class="{{ $textarea }}"></textarea>
                            <button class="{{ $danger }}">Descontar perdida</button>
                        </div>
                    </form>
                </aside>
            </section>

            <section class="{{ $panel }} inventory-card p-5">
                <p class="{{ $label }}">Conteos aplicados</p>
                <h2 class="text-2xl font-black">Diferencias registradas</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($conteos as $conteo)
                        <article class="rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="text-lg font-black">{{ $conteo->folio }}</div>
                                    <div class="text-xs font-bold uppercase tracking-wide text-[#6d82a5]">{{ $conteo->user?->name ?? 'Sistema' }} - {{ $conteo->contado_at?->format('d/m/Y H:i') }}</div>
                                </div>
                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-700">{{ $conteo->estado }}</span>
                            </div>
                            <div class="mt-3 grid gap-2 md:grid-cols-2">
                                @foreach ($conteo->detalles->where('diferencia', '!=', 0) as $detalle)
                                    <div class="rounded-xl bg-white p-3 text-sm">
                                        <div class="font-black">{{ $detalle->item?->nombre }}</div>
                                        <div class="mt-1 text-xs font-bold text-[#6d82a5]">
                                            Sistema {{ number_format((float) $detalle->stock_sistema, 2) }} - Fisico {{ number_format((float) $detalle->stock_fisico, 2) }} - Dif. {{ number_format((float) $detalle->diferencia, 2) }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#cfe0f4] p-8 text-center font-black text-[#6d82a5]">Sin conteos en este periodo.</div>
                    @endforelse
                </div>
                <div class="mt-3">{{ $conteos->links() }}</div>
            </section>
        </main>
    </div>

    <datalist id="motivos-merma">
        @foreach ($motivosMerma as $motivo)
            <option value="{{ $motivo }}">
        @endforeach
    </datalist>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('[data-simple-inventory-form]');

            function numberText(value) {
                return Number(value || 0).toLocaleString('es-MX', { maximumFractionDigits: 4 });
            }

            function updateEquivalence() {
                const quantity = Number(form?.querySelector('[data-capture-quantity]')?.value || 0);
                const content = Number(form?.querySelector('[data-piece-content]')?.value || 0);
                const unit = form?.querySelector('[data-content-unit]')?.value || '';
                const summary = form?.querySelector('[data-equivalence-summary]');
                const toggle = form?.querySelector('[data-piece-toggle]');
                const show = Boolean(summary && toggle?.checked && quantity > 0 && content > 0 && unit);

                if (! summary) {
                    return;
                }

                summary.hidden = ! show;
                if (show) {
                    summary.textContent = numberText(quantity) + ' piezas equivalen a ' + numberText(quantity * content) + ' ' + unit;
                }
            }

            function updatePieceFields() {
                const unit = form?.querySelector('[data-capture-unit]');
                const panel = form?.querySelector('[data-piece-panel]');
                const toggle = form?.querySelector('[data-piece-toggle]');
                const fields = form?.querySelector('[data-piece-fields]');
                const content = form?.querySelector('[data-piece-content]');
                const contentUnit = form?.querySelector('[data-content-unit]');
                const isPiece = unit?.value === 'piezas';
                const wantsContent = Boolean(isPiece && toggle?.checked);

                if (panel) {
                    panel.hidden = ! isPiece;
                }
                if (! isPiece && toggle) {
                    toggle.checked = false;
                }
                if (fields) {
                    fields.classList.toggle('hidden', ! wantsContent);
                }
                [content, contentUnit].forEach(function (field) {
                    if (! field) {
                        return;
                    }
                    field.disabled = ! wantsContent;
                    if (! wantsContent) {
                        field.value = '';
                    }
                });
                updateEquivalence();
            }

            function validateSimpleForm(event) {
                const item = form?.querySelector('[data-item-select]');
                const quantity = form?.querySelector('[data-capture-quantity]');
                const unit = form?.querySelector('[data-capture-unit]');
                const toggle = form?.querySelector('[data-piece-toggle]');
                const content = form?.querySelector('[data-piece-content]');
                const contentUnit = form?.querySelector('[data-content-unit]');

                if (! item?.value || Number(quantity?.value || 0) <= 0 || ! unit?.value || (toggle?.checked && (Number(content?.value || 0) <= 0 || ! contentUnit?.value))) {
                    event.preventDefault();
                    window.dispatchEvent(new CustomEvent('restaurante_demo:toast', { detail: { message: 'Completa insumo, cantidad y unidad antes de guardar.', tone: 'warning' } }));
                    return;
                }

                form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                    button.disabled = true;
                    button.textContent = 'Guardando...';
                });
            }

            form?.querySelector('[data-item-search]')?.addEventListener('input', function (event) {
                const term = event.target.value.trim().toLowerCase();
                form.querySelectorAll('[data-item-select] option').forEach(function (option, index) {
                    option.hidden = index > 0 && term && ! option.textContent.toLowerCase().includes(term);
                });
            });

            form?.querySelectorAll('[data-capture-unit], [data-piece-toggle]').forEach(function (field) {
                field.addEventListener('change', updatePieceFields);
            });
            form?.querySelectorAll('[data-capture-quantity], [data-piece-content], [data-content-unit]').forEach(function (field) {
                field.addEventListener('input', updateEquivalence);
                field.addEventListener('change', updateEquivalence);
            });
            form?.addEventListener('submit', validateSimpleForm);
            updatePieceFields();
        });
    </script>
</x-layouts::app>
