<x-layouts::app :title="'Compras'">
    @php
        $currentTeam = request()->route('current_team');
        $input = 'h-11 w-full rounded-xl border border-[#cfe0f4] bg-white px-3 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $textarea = 'w-full rounded-xl border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-bold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10';
        $label = 'text-[11px] font-black uppercase tracking-wide text-[#5e7397]';
        $panel = 'rounded-2xl border border-[#d9e5f3] bg-white shadow-[0_18px_48px_rgba(16,38,74,0.10)]';
        $button = 'inline-flex h-11 items-center justify-center rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-[0_14px_28px_rgba(16,38,74,0.20)] transition hover:-translate-y-0.5 active:scale-[0.98]';
        $secondaryButton = 'inline-flex h-11 items-center justify-center rounded-xl border border-[#cfe0f4] bg-white px-4 text-sm font-black text-[#154a9a] transition hover:border-[#154a9a] hover:bg-[#eef5ff] active:scale-[0.98]';
    @endphp

    <style>
        @keyframes inventoryRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .inventory-card { animation: inventoryRise .28s ease both; }
        .purchase-mode-card { border: 1px solid #cfe0f4; background: #f8fbff; border-radius: 1rem; padding: 1rem; text-align: left; transition: .18s ease; }
        .purchase-mode-card:hover { transform: translateY(-1px); border-color: #154a9a; box-shadow: 0 18px 42px rgba(16, 38, 74, .12); }
        .purchase-mode-card.is-active { background: #eef5ff; border-color: #154a9a; box-shadow: 0 16px 34px rgba(21, 74, 154, .14); }
        .purchase-step { display: inline-flex; align-items: center; gap: .5rem; border-radius: 999px; border: 1px solid #cfe0f4; background: white; padding: .6rem .85rem; color: #5e7397; font-size: .76rem; font-weight: 900; }
        .purchase-step.is-active { background: #10264a; border-color: #10264a; color: white; }
        .purchase-line-card { border: 1px solid #d9e5f3; background: #fbfdff; border-radius: 1rem; padding: 1rem; }
        .purchase-field-error { min-height: 1rem; color: #b91c1c; font-size: .72rem; font-weight: 900; }
    </style>

    <div class="min-h-screen bg-[#edf4fb] px-3 py-4 pb-28 text-[#10264a] lg:px-5">
        <main class="mx-auto max-w-[1580px] space-y-4">
            @include('admin.partials.flash')
            @include('admin.partials.inventario-nav', ['active' => 'compras'])

            @if ($errors->any())
                <section class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-black text-red-700">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </section>
            @endif

            <section class="{{ $panel }} inventory-card p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="{{ $label }}">Entrada de mercancia</p>
                        <h1 class="text-3xl font-black">Compras</h1>
                    </div>
                    <button type="button" class="{{ $secondaryButton }}" data-history-toggle>Ver historial de compras</button>
                </div>
            </section>

            <section class="{{ $panel }} inventory-card hidden p-5" data-history-panel>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="{{ $label }}">Historial</p>
                        <h2 class="text-2xl font-black">Compras registradas</h2>
                    </div>
                    <form method="GET" class="grid w-full gap-2 xl:w-auto xl:grid-cols-[180px_180px_220px_auto]">
                        <input type="date" name="desde" value="{{ $desde->toDateString() }}" class="{{ $input }}">
                        <input type="date" name="hasta" value="{{ $hasta->toDateString() }}" class="{{ $input }}">
                        <select name="proveedor_id" class="{{ $input }}">
                            <option value="">Todos los proveedores</option>
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id }}" @selected($proveedorSeleccionado === $proveedor->id)>{{ $proveedor->nombre }}</option>
                            @endforeach
                        </select>
                        <button class="{{ $button }}">Filtrar</button>
                    </form>
                </div>

                <div class="mt-4 grid gap-3 xl:grid-cols-2">
                    @forelse ($compras as $compra)
                        <article class="rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="text-lg font-black">{{ $compra->folio }}</div>
                                    <div class="mt-1 text-xs font-bold text-[#6d82a5]">{{ $compra->ubicacion?->nombre ?? 'Sin almacen' }} @if($compra->forma_pago) / {{ $compra->forma_pago }} @endif</div>
                                    <div class="text-xs font-bold uppercase tracking-wide text-[#6d82a5]">{{ $compra->proveedor?->nombre ?? 'Sin proveedor' }} - {{ $compra->comprado_at?->format('d/m/Y') }}</div>
                                </div>
                                <div class="rounded-xl bg-white px-3 py-2 text-right">
                                    <div class="{{ $label }}">Total</div>
                                    <div class="font-black">${{ number_format((float) $compra->total, 2) }}</div>
                                </div>
                            </div>
                            <div class="mt-3 space-y-2">
                                @foreach ($compra->detalles as $detalle)
                                    <div class="rounded-xl bg-white p-3 text-sm">
                                        <div class="flex justify-between gap-3 font-black">
                                            <span>{{ $detalle->item?->nombre }}</span>
                                            <span>{{ number_format((float) ($detalle->cantidad_stock ?: $detalle->cantidad), 2) }} {{ $detalle->item?->unidad_medida }}</span>
                                        </div>
                                        <div class="mt-1 text-xs font-bold text-[#6d82a5]">
                                            Compra: {{ number_format((float) ($detalle->cantidad_compra ?: $detalle->cantidad), 2) }} {{ $detalle->unidad_compra ?: 'unidad' }}
                                            @if ($detalle->cantidad_presentacion)
                                                - Contiene {{ number_format((float) $detalle->cantidad_presentacion, 2) }} {{ $detalle->unidad_presentacion ?: $detalle->item?->unidad_medida }}
                                            @endif
                                            - Costo stock ${{ number_format((float) $detalle->costo_unitario, 2) }}
                                            @if ($detalle->lote)
                                                - Lote {{ $detalle->lote }}
                                            @endif
                                            @if ($detalle->fecha_caducidad)
                                                - Caduca {{ $detalle->fecha_caducidad?->format('d/m/Y') }}
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-2 text-xs font-bold text-[#6d82a5]">Registrado por {{ $compra->user?->name ?? 'Sistema' }}</div>
                            @if ((float) $compra->impuestos > 0 || (float) $compra->descuentos > 0)
                                <div class="mt-1 text-xs font-bold text-[#6d82a5]">Impuestos ${{ number_format((float) $compra->impuestos, 2) }} / Descuento ${{ number_format((float) $compra->descuentos, 2) }}</div>
                            @endif
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-[#cfe0f4] p-8 text-center font-black text-[#6d82a5] xl:col-span-2">Sin compras en este periodo.</div>
                    @endforelse
                </div>
                <div class="mt-3">{{ $compras->links() }}</div>
            </section>

            <section class="{{ $panel }} inventory-card p-5" data-purchase-choice>
                <p class="{{ $label }}">Nueva compra</p>
                <h2 class="text-2xl font-black">Como deseas registrar la compra?</h2>
                <div class="mt-4 grid gap-3 md:grid-cols-2">
                    <button type="button" data-purchase-mode="manual" class="purchase-mode-card">
                        <div class="text-lg font-black text-[#10264a]">Registrar manualmente</div>
                        <p class="mt-1 text-sm font-bold leading-5 text-[#52698f]">Captura datos, agrega productos uno por uno y revisa antes de guardar.</p>
                    </button>
                    <button type="button" data-purchase-mode="photo" class="purchase-mode-card">
                        <div class="text-lg font-black text-[#10264a]">Subir ticket o factura</div>
                        <p class="mt-1 text-sm font-bold leading-5 text-[#52698f]">Sube foto o PDF para revisar lo leido antes de actualizar inventario.</p>
                    </button>
                </div>
            </section>

            <section class="{{ $panel }} inventory-card hidden border-l-4 border-l-[#154a9a] p-5" data-purchase-panel="photo">
                <div class="grid gap-4 xl:grid-cols-[1fr_1.4fr] xl:items-end">
                    <div>
                        <p class="{{ $label }}">Captura con archivo</p>
                        <h2 class="text-2xl font-black">Subir ticket o factura</h2>
                        <p class="mt-2 text-sm font-bold text-[#52698f]">Antes de afectar inventario se mostrara el documento para confirmar los renglones.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.inventario.compras.documentos.store', ['current_team' => $currentTeam]) }}" enctype="multipart/form-data" class="grid gap-3 lg:grid-cols-[1fr_220px_220px_auto]">
                        @csrf
                        <input type="file" name="foto" accept="image/*,application/pdf" required class="{{ $input }} py-2">
                        <select name="proveedor_restaurante_id" class="{{ $input }}">
                            <option value="">Proveedor</option>
                            @foreach ($proveedores as $proveedor)
                                <option value="{{ $proveedor->id }}">{{ $proveedor->nombre }}</option>
                            @endforeach
                        </select>
                        <select name="inventario_ubicacion_id" class="{{ $input }}">
                            <option value="">Almacen destino</option>
                            @foreach ($ubicacionesInventario as $ubicacion)
                                <option value="{{ $ubicacion->id }}">{{ $ubicacion->nombre }}</option>
                            @endforeach
                        </select>
                        <button class="{{ $button }}">Revisar archivo</button>
                    </form>
                </div>
            </section>

            <form id="purchase-form" method="POST" action="{{ route('admin.inventario.compras.store', ['current_team' => $currentTeam]) }}" class="{{ $panel }} inventory-card hidden p-5" data-purchase-panel="manual" data-simple-inventory-form data-critical-form>
                @csrf
                <input type="hidden" name="request_uuid" value="{{ old('request_uuid') }}" data-request-uuid>
                <input type="hidden" name="comprado_at" value="{{ now()->toDateString() }}">

                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="{{ $label }}">Nueva compra</p>
                        <h2 class="text-2xl font-black">Registrar compra</h2>
                    </div>
                </div>

                <div class="mt-5 grid gap-4 lg:grid-cols-[1.4fr_.7fr_.75fr]">
                    <div>
                        <label class="{{ $label }}" for="purchase-item-search">Insumo</label>
                        <input id="purchase-item-search" type="search" placeholder="Buscar o seleccionar insumo" class="{{ $input }} h-14 text-base" data-item-search>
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
                        <label class="{{ $label }}" for="purchase-quantity">Cantidad</label>
                        <input id="purchase-quantity" type="number" inputmode="decimal" step="0.0001" min="0.0001" name="detalles[0][cantidad]" value="{{ old('detalles.0.cantidad') }}" required placeholder="12" class="{{ $input }} h-14 text-base" data-capture-quantity>
                        @error('detalles.0.cantidad')
                            <div class="purchase-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="purchase-unit">Unidad</label>
                        <select id="purchase-unit" name="detalles[0][unidad_capturada]" required class="{{ $input }} h-14 text-base" data-capture-unit>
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
                            <label class="{{ $label }}" for="purchase-piece-content">Contenido de cada pieza</label>
                            <input id="purchase-piece-content" type="number" inputmode="decimal" step="0.0001" min="0.0001" name="detalles[0][contenido_por_pieza]" value="{{ old('detalles.0.contenido_por_pieza') }}" placeholder="355" class="{{ $input }} h-14 text-base" data-piece-content disabled>
                            @error('detalles.0.contenido_por_pieza')
                                <div class="purchase-field-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="purchase-content-unit">Unidad del contenido</label>
                            <select id="purchase-content-unit" name="detalles[0][unidad_contenido]" class="{{ $input }} h-14 text-base" data-content-unit disabled>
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

                <div class="mt-5 flex justify-end">
                    <button type="submit" class="{{ $button }} h-12 px-6" data-submit-label="Guardar compra">Guardar compra</button>
                </div>
            </form>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modeButtons = document.querySelectorAll('[data-purchase-mode]');
            const panels = document.querySelectorAll('[data-purchase-panel]');
            const form = document.querySelector('[data-simple-inventory-form]');
            const historyPanel = document.querySelector('[data-history-panel]');
            const historyToggle = document.querySelector('[data-history-toggle]');

            function numberText(value) {
                return Number(value || 0).toLocaleString('es-MX', { maximumFractionDigits: 4 });
            }

            function showPanel(mode) {
                panels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.dataset.purchasePanel !== mode);
                });

                modeButtons.forEach(function (button) {
                    button.classList.toggle('is-active', button.dataset.purchaseMode === mode);
                });
            }

            function updatePieceFields() {
                const unit = form?.querySelector('[data-capture-unit]');
                const panel = form?.querySelector('[data-piece-panel]');
                const toggle = form?.querySelector('[data-piece-toggle]');
                const fields = form?.querySelector('[data-piece-fields]');
                const content = form?.querySelector('[data-piece-content]');
                const contentUnit = form?.querySelector('[data-content-unit]');
                const summary = form?.querySelector('[data-equivalence-summary]');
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

            modeButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    showPanel(button.dataset.purchaseMode);
                });
            });

            historyToggle?.addEventListener('click', function () {
                historyPanel?.classList.toggle('hidden');
            });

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

            const initialMode = new URLSearchParams(window.location.search).get('modo');
            showPanel(initialMode === 'photo' ? 'photo' : 'manual');
            updatePieceFields();
        });
    </script>
</x-layouts::app>
