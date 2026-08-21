@php
    $currentTeam = $currentTeam ?? request()->route('current_team');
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
    $cantidadProductos = $detallesAgrupados->sum(fn ($linea) => (int) $linea->cantidad);
@endphp

<div class="grid h-full min-h-0 grid-rows-[minmax(0,1fr)_auto] bg-white" data-modal-fragment="cobrar">
    <div class="min-h-0 overflow-y-auto overflow-x-hidden p-3 sm:p-4">
        <div class="grid min-w-0 gap-3 xl:grid-cols-[minmax(0,1fr)_minmax(300px,360px)]">
            <section class="min-w-0">
                <div class="min-w-0 rounded-2xl border border-[#d9e5f3] bg-[#f8fbff] p-3 sm:p-4">
                    <div class="text-xs font-black uppercase text-[#52698f]">Orden {{ $orden->folio }} · {{ $orden->mesero?->name ?? 'Sin mesero' }}</div>
                    <div class="mt-3 grid min-w-0 grid-cols-3 gap-2">
                        <div class="min-w-0 rounded-xl bg-white p-3">
                            <div class="text-xs font-black uppercase text-[#52698f]">Productos</div>
                            <div class="mt-1 text-2xl font-black">{{ $cantidadProductos }}</div>
                        </div>
                        <div class="min-w-0 rounded-xl bg-white p-3">
                            <div class="text-xs font-black uppercase text-[#52698f]">Pagado</div>
                            <div class="mt-1 text-2xl font-black">${{ number_format((float) $pagado, 2) }}</div>
                        </div>
                        <div class="min-w-0 rounded-xl bg-[#10264a] p-3 text-white">
                            <div class="text-xs font-black uppercase text-white/70">Total a cobrar</div>
                            <div class="mt-1 break-words text-2xl font-black sm:text-3xl">${{ number_format($saldo, 2) }}</div>
                        </div>
                    </div>
                </div>

                <details class="mt-3 min-w-0 rounded-2xl border border-[#d9e5f3] bg-white p-3">
                    <summary class="cursor-pointer text-sm font-black text-[#154a9a]">Ver detalle de productos</summary>
                    <div class="mt-3 max-h-56 space-y-2 overflow-y-auto pr-1">
                        @foreach ($detallesAgrupados as $linea)
                            <div class="grid grid-cols-[48px_1fr_auto] gap-3 rounded-xl bg-[#f8fbff] px-3 py-2 text-sm">
                                <span class="font-black">x{{ (int) $linea->cantidad }}</span>
                                <span class="min-w-0 break-words font-bold">{{ $linea->detalle->producto?->nombre ?? 'Producto' }}</span>
                                <span class="font-black">${{ number_format((float) $linea->total, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                </details>
            </section>

            <form
                method="POST"
                action="{{ route('caja.registrar-pago', ['current_team' => $currentTeam, 'orden' => $orden]) }}"
                id="cash-payment-form"
                class="min-w-0 space-y-3 rounded-2xl border border-[#d9e5f3] bg-[#fbfdff] p-3 sm:p-4"
                data-workspace-async-form
                data-workspace-success="Pago registrado."
                data-subtotal="{{ number_format($subtotal, 2, '.', '') }}"
                data-paid="{{ number_format($pagado, 2, '.', '') }}"
                data-method-cash="{{ $metodoEfectivo?->id }}"
                data-method-transfer="{{ $metodoTransferencia?->id }}"
                data-method-courtesy="{{ $metodoCortesia?->id }}"
            >
                @csrf
                <input type="hidden" name="request_uuid" data-request-uuid>
                <input id="discount-input" name="descuento" type="hidden" value="{{ number_format($descuento, 2, '.', '') }}">
                <input id="tip-input" name="propina" type="hidden" value="{{ number_format($propina, 2, '.', '') }}">

                <div class="text-xs font-black uppercase text-[#52698f]">Metodo de pago</div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="payment-mode-btn rounded-xl border border-[#154a9a] bg-[#154a9a] px-3 py-3 text-sm font-black text-white" data-payment-mode="cash">Efectivo</button>
                    @if ($metodoTransferencia)
                        <button type="button" class="payment-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-3 text-sm font-black text-[#154a9a]" data-payment-mode="transfer">Transferencia</button>
                    @endif
                    <button type="button" class="payment-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-3 text-sm font-black text-[#154a9a]" data-payment-mode="mixed">Mixto</button>
                    @if ($metodoCortesia)
                        <button type="button" class="payment-mode-btn rounded-xl border border-[#d9e5f3] bg-white px-3 py-3 text-sm font-black text-[#154a9a]" data-payment-mode="courtesy">Cortesia</button>
                    @endif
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

                <div class="rounded-xl bg-[#eef5ff] p-3 text-center">
                    <div class="text-xs font-black uppercase text-[#52698f]">Total</div>
                    <div id="due-output" class="mt-1 break-words text-3xl font-black text-[#154a9a] sm:text-4xl">${{ number_format($saldo, 2) }}</div>
                    <div id="split-caption" class="mt-1 text-xs font-black uppercase text-[#52698f]">Cuenta completa</div>
                </div>

                <label class="payment-section grid gap-1 text-xs font-black uppercase text-[#52698f]" data-section="cash">
                    Recibido
                    <input id="received-input" name="pagos[0][recibido]" type="number" inputmode="numeric" step="1" min="0" required class="h-14 rounded-xl border border-[#d9e5f3] px-3 text-2xl font-black text-[#10264a]">
                </label>
                <div class="payment-section rounded-xl bg-emerald-50 p-3 text-center" data-section="cash-change">
                    <div class="text-xs font-black uppercase text-emerald-700">Cambio</div>
                    <div id="change-output" class="mt-1 text-3xl font-black text-emerald-700">$0.00</div>
                </div>
                <div class="payment-section hidden rounded-xl border border-sky-100 bg-sky-50 p-3" data-section="transfer">
                    <div class="text-xs font-black uppercase text-sky-700">Total transferido</div>
                    <div id="transfer-output" class="mt-1 text-3xl font-black text-sky-800">$0.00</div>
                    <div class="mt-2 text-xs font-bold text-sky-700">Fecha y hora: <span id="transfer-time-output"></span></div>
                </div>
                <div class="payment-section hidden rounded-xl border border-[#d9e5f3] bg-white p-3" data-section="mixed">
                    <label class="grid gap-1 text-xs font-black uppercase text-[#52698f]">
                        Efectivo recibido
                        <input id="mixed-cash-input" type="number" inputmode="numeric" step="1" min="0" class="h-12 rounded-xl border border-[#d9e5f3] px-3 text-xl font-black text-[#10264a]">
                    </label>
                    <div class="mt-2 rounded-xl bg-sky-50 p-3">
                        <div class="text-xs font-black uppercase text-sky-700">Transferencia</div>
                        <div id="mixed-transfer-output" class="mt-1 text-2xl font-black text-sky-800">$0.00</div>
                        <div class="mt-2 text-xs font-bold text-sky-700">Fecha y hora: <span id="mixed-transfer-time-output"></span></div>
                    </div>
                </div>
                <input id="reference-input-visible" type="text" placeholder="Referencia opcional" class="h-11 w-full rounded-xl border border-[#d9e5f3] px-3 font-bold">
                <div class="rounded-xl border border-red-100 bg-red-50 px-3 py-2 text-sm font-black text-red-700 hidden" data-workspace-form-error></div>
            </form>
        </div>
    </div>

    <footer class="flex shrink-0 items-center justify-between gap-3 border-t border-[#d9e5f3] bg-white p-4">
        <button type="button" class="h-11 rounded-xl border border-[#d9e5f3] bg-white px-4 text-sm font-black text-[#10264a]" data-workspace-modal-close>Cancelar</button>
        <button type="submit" form="cash-payment-form" class="h-12 rounded-xl bg-[#10264a] px-5 text-sm font-black uppercase text-white shadow-[0_14px_30px_rgba(16,38,74,0.24)]">
            Cobrar <span id="charge-button-amount">${{ number_format($saldo, 2) }}</span>
        </button>
    </footer>
</div>

@include('caja.partials.cobrar-modal-script')
