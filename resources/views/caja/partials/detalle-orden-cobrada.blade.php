@php
    $pagosOrden = $orden->pagos->where('estado', 'REGISTRADO')->values();
    $ultimoPago = $pagosOrden->sortByDesc(fn ($pago) => $pago->pagado_at?->timestamp ?? 0)->first();
    $ticketsOrden = $pagosOrden->flatMap(fn ($pago) => $pago->tickets);
    $ticketPrincipal = $ticketsOrden->where('tipo', 'ORIGINAL')->sortByDesc('id')->first()
        ?? $ticketsOrden->sortByDesc('id')->first();
    $tipoEtiqueta = $orden->mesa
        ? 'Mesa '.$orden->mesa->numero
        : match ($orden->tipo_servicio) {
            'PARA_LLEVAR' => 'Servicio rapido',
            'SERVICIO_A_DOMICILIO' => 'Orden a domicilio',
            'RECOGER_EN_SUCURSAL' => 'Orden para recoger',
            'COMER_EN_RESTAURANTE' => 'Cuenta sin mesa',
            default => $orden->etiquetaUbicacion(),
        };
    $recibidoTotal = (float) $pagosOrden->flatMap(fn ($pago) => $pago->detalles)->sum(fn ($detalle) => (float) ($detalle->recibido ?? $detalle->monto));
    $cambioTotal = (float) $pagosOrden->sum(fn ($pago) => (float) $pago->cambio);
    $pagadoTotal = (float) $pagosOrden->sum(fn ($pago) => (float) $pago->total_pagado);
@endphp

