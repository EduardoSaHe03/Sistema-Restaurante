<x-layouts::app :title="'Nueva orden para llevar'">
    @php
        $currentTeam = request()->route('current_team');
        $entrega = $orden->entrega;
        $detallesActivos = $orden->detalles->where('estado', '!=', 'CANCELADO');
        $pendientes = $detallesActivos->where('estado', 'PENDIENTE');
        $confirmada = (bool) $entrega?->confirmada_at;
        $direccionCompleta = filled($entrega?->calle) && filled($entrega?->numero);
    @endphp

    <style>
        .ol-wrap{max-width:1540px;margin:0 auto;padding:16px 12px 36px;color:#10264a}.ol-head,.ol-box{background:#fff;border:1px solid #d7e4f2;border-radius:16px;box-shadow:0 15px 38px rgba(16,38,74,.08)}.ol-head{padding:18px;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}.ol-title{font-size:30px;font-weight:950}.ol-muted{color:#657a9c;font-weight:750}.ol-stepbar{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:12px}.ol-step{padding:10px;border-radius:11px;background:#edf3fa;color:#607596;font-size:12px;font-weight:950;text-align:center}.ol-step.on{background:#10264a;color:#fff}.ol-layout{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(350px,.75fr);gap:14px;margin-top:14px}.ol-box{padding:16px}.ol-tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.ol-search{min-height:44px;flex:1;min-width:220px;border:1px solid #cbd9ea;border-radius:11px;padding:0 12px;font-weight:800;color:#10264a}.ol-cats{display:flex;gap:7px;overflow:auto;padding:10px 0 3px}.ol-cat{white-space:nowrap;border:1px solid #cbd9ea;background:#fff;color:#154a9a;border-radius:999px;padding:8px 12px;font-weight:900;cursor:pointer}.ol-cat.active{background:#154a9a;color:#fff}.ol-products{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;margin-top:11px;max-height:720px;overflow:auto;padding-right:4px}.ol-product{border:1px solid #d7e4f2;border-radius:13px;background:#fbfdff;padding:12px;display:flex;flex-direction:column;min-height:150px}.ol-product-name{font-size:16px;font-weight:950;line-height:1.2}.ol-product-desc{margin-top:5px;color:#6b7f9e;font-size:12px;font-weight:700;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.ol-product-bottom{display:flex;align-items:end;justify-content:space-between;gap:8px;margin-top:auto;padding-top:10px}.ol-price{font-size:20px;font-weight:950}.ol-add{border:0;background:#2e7d5b;color:#fff;border-radius:10px;padding:9px 11px;font-weight:950;cursor:pointer}.ol-summary{position:sticky;top:14px}.ol-summary h2,.ol-section-title{font-size:20px;font-weight:950}.ol-line{border-bottom:1px solid #e5edf6;padding:10px 0}.ol-line-top{display:flex;justify-content:space-between;gap:9px;font-weight:900}.ol-note{margin-top:4px;color:#6d7f9a;font-size:12px;font-weight:700}.ol-mod{margin-top:3px;color:#36577f;font-size:11px;font-weight:800}.ol-mini-form{display:grid;grid-template-columns:70px 1fr auto;gap:6px;margin-top:7px}.ol-input,.ol-textarea{width:100%;border:1px solid #cbd9ea;border-radius:10px;padding:9px 10px;background:#fff;color:#10264a;font-weight:750}.ol-textarea{min-height:92px;resize:vertical}.ol-small{border:0;border-radius:9px;padding:7px 10px;font-weight:900;cursor:pointer}.ol-save{background:#154a9a;color:#fff}.ol-delete{background:#feecec;color:#b42318}.ol-total{display:flex;justify-content:space-between;gap:10px;font-size:23px;font-weight:950;padding-top:13px}.ol-primary,.ol-secondary,.ol-danger{display:inline-flex;min-height:46px;align-items:center;justify-content:center;border-radius:11px;padding:0 16px;font-weight:950;text-decoration:none;border:0;cursor:pointer}.ol-primary{background:#10264a;color:#fff}.ol-secondary{border:1px solid #cbd9ea;background:#fff;color:#154a9a}.ol-danger{background:#fff0f0;color:#b42318}.ol-section{margin-top:14px;scroll-margin-top:20px}.ol-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.ol-field.full{grid-column:1/-1}.ol-field label{display:block;margin-bottom:5px;font-size:11px;font-weight:950;color:#617697;text-transform:uppercase;letter-spacing:.04em}.ol-review{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px}.ol-review-card{background:#f8fbff;border:1px solid #dbe7f4;border-radius:12px;padding:13px}.ol-review-card h3{font-size:13px;font-weight:950;text-transform:uppercase;color:#657a9c;margin-bottom:8px}.ol-review-card div{font-weight:780;line-height:1.55}.ol-final{display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;margin-top:14px}.ol-lock{padding:10px;border-radius:10px;background:#fff5da;color:#8c5d00;font-weight:850;font-size:12px}.ol-dialog{width:min(620px,calc(100vw - 24px));max-height:88vh;border:0;border-radius:22px;padding:0;background:#fff!important;color:#10264a!important;box-shadow:0 32px 90px rgba(8,24,50,.28);overflow:hidden}.ol-dialog::backdrop{background:rgba(15,31,54,.54);backdrop-filter:blur(3px)}.ol-dialog form{background:#fff;color:#10264a}.ol-dialog-body{padding:20px 22px 22px;max-height:88vh;overflow:auto;background:#fff}.ol-dialog-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;padding-bottom:16px;border-bottom:1px solid #e5edf6}.ol-dialog h3{font-size:23px;font-weight:950;line-height:1.15;color:#10264a;margin:0}.ol-dialog .ol-muted{color:#607596}.ol-close{display:grid;place-items:center;flex:0 0 auto;border:1px solid #dbe5f0;background:#f4f7fb!important;color:#24456f!important;width:42px;height:42px;border-radius:13px;font-size:23px;line-height:1;font-weight:800;cursor:pointer;transition:.16s ease}.ol-close:hover{background:#eaf1f9!important;transform:translateY(-1px)}.ol-dialog .ol-input,.ol-dialog .ol-textarea{background:#fff!important;color:#10264a!important;border:1.5px solid #c8d6e7;box-shadow:none}.ol-dialog .ol-input:focus,.ol-dialog .ol-textarea:focus{outline:0;border-color:#2563a9;box-shadow:0 0 0 3px rgba(37,99,169,.12)}.ol-dialog .ol-input::placeholder,.ol-dialog .ol-textarea::placeholder{color:#8a9bb2}.ol-modifier{margin-top:14px;padding:14px;background:#f7faff;border:1px solid #d9e5f3;border-radius:16px}.ol-modifier-head{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.ol-modifier-title{font-size:15px;font-weight:950;color:#10264a}.ol-required{display:inline-flex;align-items:center;min-height:24px;padding:0 8px;border-radius:999px;background:#fff0f0;color:#b42318;font-size:10px;font-weight:950;letter-spacing:.04em;text-transform:uppercase}.ol-options{display:grid;gap:8px;margin-top:11px}.ol-option{display:grid;grid-template-columns:24px minmax(0,1fr) auto;gap:10px;align-items:center;min-height:48px;padding:9px 11px;border:1.5px solid #d4dfec;border-radius:12px;background:#fff!important;color:#10264a!important;font-weight:850;cursor:pointer;transition:border-color .15s ease,background .15s ease,box-shadow .15s ease,transform .15s ease}.ol-option:hover{border-color:#8eafd3;background:#f8fbff!important;transform:translateY(-1px)}.ol-option:has(input:checked){border-color:#2563a9;background:#eef5ff!important;box-shadow:0 0 0 2px rgba(37,99,169,.10)}.ol-option input[type=radio],.ol-option input[type=checkbox]{width:20px;height:20px;margin:0;accent-color:#154a9a;cursor:pointer}.ol-option-name{min-width:0;color:#10264a!important;font-size:14px;font-weight:900;line-height:1.25}.ol-option-price{display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;border-radius:999px;background:#e9f2ff;color:#154a9a;padding:5px 8px;font-size:12px;font-weight:950}.ol-dialog .ol-final{position:sticky;bottom:-22px;margin:18px -22px -22px;padding:14px 22px 18px;background:rgba(255,255,255,.97);border-top:1px solid #e5edf6;backdrop-filter:blur(8px);z-index:2}.ol-dialog .ol-secondary{background:#fff!important;color:#154a9a!important;border:1.5px solid #cbd9ea}.ol-dialog .ol-primary{background:#10264a!important;color:#fff!important;box-shadow:0 8px 18px rgba(16,38,74,.14)}.ol-hidden{display:none!important}
        @media(max-width:640px){.ol-dialog{width:calc(100vw - 16px);border-radius:18px}.ol-dialog-body{padding:16px}.ol-dialog .ol-final{bottom:-16px;margin:16px -16px -16px;padding:12px 16px 16px}.ol-option{min-height:52px;padding:10px}.ol-dialog .ol-final>*{flex:1}}
        @media(max-width:1150px){.ol-layout{grid-template-columns:1fr}.ol-summary{position:static}.ol-products{grid-template-columns:repeat(2,1fr);max-height:none}}
        @media(max-width:700px){.ol-products{grid-template-columns:1fr}.ol-fields,.ol-review{grid-template-columns:1fr}.ol-field.full{grid-column:auto}.ol-stepbar{grid-template-columns:1fr}.ol-mini-form{grid-template-columns:64px 1fr}.ol-mini-form button{grid-column:1/-1}.ol-final>*{width:100%}}
    </style>

    <div class="ol-wrap">
        <section class="ol-head">
            <div>
                <div style="font-size:11px;font-weight:950;color:#6d82a5;text-transform:uppercase">{{ $confirmada ? 'Editar pedido' : 'Nueva orden para llevar' }}</div>
                <div class="ol-title">{{ $orden->folio }}</div>
                <div class="ol-muted">{{ $confirmada ? 'Puedes agregar productos nuevos mientras no esté pagada ni haya salido a entrega.' : 'Primero productos, después dirección y finalmente revisión.' }}</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                @if ($confirmada)
                    <a class="ol-secondary" href="{{ route('admin.ordenes-llevar.show', ['current_team' => $currentTeam, 'orden' => $orden]) }}">VER DETALLE</a>
                @endif
                <a class="ol-secondary" href="{{ route('admin.ordenes-llevar.index', ['current_team' => $currentTeam]) }}">VOLVER AL PANEL</a>
            </div>
        </section>

        <div class="ol-stepbar">
            <div class="ol-step on">1 · PRODUCTOS</div>
            <div class="ol-step {{ $direccionCompleta ? 'on' : '' }}">2 · DATOS DE ENTREGA</div>
            <div class="ol-step {{ $direccionCompleta && $detallesActivos->isNotEmpty() ? 'on' : '' }}">3 · REVISAR Y GUARDAR</div>
        </div>

        @if (! $puedeEditar)
            <div class="ol-box ol-section"><div class="ol-lock">Esta orden ya no permite cambios de productos o dirección porque fue pagada, salió a entrega, fue entregada o está cancelada.</div></div>
        @endif

        <div class="ol-layout">
            <section class="ol-box">
                <div class="ol-tools">
                    <input id="ol-search" class="ol-search" type="search" placeholder="Buscar comida, bebida o complemento..." autocomplete="off">
                </div>
                <div class="ol-cats" id="ol-cats">
                    <button type="button" class="ol-cat active" data-category="all">TODOS</button>
                    @foreach ($categorias as $categoria)
                        <button type="button" class="ol-cat" data-category="cat-{{ $categoria->id }}">{{ strtoupper($categoria->nombre) }}</button>
                    @endforeach
                </div>

                <div class="ol-products" id="ol-products">
                    @foreach ($categorias as $categoria)
                        @foreach ($categoria->productos as $producto)
                            <article class="ol-product" data-product-card data-category="cat-{{ $categoria->id }}" data-search="{{ \Illuminate\Support\Str::lower($producto->nombre.' '.$producto->descripcion.' '.$categoria->nombre) }}">
                                <div class="ol-product-name">{{ $producto->nombre }}</div>
                                <div class="ol-product-desc">{{ $producto->descripcion ?: $categoria->nombre }}</div>
                                <div class="ol-product-bottom">
                                    <div>
                                        <div style="font-size:10px;color:#7084a2;font-weight:900">{{ $categoria->nombre }}</div>
                                        <div class="ol-price">${{ number_format((float) $producto->precio, 2) }}</div>
                                    </div>
                                    @if ($puedeEditar)
                                        <button type="button" class="ol-add" data-open-dialog="product-dialog-{{ $producto->id }}">AGREGAR</button>
                                    @endif
                                </div>
                            </article>

                            <dialog class="ol-dialog" id="product-dialog-{{ $producto->id }}">
                                <form method="POST" action="{{ route('admin.ordenes-llevar.productos.store', ['current_team' => $currentTeam, 'orden' => $orden]) }}">
                                    @csrf
                                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                                    <div class="ol-dialog-body">
                                        <div class="ol-dialog-head">
                                            <div>
                                                <h3>{{ $producto->nombre }}</h3>
                                                <div class="ol-muted">${{ number_format((float) $producto->precio, 2) }} base</div>
                                            </div>
                                            <button type="button" class="ol-close" data-close-dialog>×</button>
                                        </div>

                                        <div class="ol-fields" style="margin-top:14px">
                                            <div class="ol-field">
                                                <label>Cantidad</label>
                                                <input class="ol-input" type="number" name="cantidad" min="1" max="99" value="1" required>
                                            </div>
                                            <div class="ol-field full">
                                                <label>Nota / modificación especial</label>
                                                <textarea class="ol-textarea" name="observaciones" maxlength="255" placeholder="Ej. Una sin cebolla, salsa aparte..."></textarea>
                                            </div>
                                        </div>

                                        @foreach ($producto->modificadores as $modificador)
                                            <div class="ol-modifier">
                                                <div class="ol-modifier-head">
                                                    <div class="ol-modifier-title">{{ $modificador->nombre }}</div>
                                                    @if($modificador->obligatorio)<span class="ol-required">Obligatorio</span>@endif
                                                </div>
                                                @if ($modificador->descripcion)<div class="ol-muted" style="font-size:12px;margin-top:4px">{{ $modificador->descripcion }}</div>@endif
                                                <div class="ol-options">
                                                    @foreach ($modificador->opciones as $opcion)
                                                        <label class="ol-option">
                                                            <input type="{{ $modificador->tipo_seleccion === 'UNICA' ? 'radio' : 'checkbox' }}" name="modificadores[{{ $modificador->id }}][]" value="{{ $opcion->id }}">
                                                            <span class="ol-option-name">{{ $opcion->nombre }}</span>
                                                            @if ((float) $opcion->precio_delta !== 0.0)
                                                                <span class="ol-option-price">{{ (float)$opcion->precio_delta > 0 ? '+' : '' }}${{ number_format((float)$opcion->precio_delta, 2) }}</span>
                                                            @endif
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach

                                        <div class="ol-final">
                                            <button type="button" class="ol-secondary" data-close-dialog>CANCELAR</button>
                                            <button type="submit" class="ol-primary">AGREGAR A LA ORDEN</button>
                                        </div>
                                    </div>
                                </form>
                            </dialog>
                        @endforeach
                    @endforeach
                </div>
            </section>

            <aside class="ol-box ol-summary">
                <h2>Resumen de la orden</h2>
                @forelse ($detallesActivos as $detalle)
                    <div class="ol-line">
                        <div class="ol-line-top">
                            <span>{{ (int) $detalle->cantidad }} × {{ $detalle->producto?->nombre }}</span>
                            <span>${{ number_format((float)$detalle->precio_unitario * (int)$detalle->cantidad - (float)$detalle->descuento, 2) }}</span>
                        </div>
                        @if (!empty($detalle->modificadores_resumen))
                            @foreach ($detalle->modificadores_resumen as $mod)
                                <div class="ol-mod">{{ $mod['modificador'] ?? 'Opción' }}: {{ $mod['opcion'] ?? '' }}</div>
                            @endforeach
                        @endif
                        @if ($detalle->observaciones)<div class="ol-note">Nota: {{ $detalle->observaciones }}</div>@endif
                        @if ($detalle->estado === 'PENDIENTE' && $puedeEditar)
                            <form class="ol-mini-form" method="POST" action="{{ route('admin.ordenes-llevar.productos.update', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}">
                                @csrf @method('PATCH')
                                <input class="ol-input" type="number" name="cantidad" value="{{ (int)$detalle->cantidad }}" min="1" max="99" aria-label="Cantidad">
                                <input class="ol-input" type="text" name="observaciones" value="{{ $detalle->observaciones }}" maxlength="255" placeholder="Nota">
                                <button class="ol-small ol-save" type="submit">GUARDAR</button>
                            </form>
                            <form method="POST" action="{{ route('admin.ordenes-llevar.productos.destroy', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" style="margin-top:6px" onsubmit="return confirm('¿Quitar este producto de la orden?')">
                                @csrf @method('DELETE')
                                <button class="ol-small ol-delete" type="submit">QUITAR</button>
                            </form>
                        @else
                            <div class="ol-note">Estado en preparación: {{ $detalle->estado }}</div>
                        @endif
                    </div>
                @empty
                    <div class="ol-muted" style="padding:18px 0">Todavía no hay productos.</div>
                @endforelse
                <div class="ol-total"><span>TOTAL</span><span>${{ number_format((float)$orden->total, 2) }}</span></div>
                <a href="#datos-entrega" class="ol-primary" style="width:100%;margin-top:12px">CONTINUAR → DATOS DE ENTREGA</a>
            </aside>
        </div>

        <section class="ol-box ol-section" id="datos-entrega">
            <div class="ol-section-title">Paso 2 · Datos del cliente y entrega</div>
            <div class="ol-muted" style="margin:4px 0 14px">Calle y número son obligatorios. Los demás datos ayudan al repartidor.</div>
            <form method="POST" action="{{ route('admin.ordenes-llevar.entrega.update', ['current_team' => $currentTeam, 'orden' => $orden]) }}">
                @csrf @method('PATCH')
                <fieldset @disabled(!$puedeEditar) style="border:0;padding:0;margin:0">
                    <div class="ol-fields">
                        <div class="ol-field">
                            <label>Nombre del cliente · opcional</label>
                            <input class="ol-input" type="text" name="cliente_nombre" maxlength="120" value="{{ old('cliente_nombre', $orden->cliente_nombre) }}" placeholder="Juan Pérez">
                        </div>
                        <div class="ol-field">
                            <label>Teléfono · opcional</label>
                            <input class="ol-input" type="tel" name="cliente_telefono" maxlength="30" value="{{ old('cliente_telefono', $orden->cliente_telefono) }}" placeholder="348 123 4567">
                        </div>
                        <div class="ol-field">
                            <label>Calle · obligatorio</label>
                            <input class="ol-input" type="text" name="calle" maxlength="160" required value="{{ old('calle', $entrega?->calle) }}" placeholder="Hidalgo">
                        </div>
                        <div class="ol-field">
                            <label>Número de casa · obligatorio</label>
                            <input class="ol-input" type="text" name="numero" maxlength="40" required value="{{ old('numero', $entrega?->numero) }}" placeholder="125">
                        </div>
                        <div class="ol-field full">
                            <label>Entre calles · opcional</label>
                            <input class="ol-input" type="text" name="entre_calles" maxlength="220" value="{{ old('entre_calles', $entrega?->entre_calles) }}" placeholder="Entre Morelos y Juárez">
                        </div>
                        <div class="ol-field full">
                            <label>Referencias · opcional</label>
                            <textarea class="ol-textarea" name="referencias" maxlength="1000" placeholder="Casa color verde, portón negro, enfrente de una farmacia.">{{ old('referencias', $entrega?->referencias) }}</textarea>
                        </div>
                        <div class="ol-field">
                            <label>Paga con · opcional</label>
                            <input class="ol-input" type="number" name="paga_con" min="0" max="999999" step="0.01" value="{{ old('paga_con', $entrega?->paga_con) }}" placeholder="500.00">
                        </div>
                    </div>
                    @if ($puedeEditar)
                        <div class="ol-final"><button class="ol-primary" type="submit">GUARDAR DATOS Y REVISAR</button></div>
                    @endif
                </fieldset>
            </form>
        </section>

        <section class="ol-box ol-section" id="resumen">
            <div class="ol-section-title">Paso 3 · Resumen antes de guardar</div>
            <div class="ol-review">
                <div class="ol-review-card">
                    <h3>Productos</h3>
                    @forelse ($detallesActivos as $detalle)
                        <div>{{ (int)$detalle->cantidad }} × {{ $detalle->producto?->nombre }} — ${{ number_format((float)$detalle->precio_unitario * (int)$detalle->cantidad - (float)$detalle->descuento, 2) }}</div>
                        @if ($detalle->observaciones)<div style="font-size:12px;color:#6b7f9e">↳ {{ $detalle->observaciones }}</div>@endif
                    @empty
                        <div>No hay productos.</div>
                    @endforelse
                    <div style="margin-top:10px;font-size:20px;font-weight:950">Total: ${{ number_format((float)$orden->total, 2) }}</div>
                </div>
                <div class="ol-review-card">
                    <h3>Datos de entrega</h3>
                    <div>Cliente: {{ $orden->cliente_nombre ?: 'No capturado' }}</div>
                    <div>Teléfono: {{ $orden->cliente_telefono ?: 'No capturado' }}</div>
                    <div>Calle: {{ $entrega?->calle ?: 'Pendiente' }}</div>
                    <div>Número: {{ $entrega?->numero ?: 'Pendiente' }}</div>
                    <div>Entre calles: {{ $entrega?->entre_calles ?: 'No capturado' }}</div>
                    <div>Referencias: {{ $entrega?->referencias ?: 'No capturadas' }}</div>
                    @if ($entrega?->paga_con)<div>Paga con: ${{ number_format((float)$entrega->paga_con, 2) }}</div>@endif
                </div>
            </div>

            <div class="ol-final">
                <a class="ol-secondary" href="#datos-entrega">ATRÁS</a>
                @if (! $confirmada)
                    <form method="POST" action="{{ route('admin.ordenes-llevar.borrador.destroy', ['current_team' => $currentTeam, 'orden' => $orden]) }}" onsubmit="return confirm('¿Descartar este borrador?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="ol-danger">DESCARTAR BORRADOR</button>
                    </form>
                @endif
                @if ($puedeEditar)
                    <form method="POST" action="{{ route('admin.ordenes-llevar.confirmar', ['current_team' => $currentTeam, 'orden' => $orden]) }}">
                        @csrf
                        <button type="submit" class="ol-primary" @disabled(!$direccionCompleta || $detallesActivos->isEmpty())>
                            {{ $confirmada ? 'GUARDAR CAMBIOS Y ENVIAR PENDIENTES' : 'GUARDAR ORDEN Y ENVIAR A COCINA / BARRA' }}
                        </button>
                    </form>
                @endif
            </div>
        </section>
    </div>

    <script>
        (() => {
            const search = document.getElementById('ol-search');
            const cards = [...document.querySelectorAll('[data-product-card]')];
            const cats = [...document.querySelectorAll('[data-category]')];
            let category = 'all';
            const normalize = value => (value || '').toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            const filter = () => {
                const q = normalize(search?.value || '');
                cards.forEach(card => {
                    const matchesCategory = category === 'all' || card.dataset.category === category;
                    const matchesSearch = !q || normalize(card.dataset.search).includes(q);
                    card.classList.toggle('ol-hidden', !(matchesCategory && matchesSearch));
                });
            };
            search?.addEventListener('input', filter);
            cats.forEach(btn => btn.addEventListener('click', () => {
                category = btn.dataset.category;
                cats.forEach(item => item.classList.toggle('active', item === btn));
                filter();
            }));
            document.querySelectorAll('[data-open-dialog]').forEach(btn => btn.addEventListener('click', () => document.getElementById(btn.dataset.openDialog)?.showModal()));
            document.querySelectorAll('[data-close-dialog]').forEach(btn => btn.addEventListener('click', () => btn.closest('dialog')?.close()));
            document.querySelectorAll('dialog').forEach(dialog => dialog.addEventListener('click', event => {
                if (event.target === dialog) dialog.close();
            }));
        })();
    </script>
</x-layouts::app>
