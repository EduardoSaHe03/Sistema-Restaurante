<x-layouts::app :title="'Cobrar orden'">
    @php
        $currentTeam = request()->route('current_team');
        $subtotal = (float) $orden->subtotal;
        $descuento = (float) $orden->descuento;
        $propina = (float) $orden->propina;
        $total = max(0, $subtotal - $descuento + $propina);
        $saldo = max(0, $total - $pagado);
        $metodoDefault = $metodosPago->firstWhere('codigo', 'EFECTIVO') ?? $metodosPago->first();
        $metodosPorCodigo = $metodosPago->keyBy('codigo');
        $metodoEfectivo = $metodosPorCodigo->get('EFECTIVO') ?? $metodoDefault;
        $metodoTransferencia = $metodosPorCodigo->get('TRANSFERENCIA');
        $metodoCortesia = $metodosPorCodigo->get('CORTESIA');
        $cuentaBloqueada = (bool) ($orden->cuenta_bloqueada ?? false);
    @endphp

    <div class="ux-operations min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-5">
        <main class="mx-auto grid max-w-[1320px] gap-4 xl:grid-cols-[1fr_430px]">
            <section class="rounded-2xl border border-white/80 bg-white p-4 shadow-[0_18px_54px_rgba(16,38,74,0.12)]">
                @if ($errors->any())
                    <div class="mb-3 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm font-black text-red-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Cobro de orden</p>
                        <h1 class="text-4xl font-black">
                            {{ $orden->etiquetaUbicacion() }}
                        </h1>
                        <div class="mt-1 text-sm font-bold text-[#52698f]">
                            {{ $orden->folio }} - {{ $orden->cliente_nombre ?: ($orden->mesero?->name ?? 'Sin mesero') }}
                        </div>
                    </div>
                    <a href="{{ route('caja.index', ['current_team' => $currentTeam]) }}" class="rounded-xl border border-[#d9e5f3] bg-white px-4 py-3 text-sm font-black text-[#154a9a] shadow-sm active:scale-[0.98]">
                        Volver a caja
                    </a>
                </header>

                <div class="overflow-hidden rounded-xl border border-[#d9e5f3]">
                    <div class="grid grid-cols-[64px_1fr_110px] bg-[#f6f9fd] px-3 py-2 text-xs font-black uppercase text-[#31527f]">
                        <div>Cant.</div>
                        <div>Producto</div>
                        <div class="text-right">Importe</div>
                    </div>

                    <div class="max-h-[calc(100vh-260px)] overflow-y-auto">
                        @foreach ($detallesAgrupados as $linea)
                            @php
                                $detalle = $linea->detalle;
                            @endphp
                            <article class="grid grid-cols-[64px_1fr_110px] gap-3 border-t border-[#e5eef8] px-3 py-3">
                                <div class="text-center text-2xl font-black">{{ (int) $linea->cantidad }}</div>
                                <div class="min-w-0">
                                    <div class="text-lg font-black">{{ $detalle->producto?->nombre ?? 'Producto' }}</div>
                                    @if (! empty($detalle->modificadores_resumen))
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @foreach ($detalle->modificadores_resumen as $modificadorResumen)
                                                <span class="rounded-full bg-[#eef4fb] px-2 py-1 text-[11px] font-black text-[#154a9a]">
                                                    {{ $modificadorResumen['modificador'] ?? 'Opcion' }}: {{ $modificadorResumen['opcion'] ?? '' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if ($detalle->observaciones)
                                        <div class="mt-1 text-xs font-bold text-[#52698f]">{{ $detalle->observaciones }}</div>
                                    @endif
                                </div>
                                <div class="text-right text-lg font-black">${{ number_format((float) $linea->total, 2) }}</div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <aside class="ui-panel p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="ui-kicker">Cobrar</p>
                        <h2 class="ui-title text-2xl">Registrar pago</h2>
                    </div>
                    <span class="ui-badge {{ $saldo > 0 ? 'status-warning' : 'status-ok' }}">{{ $saldo > 0 ? 'Pendiente' : 'Pagada' }}</span>
                </div>
                <div class="mt-4 rounded-xl bg-[#f8fbff] p-3">
                    <div class="flex justify-between text-sm font-bold text-[#52698f]">
                        <span>Subtotal</span>
                        <span>${{ number_format($subtotal, 2) }}</span>
                    </div>
                    <div class="mt-1 flex justify-between text-sm font-bold text-[#52698f]">
                        <span>Pagado</span>
                        <span>${{ number_format($pagado, 2) }}</span>
                    </div>
                    <div class="mt-3 flex justify-between border-t border-[#d9e5f3] pt-3 text-3xl font-extrabold">
                        <span>Total</span>
                        <span>${{ number_format($saldo, 2) }}</span>
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('caja.registrar-pago', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                    id="cash-payment-form"
                    class="mt-4 space-y-3"
                    data-critical-form
                    data-subtotal="{{ number_format($subtotal, 2, '.', '') }}"
                    data-paid="{{ number_format($pagado, 2, '.', '') }}"
                    data-method-cash="{{ $metodoEfectivo?->id }}"
                    data-method-transfer="{{ $metodoTransferencia?->id }}"
                    data-method-courtesy="{{ $metodoCortesia?->id }}"
                >
                    @csrf
                    <input type="hidden" name="request_uuid" data-request-uuid>

                    <details class="ui-disclosure rounded-xl border border-[#d9e5f3] bg-white p-3">
                        <summary class="flex min-h-11 items-center justify-between gap-3 text-sm font-bold text-[#154a9a]">
                            <span>Descuentos y propina</span>
                            <span aria-hidden="true">Abrir</span>
                        </summary>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                            Descuento
                            <input id="discount-input" name="descuento" type="number" step="0.01" min="0" value="{{ number_format($descuento, 2, '.', '') }}" @readonly($cuentaBloqueada) class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-base font-black text-[#10264a] {{ $cuentaBloqueada ? 'bg-[#f7f9fb] text-[#64748B]' : '' }}">
                        </label>
                        <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                            Propina
                            <input id="tip-input" name="propina" type="number" step="0.01" min="0" value="{{ number_format($propina, 2, '.', '') }}" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-base font-black text-[#10264a]">
                        </label>
                    </div>
                    </details>

                    <div class="rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3">
                        <div class="grid gap-2 text-xs font-black uppercase text-[#52698f]">
                            Metodo de pago
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" class="payment-mode-btn rounded-xl border border-[#154a9a] bg-[#154a9a] px-3 py-3 text-sm font-black text-white" data-payment-mode="cash">Efectivo</button>
                                <button type="button" class="payment-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-3 text-sm font-black text-[#154a9a]" data-payment-mode="transfer">Transferencia</button>
                                <button type="button" class="payment-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-3 text-sm font-black text-[#154a9a]" data-payment-mode="mixed">Pago mixto</button>
                                <button type="button" class="payment-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-3 text-sm font-black text-[#154a9a]" data-payment-mode="courtesy">Cortesia</button>
                            </div>
                        </div>

                        <input id="payment-method-0" type="hidden" name="pagos[0][metodo_pago_id]" value="{{ $metodoEfectivo?->id }}">
                        <input id="payment-amount" type="hidden" name="pagos[0][monto]" value="{{ number_format($saldo, 2, '.', '') }}">
                        <input id="payment-reference-0" type="hidden" name="pagos[0][referencia]" value="">
                        <input id="payment-authorization-0" type="hidden" name="pagos[0][autorizacion]" value="">
                        <input id="payment-method-1" type="hidden" name="pagos[1][metodo_pago_id]" value="">
                        <input id="payment-amount-1" type="hidden" name="pagos[1][monto]" value="">
                        <input id="payment-received-1" type="hidden" name="pagos[1][recibido]" value="">
                        <input id="payment-reference-1" type="hidden" name="pagos[1][referencia]" value="">
                        <input id="payment-authorization-1" type="hidden" name="pagos[1][autorizacion]" value="">

                        <div class="mt-3 rounded-xl bg-[#eef5ff] p-3 text-center">
                            <div class="text-xs font-black uppercase text-[#52698f]">Total a cobrar</div>
                            <div id="due-output" class="mt-1 text-4xl font-black text-[#154a9a]">${{ number_format($saldo, 2) }}</div>
                            <div id="split-caption" class="mt-1 text-xs font-black uppercase text-[#52698f]">Cuenta completa</div>
                        </div>

                        @if (! $cuentaBloqueada)
                        <details id="dividir-cuenta" class="ui-disclosure mt-3 rounded-2xl border border-[#d9e5f3] bg-white p-3">
                            <summary class="flex min-h-11 items-center justify-between gap-3 text-sm font-bold text-[#154a9a]">
                                <span>Mas opciones: dividir cuenta</span>
                                <span aria-hidden="true">Abrir</span>
                            </summary>
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <button type="button" data-split-mode="full" class="split-mode-btn rounded-xl bg-[#10264a] px-3 py-2 text-xs font-black text-white">Completa</button>
                                <button type="button" data-split-mode="equal" class="split-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-2 text-xs font-black text-[#154a9a]">Partes iguales</button>
                                <button type="button" data-split-mode="products" class="split-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-2 text-xs font-black text-[#154a9a]">Por productos</button>
                                <button type="button" data-split-mode="custom" class="split-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-2 text-xs font-black text-[#154a9a]">Personalizado</button>
                            </div>

                            <div data-split-panel="equal" class="split-panel mt-3 hidden">
                                <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                                    Numero de partes
                                    <input id="equal-parts-input" type="number" inputmode="numeric" min="2" step="1" value="2" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-base font-black">
                                </label>
                            </div>

                            <div data-split-panel="custom" class="split-panel mt-3 hidden">
                                <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                                    Importe a cobrar
                                    <input id="custom-amount-input" type="number" inputmode="numeric" min="1" step="1" value="{{ number_format($saldo, 0, '.', '') }}" class="h-11 rounded-xl border border-[#d9e5f3] px-3 text-base font-black">
                                </label>
                            </div>

                            <div data-split-panel="products" class="split-panel mt-3 hidden space-y-2">
                                @foreach ($detallesAgrupados as $linea)
                                    @php
                                        $detalle = $linea->detalle;
                                        $cantidadLinea = (int) $linea->cantidad;
                                        $unitarioDivision = $cantidadLinea > 0 ? ((float) $linea->total / $cantidadLinea) : 0;
                                    @endphp
                                    <label class="grid grid-cols-[1fr_82px] gap-2 rounded-xl bg-[#f8fbff] p-2 text-sm font-bold text-[#10264a]">
                                        <span class="min-w-0">
                                            <span class="block truncate font-black">{{ $detalle->producto?->nombre ?? 'Producto' }}</span>
                                            <span class="block text-xs text-[#52698f]">{{ $cantidadLinea }} disponibles - ${{ number_format($unitarioDivision, 2) }} c/u</span>
                                        </span>
                                        <input type="number" inputmode="numeric" min="0" max="{{ $cantidadLinea }}" step="1" value="0" data-split-product-qty data-unit-price="{{ number_format($unitarioDivision, 4, '.', '') }}" class="h-11 rounded-xl border border-[#d9e5f3] px-2 text-center font-black">
                                    </label>
                                @endforeach
                            </div>
                        </details>
                        @else
                            <div class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-xs font-black text-amber-800">
                                Cuenta bloqueada por ticket impreso: cobra completa o reabre con administrador para dividir o modificar.
                            </div>
                        @endif

                        <label class="payment-section mt-3 grid gap-1 text-xs font-black uppercase text-[#52698f]" data-section="cash">
                            Dinero recibido
                            <input id="received-input" name="pagos[0][recibido]" type="number" inputmode="numeric" step="1" min="0" required placeholder="0" class="h-14 rounded-xl border border-[#d9e5f3] px-3 text-2xl font-black text-[#10264a]">
                        </label>

                        <div class="payment-section mt-3 rounded-xl bg-emerald-50 p-3 text-center" data-section="cash-change">
                            <div class="text-xs font-black uppercase text-emerald-700">Cambio a dar</div>
                            <div id="change-output" class="mt-1 text-4xl font-black text-emerald-700">$0.00</div>
                        </div>

                        <div class="payment-section mt-3 hidden rounded-xl border border-sky-100 bg-sky-50 p-3" data-section="transfer">
                            <div class="text-xs font-black uppercase text-sky-700">Total transferido</div>
                            <div id="transfer-output" class="mt-1 text-3xl font-black text-sky-800">$0.00</div>
                            <div class="mt-2 text-xs font-bold text-sky-700">Fecha y hora: <span id="transfer-time-output"></span></div>
                        </div>

                        <div class="payment-section mt-3 hidden rounded-xl border border-[#d9e5f3] bg-white p-3" data-section="mixed">
                            <div class="grid gap-3">
                                <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                                    Efectivo recibido
                                    <input id="mixed-cash-input" type="number" inputmode="numeric" step="1" min="0" placeholder="0" class="h-12 rounded-xl border border-[#d9e5f3] px-3 text-xl font-black text-[#10264a]">
                                </label>
                                <div class="rounded-xl bg-sky-50 p-3">
                                    <div class="text-xs font-black uppercase text-sky-700">Total transferido</div>
                                    <div id="mixed-transfer-output" class="mt-1 text-3xl font-black text-sky-800">$0.00</div>
                                    <div class="mt-2 text-xs font-bold text-sky-700">Fecha y hora: <span id="mixed-transfer-time-output"></span></div>
                                </div>
                            </div>
                        </div>

                        <div id="cortesia" class="payment-section mt-3 hidden rounded-xl border border-amber-100 bg-amber-50 p-3" data-section="courtesy">
                            <div class="grid gap-2">
                                <label class="flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-black text-[#10264a]">
                                    <input type="radio" name="courtesy_mode" value="full" checked class="h-4 w-4">
                                    Toda la cuenta en cortesia
                                </label>
                                <label class="flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-black text-[#10264a]">
                                    <input type="radio" name="courtesy_mode" value="products" class="h-4 w-4">
                                    Solo algunos productos
                                </label>

                                <div id="courtesy-products" class="hidden space-y-2">
                                    @foreach ($detallesAgrupados as $index => $linea)
                                        @php
                                            $detalle = $linea->detalle;
                                            $cantidadLinea = (int) $linea->cantidad;
                                            $totalLinea = (float) $linea->total;
                                            $unitarioCortesia = $cantidadLinea > 0 ? $totalLinea / $cantidadLinea : 0;
                                        @endphp
                                        <label class="grid grid-cols-[1fr_90px] gap-2 rounded-xl bg-white p-2 text-sm font-bold text-[#10264a]">
                                            <span class="min-w-0">
                                                <span class="block truncate font-black">{{ $detalle->producto?->nombre ?? 'Producto' }}</span>
                                                <span class="block text-xs text-[#52698f]">{{ $cantidadLinea }} disponibles · ${{ number_format($unitarioCortesia, 2) }} c/u</span>
                                            </span>
                                            <input
                                                type="number"
                                                inputmode="numeric"
                                                min="0"
                                                max="{{ $cantidadLinea }}"
                                                step="1"
                                                value="0"
                                                class="courtesy-qty h-11 rounded-xl border border-[#d9e5f3] px-2 text-center font-black"
                                                data-unit-price="{{ number_format($unitarioCortesia, 4, '.', '') }}"
                                            >
                                        </label>
                                    @endforeach
                                </div>

                                <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                                    Motivo de cortesia
                                    <input id="courtesy-reason" type="text" placeholder="Ejemplo: Autorizado por gerencia" class="h-11 rounded-xl border border-[#d9e5f3] bg-white px-3 font-bold">
                                </label>

                                <div class="rounded-xl bg-white p-3 text-center">
                                    <div class="text-xs font-black uppercase text-amber-700">Importe en cortesia</div>
                                    <div id="courtesy-output" class="mt-1 text-3xl font-black text-amber-700">$0.00</div>
                                </div>
                            </div>
                        </div>

                        <input id="reference-input-visible" type="text" placeholder="Referencia opcional" class="mt-3 h-11 w-full rounded-xl border border-[#d9e5f3] px-3 font-bold">

                        <details class="ui-disclosure mt-3 rounded-xl border border-amber-100 bg-amber-50 p-3">
                            <summary class="flex min-h-10 items-center justify-between gap-3 text-sm font-bold text-amber-700">
                                <span>Autorizacion supervisor</span>
                                <span aria-hidden="true">Abrir</span>
                            </summary>
                            <div class="mt-1 text-sm font-medium text-amber-700">Necesario para descuentos mayores al 15%, cortesias, devoluciones y salidas.</div>
                            <input name="supervisor_email" type="email" placeholder="correo supervisor" class="mt-2 h-10 w-full rounded-xl border border-amber-200 bg-white px-3 text-sm font-black text-[#10264a]">
                            <input name="supervisor_pin" type="password" placeholder="PIN / contrasena" class="mt-2 h-10 w-full rounded-xl border border-amber-200 bg-white px-3 text-sm font-black text-[#10264a]">
                        </details>
                    </div>

                    <button class="w-full rounded-xl bg-[#10264a] px-4 py-4 text-lg font-extrabold text-white shadow-[0_14px_30px_rgba(16,38,74,0.24)] active:scale-[0.98]">
                        Cobrar <span id="charge-button-amount">${{ number_format($saldo, 2) }}</span>
                    </button>
                </form>
            </aside>
        </main>
    </div>

    <script>
        (function () {
            const form = document.getElementById('cash-payment-form');

            if (! form) {
                return;
            }

            const discountInput = document.getElementById('discount-input');
            const tipInput = document.getElementById('tip-input');
            const receivedInput = document.getElementById('received-input');
            const mixedCashInput = document.getElementById('mixed-cash-input');
            const paymentAmount = document.getElementById('payment-amount');
            const paymentMethod0 = document.getElementById('payment-method-0');
            const paymentReference0 = document.getElementById('payment-reference-0');
            const paymentAuthorization0 = document.getElementById('payment-authorization-0');
            const paymentMethod1 = document.getElementById('payment-method-1');
            const paymentAmount1 = document.getElementById('payment-amount-1');
            const paymentReceived1 = document.getElementById('payment-received-1');
            const paymentReference1 = document.getElementById('payment-reference-1');
            const paymentAuthorization1 = document.getElementById('payment-authorization-1');
            const visibleReference = document.getElementById('reference-input-visible');
            const dueOutput = document.getElementById('due-output');
            const changeOutput = document.getElementById('change-output');
            const transferOutput = document.getElementById('transfer-output');
            const transferTimeOutput = document.getElementById('transfer-time-output');
            const mixedTransferOutput = document.getElementById('mixed-transfer-output');
            const mixedTransferTimeOutput = document.getElementById('mixed-transfer-time-output');
            const courtesyProducts = document.getElementById('courtesy-products');
            const courtesyReason = document.getElementById('courtesy-reason');
            const courtesyOutput = document.getElementById('courtesy-output');
            const courtesyModeInputs = Array.from(document.querySelectorAll('[name="courtesy_mode"]'));
            const courtesyQtyInputs = Array.from(document.querySelectorAll('.courtesy-qty'));
            const modeButtons = Array.from(document.querySelectorAll('.payment-mode-btn'));
            const sections = Array.from(document.querySelectorAll('.payment-section'));
            const splitModeButtons = Array.from(document.querySelectorAll('[data-split-mode]'));
            const splitPanels = Array.from(document.querySelectorAll('[data-split-panel]'));
            const splitProductQtyInputs = Array.from(document.querySelectorAll('[data-split-product-qty]'));
            const equalPartsInput = document.getElementById('equal-parts-input');
            const customAmountInput = document.getElementById('custom-amount-input');
            const splitCaption = document.getElementById('split-caption');
            const chargeButtonAmount = document.getElementById('charge-button-amount');
            const subtotal = Number(form.dataset.subtotal || 0);
            const paid = Number(form.dataset.paid || 0);
            const methodCash = form.dataset.methodCash || '';
            const methodTransfer = form.dataset.methodTransfer || '';
            const methodCourtesy = form.dataset.methodCourtesy || '';
            let mode = 'cash';
            let splitMode = 'full';
            const money = new Intl.NumberFormat('es-MX', {
                style: 'currency',
                currency: 'MXN',
            });

            function numberFrom(input) {
                return Math.max(0, Number(input?.value || 0));
            }

            function pesosFrom(input) {
                return Math.max(0, Math.floor(numberFrom(input)));
            }

            function normalizePesosInput(input) {
                if (! input || input.value === '') {
                    return;
                }

                const value = String(pesosFrom(input));

                if (input.value !== value) {
                    input.value = value;
                }
            }

            function nowStamp() {
                const date = new Date();
                return date.toLocaleString('es-MX', {
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                });
            }

            function dueAmount() {
                const discount = numberFrom(discountInput);
                const tip = numberFrom(tipInput);

                return Math.max(0, subtotal - discount + tip - paid);
            }

            function splitProductAmount() {
                return splitProductQtyInputs.reduce(function (total, input) {
                    const max = Number(input.max || 0);
                    const qty = Math.min(max, Math.max(0, Math.floor(numberFrom(input))));

                    if (String(input.value || '0') !== String(qty)) {
                        input.value = qty ? String(qty) : '0';
                    }

                    return total + (qty * Number(input.dataset.unitPrice || 0));
                }, 0);
            }

            function amountToCharge() {
                const due = dueAmount();

                if (splitMode === 'equal') {
                    const parts = Math.max(2, Math.floor(numberFrom(equalPartsInput)) || 2);
                    if (equalPartsInput && equalPartsInput.value !== String(parts)) {
                        equalPartsInput.value = String(parts);
                    }

                    return Math.min(due, Math.ceil(due / parts));
                }

                if (splitMode === 'products') {
                    return Math.min(due, splitProductAmount());
                }

                if (splitMode === 'custom') {
                    normalizePesosInput(customAmountInput);

                    return Math.min(due, pesosFrom(customAmountInput));
                }

                return due;
            }

            function showSplitMode(nextMode) {
                splitMode = nextMode || 'full';
                splitModeButtons.forEach(function (button) {
                    const active = button.dataset.splitMode === splitMode;
                    button.classList.toggle('bg-[#10264a]', active);
                    button.classList.toggle('text-white', active);
                    button.classList.toggle('border-[#d9e5f3]', ! active);
                    button.classList.toggle('bg-white', ! active);
                    button.classList.toggle('text-[#154a9a]', ! active);
                });
                splitPanels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.dataset.splitPanel !== splitMode);
                });
                calculate();
            }

            function setLine(index, methodId, amount, received, reference, authorization) {
                const method = index === 0 ? paymentMethod0 : paymentMethod1;
                const monto = index === 0 ? paymentAmount : paymentAmount1;
                const recibido = index === 0 ? receivedInput : paymentReceived1;
                const referencia = index === 0 ? paymentReference0 : paymentReference1;
                const autorizacion = index === 0 ? paymentAuthorization0 : paymentAuthorization1;

                if (method) method.value = methodId || '';
                if (monto) monto.value = amount > 0 ? amount.toFixed(2) : '';
                if (recibido) recibido.value = received > 0
                    ? (recibido === receivedInput ? String(Math.floor(received)) : received.toFixed(2))
                    : '';
                if (referencia) referencia.value = reference || '';
                if (autorizacion) autorizacion.value = authorization || '';
            }

            function clearSecondLine() {
                setLine(1, '', 0, 0, '', '');
            }

            function courtesyMode() {
                return courtesyModeInputs.find((input) => input.checked)?.value || 'full';
            }

            function courtesyProductAmount() {
                return courtesyQtyInputs.reduce(function (total, input) {
                    const max = Number(input.max || 0);
                    const qty = Math.min(max, Math.floor(numberFrom(input)));
                    if (Number(input.value || 0) !== qty) {
                        input.value = qty ? qty.toString() : '0';
                    }

                    return total + (qty * Number(input.dataset.unitPrice || 0));
                }, 0);
            }

            function courtesyAmount(due) {
                if (courtesyMode() === 'full') {
                    return due;
                }

                return Math.min(due, courtesyProductAmount());
            }

            function showMode(nextMode) {
                mode = nextMode;
                modeButtons.forEach(function (button) {
                    const active = button.dataset.paymentMode === mode;
                    button.classList.toggle('bg-[#154a9a]', active);
                    button.classList.toggle('text-white', active);
                    button.classList.toggle('border-[#154a9a]', active);
                    button.classList.toggle('bg-white', !active);
                    button.classList.toggle('text-[#154a9a]', !active);
                    button.classList.toggle('border-[#d9e5f3]', !active);
                });

                sections.forEach(function (section) {
                    const name = section.dataset.section;
                    const visible = (
                        (mode === 'cash' && (name === 'cash' || name === 'cash-change'))
                        || (mode === 'transfer' && name === 'transfer')
                        || (mode === 'mixed' && (name === 'mixed' || name === 'cash-change'))
                        || (mode === 'courtesy' && name === 'courtesy')
                    );
                    section.classList.toggle('hidden', !visible);
                });

                if (visibleReference) {
                    visibleReference.classList.toggle('hidden', mode !== 'cash');
                }

                if (receivedInput) {
                    receivedInput.required = mode === 'cash';
                }

                if (mixedCashInput) {
                    mixedCashInput.disabled = mode !== 'mixed';
                }

                if (courtesyReason) {
                    courtesyReason.disabled = mode !== 'courtesy';
                    courtesyReason.required = mode === 'courtesy';
                }

                calculate();
            }

            function calculate() {
                const fullDue = dueAmount();
                const due = amountToCharge();
                const transferStamp = nowStamp();
                let change = 0;

                clearSecondLine();

                if (mode === 'cash') {
                    normalizePesosInput(receivedInput);
                    const received = pesosFrom(receivedInput);
                    change = Math.max(0, received - due);
                    setLine(0, methodCash, due, received, visibleReference?.value || '', '');
                }

                if (mode === 'transfer') {
                    setLine(0, methodTransfer, due, due, `Transferencia registrada automaticamente el ${transferStamp}`, transferStamp);
                }

                if (mode === 'mixed') {
                    normalizePesosInput(mixedCashInput);
                    const mixedCash = pesosFrom(mixedCashInput);
                    const cashReceived = Math.min(due, mixedCash);
                    const transferAmount = Math.max(0, due - cashReceived);
                    const cashChange = Math.max(0, mixedCash - cashReceived);
                    change = cashChange;

                    setLine(0, methodCash, cashReceived, mixedCash, 'Pago mixto - efectivo', '');
                    setLine(1, methodTransfer, transferAmount, transferAmount, `Pago mixto - transferencia registrada automaticamente el ${transferStamp}`, transferStamp);

                    if (mixedTransferOutput) {
                        mixedTransferOutput.textContent = money.format(transferAmount);
                    }
                }

                if (dueOutput) {
                    dueOutput.textContent = money.format(due);
                }

                if (chargeButtonAmount) {
                    chargeButtonAmount.textContent = money.format(due);
                }

                if (splitCaption) {
                    splitCaption.textContent = splitMode === 'full'
                        ? 'Cuenta completa'
                        : 'Saldo total ' + money.format(fullDue) + ' - cobro parcial';
                }

                if (mode === 'courtesy') {
                    const amount = courtesyAmount(due);
                    const reason = courtesyReason?.value?.trim() || 'Cortesia';
                    setLine(0, methodCourtesy, amount, amount, `${reason} - registrada el ${transferStamp}`, transferStamp);

                    if (courtesyOutput) {
                        courtesyOutput.textContent = money.format(amount);
                    }

                    if (courtesyProducts) {
                        courtesyProducts.classList.toggle('hidden', courtesyMode() !== 'products');
                    }
                }

                if (transferOutput) {
                    transferOutput.textContent = money.format(due);
                }

                if (transferTimeOutput) {
                    transferTimeOutput.textContent = transferStamp;
                }

                if (mixedTransferTimeOutput) {
                    mixedTransferTimeOutput.textContent = transferStamp;
                }

                if (changeOutput) {
                    changeOutput.textContent = money.format(change);
                }
            }

            [discountInput, tipInput, receivedInput, mixedCashInput, visibleReference, courtesyReason, equalPartsInput, customAmountInput].forEach(function (input) {
                input?.addEventListener('input', calculate);
            });

            courtesyQtyInputs.forEach(function (input) {
                input.addEventListener('input', calculate);
            });

            splitProductQtyInputs.forEach(function (input) {
                input.addEventListener('input', calculate);
            });

            courtesyModeInputs.forEach(function (input) {
                input.addEventListener('change', calculate);
            });

            modeButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    showMode(button.dataset.paymentMode || 'cash');
                });
            });

            splitModeButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    showSplitMode(button.dataset.splitMode || 'full');
                });
            });

            form.addEventListener('submit', function (event) {
                calculate();

                if (mode === 'transfer' && ! methodTransfer) {
                    event.preventDefault();
                    alert('No existe un metodo de pago activo para transferencia.');
                    return;
                }

                if (mode === 'mixed' && Number(paymentAmount1?.value || 0) > 0 && ! methodTransfer) {
                    event.preventDefault();
                    alert('No existe un metodo de pago activo para transferencia.');
                    return;
                }

                if (mode === 'courtesy') {
                    if (! methodCourtesy) {
                        event.preventDefault();
                        alert('No existe un metodo de pago activo para cortesia.');
                        return;
                    }

                    if (Number(paymentAmount?.value || 0) <= 0) {
                        event.preventDefault();
                        alert('Selecciona el importe o productos que entraran como cortesia.');
                    }
                }
            });

            showMode('cash');
            showSplitMode('full');
            calculate();

        })();
    </script>
</x-layouts::app>