<div class="space-y-5">
    <section class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-[#dbe7f4] bg-[#f8fbff] p-4">
            <div class="text-[10px] font-black uppercase tracking-[0.08em] text-[#7d8fa9]">Orden</div>
            <div class="mt-1 text-lg font-black text-[#10264a]">{{ $orden->folio }}</div>
            <div class="mt-1 text-xs font-bold text-[#52698f]">{{ $tipoEtiqueta }}</div>
        </div>
        <div class="rounded-2xl border border-[#dbe7f4] bg-[#f8fbff] p-4">
            <div class="text-[10px] font-black uppercase tracking-[0.08em] text-[#7d8fa9]">Fecha y hora</div>
            <div class="mt-1 text-lg font-black text-[#10264a]">{{ $orden->cerrada_at?->format('d/m/Y') ?? '-' }}</div>
            <div class="mt-1 text-xs font-bold text-[#52698f]">{{ $orden->cerrada_at?->format('g:i A') ?? '-' }}</div>
        </div>
        <div class="rounded-2xl border border-[#dbe7f4] bg-[#f8fbff] p-4">
            <div class="text-[10px] font-black uppercase tracking-[0.08em] text-[#7d8fa9]">Atendio</div>
            <div class="mt-1 truncate text-lg font-black text-[#10264a]">{{ $orden->mesero?->name ?? $ultimoPago?->cajero?->name ?? 'Sin usuario' }}</div>
            <div class="mt-1 truncate text-xs font-bold text-[#52698f]">Cobro: {{ $ultimoPago?->cajero?->name ?? 'Sin cajero' }}</div>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
            <div class="text-[10px] font-black uppercase tracking-[0.08em] text-emerald-700">Estado</div>
            <div class="mt-1 text-lg font-black text-emerald-800">COBRADA</div>
            <div class="mt-1 text-xs font-bold text-emerald-700">{{ $ticketPrincipal ? 'Ticket impreso' : 'Sin ticket disponible' }}</div>
        </div>
    </section>

    @if ($orden->cliente_nombre || $orden->cliente_telefono || $orden->entrega)
        <section class="rounded-2xl border border-[#dbe7f4] bg-white p-4">
            <h3 class="text-lg font-black text-[#10264a]">Cliente y entrega</h3>
            <div class="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <div class="text-[10px] font-black uppercase tracking-wide text-[#7d8fa9]">Cliente</div>
                    <div class="mt-1 text-sm font-black text-[#10264a]">{{ $orden->cliente_nombre ?: 'No registrado' }}</div>
                </div>
                <div>
                    <div class="text-[10px] font-black uppercase tracking-wide text-[#7d8fa9]">Telefono</div>
                    <div class="mt-1 text-sm font-black text-[#10264a]">{{ $orden->cliente_telefono ?: 'No registrado' }}</div>
                </div>
                @if ($orden->entrega)
                    <div>
                        <div class="text-[10px] font-black uppercase tracking-wide text-[#7d8fa9]">Direccion</div>
                        <div class="mt-1 text-sm font-black text-[#10264a]">{{ $orden->entrega->calle }} #{{ $orden->entrega->numero }}</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-black uppercase tracking-wide text-[#7d8fa9]">Entre calles</div>
                        <div class="mt-1 text-sm font-black text-[#10264a]">{{ $orden->entrega->entre_calles ?: 'No registrado' }}</div>
                    </div>
                @endif
            </div>
            @if ($orden->entrega?->referencias)
                <div class="mt-3 rounded-xl bg-[#f8fbff] px-3 py-2 text-sm font-bold leading-6 text-[#31527f]">
                    <strong>Referencias:</strong> {{ $orden->entrega->referencias }}
                </div>
            @endif
        </section>
    @endif

    <section class="overflow-hidden rounded-2xl border border-[#dbe7f4] bg-white">
        <div class="border-b border-[#e7eef7] px-4 py-3">
            <h3 class="text-lg font-black text-[#10264a]">Productos</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-[#f8fbff] text-[10px] font-black uppercase tracking-wide text-[#6d82a5]">
                    <tr>
                        <th class="px-4 py-3">Cant.</th>
                        <th class="px-4 py-3">Producto</th>
                        <th class="px-4 py-3 text-right">Precio</th>
                        <th class="px-4 py-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf2f8]">
                    @foreach ($orden->detalles->where('estado', '!=', 'CANCELADO') as $detalle)
                        @php
                            $lineaTotal = max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento);
                        @endphp
                        <tr>
                            <td class="px-4 py-3 align-top font-black text-[#10264a]">{{ (int) $detalle->cantidad }}</td>
                            <td class="px-4 py-3">
                                <div class="font-black text-[#10264a]">{{ $detalle->producto?->nombre ?? 'Producto eliminado' }}</div>
                                @foreach (($detalle->modificadores_resumen ?? []) as $opcion)
                                    <div class="mt-0.5 text-xs font-bold text-[#6d82a5]">
                                        {{ $opcion['modificador'] ?? 'Opcion' }}: {{ $opcion['opcion'] ?? '' }}
                                    </div>
                                @endforeach
                                @if ($detalle->observaciones)
                                    <div class="mt-1 text-xs font-black text-amber-700">Nota: {{ $detalle->observaciones }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right align-top font-bold text-[#52698f]">${{ number_format((float) $detalle->precio_unitario, 2) }}</td>
                            <td class="px-4 py-3 text-right align-top font-black text-[#10264a]">${{ number_format($lineaTotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="grid gap-4 xl:grid-cols-[1fr_360px]">
        <div class="rounded-2xl border border-[#dbe7f4] bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-lg font-black text-[#10264a]">Pagos registrados</h3>
                <span class="rounded-full bg-[#eef4fb] px-3 py-1 text-xs font-black text-[#52698f]">{{ $pagosOrden->count() }} pago(s)</span>
            </div>

            <div class="mt-3 space-y-3">
                @foreach ($pagosOrden as $pago)
                    <div class="rounded-xl border border-[#e3ebf5] bg-[#f8fbff] p-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="text-sm font-black text-[#10264a]">{{ $pago->folio }}</div>
                                <div class="mt-1 text-xs font-bold text-[#6d82a5]">{{ $pago->pagado_at?->format('d/m/Y g:i A') }} - {{ $pago->cajero?->name ?? 'Sin cajero' }}</div>
                            </div>
                            <div class="text-lg font-black text-[#10264a]">${{ number_format((float) $pago->total_pagado, 2) }}</div>
                        </div>

                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($pago->detalles as $detallePago)
                                <div class="rounded-xl bg-white px-3 py-2">
                                    <div class="flex items-center justify-between gap-3 text-sm font-black text-[#10264a]">
                                        <span>{{ $detallePago->metodoPago?->nombre ?? 'Metodo' }}</span>
                                        <span>${{ number_format((float) $detallePago->monto, 2) }}</span>
                                    </div>
                                    @if ((float) $detallePago->recibido > 0 || (float) $detallePago->cambio > 0)
                                        <div class="mt-1 text-[11px] font-bold text-[#6d82a5]">
                                            Recibido ${{ number_format((float) $detallePago->recibido, 2) }} - Cambio ${{ number_format((float) $detallePago->cambio, 2) }}
                                        </div>
                                    @endif
                                    @if ($detallePago->referencia)
                                        <div class="mt-1 truncate text-[11px] font-bold text-[#6d82a5]">Ref: {{ $detallePago->referencia }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <details class="mt-3 rounded-xl border border-red-100 bg-white p-3">
                            <summary class="cursor-pointer text-xs font-black uppercase tracking-wide text-red-700">Operaciones delicadas</summary>
                            <p class="mt-2 text-xs font-bold leading-5 text-[#6d82a5]">Cancelar o devolver requiere autorizacion de supervisor. Estas acciones quedan registradas.</p>

                            <div class="mt-3 grid gap-3 lg:grid-cols-2">
                                <form method="POST" action="{{ route('caja.pagos.cancelar', ['current_team' => $currentTeam, 'pago' => $pago]) }}" class="grid gap-2 rounded-xl border border-red-100 bg-red-50 p-3" data-history-danger-form data-history-danger-message="¿Cancelar este pago completo?">
                                    @csrf
                                    <div class="text-xs font-black uppercase text-red-700">Cancelar pago</div>
                                    <input name="motivo" required placeholder="Motivo de cancelacion" class="h-10 rounded-lg border border-red-100 bg-white px-3 text-sm font-bold text-[#10264a]">
                                    <input name="supervisor_email" type="email" placeholder="Correo supervisor" class="h-10 rounded-lg border border-red-100 bg-white px-3 text-sm font-bold text-[#10264a]">
                                    <input name="supervisor_pin" type="password" placeholder="PIN / contrasena" class="h-10 rounded-lg border border-red-100 bg-white px-3 text-sm font-bold text-[#10264a]">
                                    <button class="h-10 rounded-lg bg-red-600 px-3 text-xs font-black text-white">Cancelar pago</button>
                                </form>

                                <form method="POST" action="{{ route('caja.pagos.devolucion', ['current_team' => $currentTeam, 'pago' => $pago]) }}" class="grid gap-2 rounded-xl border border-amber-100 bg-amber-50 p-3" data-history-danger-form data-history-danger-message="¿Registrar esta devolucion?">
                                    @csrf
                                    <input type="hidden" name="request_uuid" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                    <div class="text-xs font-black uppercase text-amber-700">Devolucion</div>
                                    <input name="monto" type="number" step="0.01" min="0.01" max="{{ (float) $pago->total_pagado }}" required placeholder="Monto a devolver" class="h-10 rounded-lg border border-amber-100 bg-white px-3 text-sm font-bold text-[#10264a]">
                                    <input name="motivo" required placeholder="Motivo de devolucion" class="h-10 rounded-lg border border-amber-100 bg-white px-3 text-sm font-bold text-[#10264a]">
                                    <input name="supervisor_email" type="email" placeholder="Correo supervisor" class="h-10 rounded-lg border border-amber-100 bg-white px-3 text-sm font-bold text-[#10264a]">
                                    <input name="supervisor_pin" type="password" placeholder="PIN / contrasena" class="h-10 rounded-lg border border-amber-100 bg-white px-3 text-sm font-bold text-[#10264a]">
                                    <button class="h-10 rounded-lg bg-amber-500 px-3 text-xs font-black text-white">Registrar devolucion</button>
                                </form>
                            </div>
                        </details>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="space-y-3">
            <section class="rounded-2xl border border-[#dbe7f4] bg-[#f8fbff] p-4">
                <h3 class="text-lg font-black text-[#10264a]">Totales</h3>
                <div class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3 text-[#52698f]"><span class="font-bold">Subtotal</span><strong class="text-[#10264a]">${{ number_format((float) $orden->subtotal, 2) }}</strong></div>
                    <div class="flex justify-between gap-3 text-[#52698f]"><span class="font-bold">Descuento</span><strong class="text-[#10264a]">-${{ number_format((float) $orden->descuento, 2) }}</strong></div>
                    @if ((float) $orden->propina > 0)
                        <div class="flex justify-between gap-3 text-[#52698f]"><span class="font-bold">Propina</span><strong class="text-[#10264a]">${{ number_format((float) $orden->propina, 2) }}</strong></div>
                    @endif
                    <div class="border-t border-[#dbe7f4] pt-2">
                        <div class="flex items-end justify-between gap-3">
                            <span class="text-sm font-black uppercase text-[#52698f]">Total</span>
                            <strong class="text-3xl font-black text-[#10264a]">${{ number_format((float) $orden->total, 2) }}</strong>
                        </div>
                    </div>
                    <div class="flex justify-between gap-3 text-[#52698f]"><span class="font-bold">Pagado</span><strong class="text-emerald-700">${{ number_format($pagadoTotal, 2) }}</strong></div>
                    @if ($recibidoTotal > 0)
                        <div class="flex justify-between gap-3 text-[#52698f]"><span class="font-bold">Recibido</span><strong class="text-[#10264a]">${{ number_format($recibidoTotal, 2) }}</strong></div>
                    @endif
                    @if ($cambioTotal > 0)
                        <div class="flex justify-between gap-3 text-[#52698f]"><span class="font-bold">Cambio</span><strong class="text-[#10264a]">${{ number_format($cambioTotal, 2) }}</strong></div>
                    @endif
                </div>
            </section>

            <section class="rounded-2xl border border-[#dbe7f4] bg-white p-4">
                <div class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Ticket</div>
                @if ($ticketPrincipal)
                    <div class="mt-2 text-sm font-black text-[#10264a]">{{ $ticketPrincipal->folio }}</div>
                    <div class="mt-1 text-xs font-bold text-[#6d82a5]">Impreso {{ $ticketPrincipal->impreso_at?->format('d/m/Y g:i A') }}</div>
                    <div class="mt-4 grid gap-2">
                        <form method="POST" action="{{ route('caja.tickets.reimprimir', ['current_team' => $currentTeam, 'ticket' => $ticketPrincipal]) }}" target="_blank">
                            @csrf
                            <button class="h-11 w-full rounded-xl bg-[#10264a] px-4 text-sm font-black text-white shadow-sm active:scale-[0.98]">Reimprimir ticket</button>
                        </form>
                        <form method="POST" action="{{ route('caja.tickets.copia', ['current_team' => $currentTeam, 'ticket' => $ticketPrincipal]) }}" target="_blank">
                            @csrf
                            <button class="h-11 w-full rounded-xl border border-[#cfdceb] bg-white px-4 text-sm font-black text-[#154a9a] active:scale-[0.98]">Imprimir copia</button>
                        </form>
                    </div>
                @else
                    <div class="mt-3 rounded-xl bg-amber-50 p-3 text-sm font-bold text-amber-800">Esta orden no tiene un ticket de cobro disponible para reimprimir.</div>
                @endif
            </section>
        </div>
    </section>
</div>
