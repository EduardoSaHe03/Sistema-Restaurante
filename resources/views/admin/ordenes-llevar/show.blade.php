<x-layouts::app :title="$orden->folio">
    @php
        $currentTeam = request()->route('current_team');
        $entrega = $orden->entrega;
        $estadoLabels = [
            'PENDIENTE' => 'PENDIENTE',
            'EN_PREPARACION' => 'EN PREPARACIÓN',
            'LISTA' => 'LISTA PARA ENTREGA',
            'EN_ENTREGA' => 'EN ENTREGA',
            'ENTREGADA' => 'ENTREGADA',
            'CANCELADA' => 'CANCELADA',
        ];
        $detallesActivos = $orden->detalles->where('estado', '!=', 'CANCELADO');
        $puedeImprimir = in_array($estadoEntrega, ['LISTA','EN_ENTREGA','ENTREGADA'], true);
        $pagoCompleto = $estadoPago === 'PAGADO';
    @endphp

    <style>
        .od-wrap{max-width:1420px;margin:0 auto;padding:16px 12px 36px;color:#10264a}.od-head,.od-card{background:#fff;border:1px solid #d8e4f2;border-radius:16px;box-shadow:0 15px 40px rgba(16,38,74,.08)}.od-head{padding:20px;display:flex;justify-content:space-between;gap:14px;align-items:flex-start;flex-wrap:wrap}.od-title{font-size:34px;font-weight:950}.od-sub{color:#657a9c;font-weight:750;margin-top:4px}.od-badges{display:flex;gap:7px;flex-wrap:wrap;margin-top:10px}.od-badge{display:inline-flex;padding:7px 10px;border-radius:999px;font-size:11px;font-weight:950}.od-status{background:#eaf2ff;color:#154a9a}.od-ready{background:#e4f7ee;color:#0d714e}.od-delivery{background:#eee9ff;color:#5b3db0}.od-cancel{background:#feecec;color:#b42318}.od-paid{background:#e4f7ee;color:#0d714e}.od-unpaid{background:#fff3da;color:#8b5900}.od-actions{display:flex;flex-wrap:wrap;gap:7px}.od-btn{display:inline-flex;min-height:44px;align-items:center;justify-content:center;border:0;border-radius:11px;padding:0 14px;font-weight:950;text-decoration:none;cursor:pointer}.od-primary{background:#10264a;color:#fff}.od-green{background:#2e7d5b;color:#fff}.od-blue{background:#154a9a;color:#fff}.od-violet{background:#5b3db0;color:#fff}.od-outline{background:#fff;border:1px solid #cbd9ea;color:#154a9a}.od-danger{background:#b42318;color:#fff}.od-grid{display:grid;grid-template-columns:1.35fr .65fr;gap:14px;margin-top:14px}.od-card{padding:17px}.od-card h2{font-size:19px;font-weight:950;margin-bottom:12px}.od-info{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.od-info-item{padding:10px;border-radius:11px;background:#f8fbff}.od-info-item small{display:block;color:#6a7f9e;font-size:10px;font-weight:950;text-transform:uppercase;margin-bottom:4px}.od-info-item strong{display:block;font-size:14px;overflow-wrap:anywhere}.od-table{width:100%;border-collapse:collapse}.od-table th{text-align:left;font-size:10px;color:#6a7f9e;text-transform:uppercase;padding:9px;border-bottom:1px solid #dbe6f3}.od-table td{padding:11px 9px;border-bottom:1px solid #edf2f7;font-weight:750;vertical-align:top}.od-note{font-size:12px;color:#657a9c;margin-top:3px}.od-totals{display:grid;gap:7px;margin-top:12px}.od-total-line{display:flex;justify-content:space-between;font-weight:850}.od-total-line.final{font-size:22px;font-weight:950;padding-top:8px;border-top:2px solid #dbe6f3}.od-history{display:grid;gap:7px;max-height:420px;overflow:auto}.od-event{padding:10px;border:1px solid #e0e9f4;border-radius:10px;background:#fbfdff}.od-event strong{display:block;font-size:12px}.od-event span{font-size:11px;color:#6d809d;font-weight:700}.od-print{padding:10px;border-radius:11px;background:#e8f7ef;color:#176c50;font-weight:850;font-size:12px;margin-top:10px}.od-warning{padding:10px;border-radius:11px;background:#fff4dc;color:#855800;font-weight:850;font-size:12px;margin-top:10px}.od-cancel-box{margin-top:12px;padding:12px;border:1px solid #f0c9c9;border-radius:12px;background:#fff8f8}.od-cancel-box textarea{width:100%;min-height:72px;border:1px solid #dfbaba;border-radius:10px;padding:9px;resize:vertical}.od-empty{color:#6b7f9e;font-weight:750;padding:12px 0}
        @media(max-width:950px){.od-grid{grid-template-columns:1fr}.od-info{grid-template-columns:1fr}}@media(max-width:650px){.od-actions>*{width:100%}.od-table{font-size:12px}.od-table th:nth-child(3),.od-table td:nth-child(3){display:none}}
    </style>

    <div class="od-wrap">
        <section class="od-head">
            <div>
                <div style="font-size:11px;font-weight:950;color:#6d82a5;text-transform:uppercase">Orden para llevar</div>
                <h1 class="od-title">{{ $orden->folio }}</h1>
                <div class="od-sub">{{ $orden->cliente_nombre ?: 'Cliente sin nombre' }} · {{ $entrega?->calle }} #{{ $entrega?->numero }}</div>
                <div class="od-badges">
                    <span class="od-badge {{ $estadoEntrega === 'LISTA' ? 'od-ready' : ($estadoEntrega === 'EN_ENTREGA' ? 'od-delivery' : ($estadoEntrega === 'CANCELADA' ? 'od-cancel' : 'od-status')) }}">{{ $estadoLabels[$estadoEntrega] ?? $estadoEntrega }}</span>
                    <span class="od-badge {{ $pagoCompleto ? 'od-paid' : 'od-unpaid' }}">{{ $pagoCompleto ? 'PAGADO' : 'PENDIENTE DE PAGO' }}</span>
                </div>
            </div>
            <div class="od-actions">
                <a class="od-btn od-outline" href="{{ route('admin.ordenes-llevar.index', ['current_team' => $currentTeam]) }}">← PANEL</a>
                @if ($puedeEditar)
                    <a class="od-btn od-blue" href="{{ route('admin.ordenes-llevar.edit', ['current_team' => $currentTeam, 'orden' => $orden]) }}">EDITAR / AGREGAR PRODUCTO</a>
                @endif
                @if (!$pagoCompleto && !in_array($estadoEntrega, ['CANCELADA'], true))
                    <a class="od-btn od-green" href="{{ route('caja.cobrar', ['current_team' => $currentTeam, 'orden' => $orden]) }}">COBRAR</a>
                @endif
            </div>
        </section>

        <div class="od-grid">
            <main style="display:grid;gap:14px">
                <section class="od-card">
                    <h2>Información del pedido</h2>
                    <div class="od-info">
                        <div class="od-info-item"><small>Folio</small><strong>{{ $orden->folio }}</strong></div>
                        <div class="od-info-item"><small>Fecha y hora</small><strong>{{ $orden->created_at?->format('d/m/Y g:i A') }}</strong></div>
                        <div class="od-info-item"><small>Tomó la orden</small><strong>{{ $orden->creadoPor?->name ?? $orden->mesero?->name ?? 'Administrador' }}</strong></div>
                        <div class="od-info-item"><small>Preparación / entrega</small><strong>{{ $estadoLabels[$estadoEntrega] ?? $estadoEntrega }}</strong></div>
                        <div class="od-info-item"><small>Estado del pago</small><strong>{{ $pagoCompleto ? 'PAGADO' : 'PENDIENTE DE PAGO' }}</strong></div>
                        <div class="od-info-item"><small>Pagado</small><strong>${{ number_format($pagado, 2) }} de ${{ number_format((float)$orden->total, 2) }}</strong></div>
                    </div>
                </section>

                <section class="od-card">
                    <h2>Productos</h2>
                    <div style="overflow:auto">
                        <table class="od-table">
                            <thead><tr><th>Cant.</th><th>Producto</th><th>Precio</th><th>Estado</th><th>Subtotal</th></tr></thead>
                            <tbody>
                            @foreach ($orden->detalles as $detalle)
                                <tr style="{{ $detalle->estado === 'CANCELADO' ? 'opacity:.5' : '' }}">
                                    <td>{{ (int)$detalle->cantidad }}</td>
                                    <td>
                                        <strong>{{ $detalle->producto?->nombre }}</strong>
                                        @if (!empty($detalle->modificadores_resumen))
                                            @foreach ($detalle->modificadores_resumen as $mod)
                                                <div class="od-note">{{ $mod['modificador'] ?? 'Opción' }}: {{ $mod['opcion'] ?? '' }}</div>
                                            @endforeach
                                        @endif
                                        @if ($detalle->observaciones)<div class="od-note">Nota: {{ $detalle->observaciones }}</div>@endif
                                    </td>
                                    <td>${{ number_format((float)$detalle->precio_unitario,2) }}</td>
                                    <td>{{ $detalle->estado }}</td>
                                    <td><strong>${{ number_format(max(0,(float)$detalle->precio_unitario*(int)$detalle->cantidad-(float)$detalle->descuento),2) }}</strong></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="od-card">
                    <h2>Seguimiento y acciones</h2>
                    <div class="od-actions">
                        @if ($pendientesEnvio > 0 && $puedeEditar)
                            <form method="POST" action="{{ route('admin.ordenes-llevar.enviar', ['current_team' => $currentTeam, 'orden' => $orden]) }}">@csrf<button class="od-btn od-blue" type="submit">ENVIAR {{ $pendientesEnvio }} PRODUCTO(S) NUEVOS</button></form>
                        @endif
                        @if ($estadoEntrega === 'LISTA')
                            <form method="POST" action="{{ route('admin.ordenes-llevar.marcar-lista', ['current_team' => $currentTeam, 'orden' => $orden]) }}">@csrf<button class="od-btn od-green" type="submit">✓ LISTA PARA ENTREGA</button></form>
                            <form method="POST" action="{{ route('admin.ordenes-llevar.en-entrega', ['current_team' => $currentTeam, 'orden' => $orden]) }}">@csrf<button class="od-btn od-violet" type="submit">MARCAR EN ENTREGA</button></form>
                        @endif
                        @if ($estadoEntrega === 'EN_ENTREGA')
                            <form method="POST" action="{{ route('admin.ordenes-llevar.entregada', ['current_team' => $currentTeam, 'orden' => $orden]) }}" onsubmit="return confirm('¿Confirmar que el pedido ya fue entregado?')">@csrf<button class="od-btn od-green" type="submit">MARCAR ENTREGADA</button></form>
                        @endif
                        @if ($puedeImprimir)
                            <form method="POST" target="_blank" action="{{ route('admin.ordenes-llevar.imprimir-ticket', ['current_team' => $currentTeam, 'orden' => $orden]) }}">@csrf<button class="od-btn od-primary" type="submit">{{ ($entrega?->ticket_repartidor_impresiones_count ?? 0) > 0 ? 'REIMPRIMIR TICKET' : 'IMPRIMIR TICKET DEL REPARTIDOR' }}</button></form>
                        @endif
                    </div>
                    @if (!$puedeImprimir && !in_array($estadoEntrega, ['CANCELADA'], true))
                        <div class="od-warning">El ticket del repartidor se habilita automáticamente cuando cocina y barra terminan todos los productos.</div>
                    @endif
                    @if (($entrega?->ticket_repartidor_impresiones_count ?? 0) > 0)
                        <div class="od-print">✓ TICKET IMPRESO {{ $entrega->ticket_repartidor_impresiones_count }} vez/veces · última impresión {{ $entrega->ticket_repartidor_impreso_at?->format('d/m/Y g:i A') }}</div>
                    @endif
                    @if (!in_array($estadoEntrega, ['CANCELADA','ENTREGADA'], true) && !$pagoCompleto)
                        <div class="od-cancel-box">
                            <form method="POST" action="{{ route('admin.ordenes-llevar.cancelar', ['current_team' => $currentTeam, 'orden' => $orden]) }}" onsubmit="return confirm('¿Cancelar completamente esta orden? Esta acción se registrará en el historial.')">
                                @csrf
                                <label style="display:block;font-size:11px;font-weight:950;color:#9b3838;margin-bottom:5px">MOTIVO DE CANCELACIÓN</label>
                                <textarea name="motivo_cancelacion" required minlength="3" maxlength="255" placeholder="Explica por qué se cancela la orden"></textarea>
                                <button class="od-btn od-danger" style="margin-top:7px" type="submit">CANCELAR ORDEN</button>
                            </form>
                        </div>
                    @endif
                </section>
            </main>

            <aside style="display:grid;gap:14px;align-content:start">
                <section class="od-card">
                    <h2>Cliente y dirección</h2>
                    <div class="od-info" style="grid-template-columns:1fr">
                        <div class="od-info-item"><small>Cliente</small><strong>{{ $orden->cliente_nombre ?: 'No capturado' }}</strong></div>
                        <div class="od-info-item"><small>Teléfono</small><strong>{{ $orden->cliente_telefono ?: 'No capturado' }}</strong></div>
                        <div class="od-info-item"><small>Dirección</small><strong>{{ $entrega?->calle }} #{{ $entrega?->numero }}</strong></div>
                        <div class="od-info-item"><small>Entre calles</small><strong>{{ $entrega?->entre_calles ?: 'No capturado' }}</strong></div>
                        <div class="od-info-item"><small>Referencias</small><strong>{{ $entrega?->referencias ?: 'No capturadas' }}</strong></div>
                        @if($entrega?->paga_con)<div class="od-info-item"><small>Paga con</small><strong>${{ number_format((float)$entrega->paga_con,2) }}</strong></div>@endif
                    </div>
                </section>

                <section class="od-card">
                    <h2>Totales</h2>
                    <div class="od-totals">
                        <div class="od-total-line"><span>Subtotal</span><span>${{ number_format((float)$orden->subtotal,2) }}</span></div>
                        <div class="od-total-line"><span>Descuento</span><span>-${{ number_format((float)$orden->descuento,2) }}</span></div>
                        <div class="od-total-line final"><span>Total</span><span>${{ number_format((float)$orden->total,2) }}</span></div>
                        <div class="od-total-line"><span>Pagado</span><span>${{ number_format($pagado,2) }}</span></div>
                        <div class="od-total-line"><span>Saldo</span><span>${{ number_format(max(0,(float)$orden->total-$pagado),2) }}</span></div>
                    </div>
                    @if ($orden->pagos->where('estado','REGISTRADO')->isNotEmpty())
                        <div style="margin-top:12px">
                            @foreach ($orden->pagos->where('estado','REGISTRADO') as $pago)
                                @foreach ($pago->detalles as $detallePago)
                                    <div class="od-note">{{ $detallePago->metodoPago?->nombre ?? 'Pago' }}: ${{ number_format((float)$detallePago->monto,2) }}</div>
                                @endforeach
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="od-card">
                    <h2>Historial</h2>
                    <div class="od-history">
                        @forelse ($movimientos as $movimiento)
                            <div class="od-event">
                                <strong>{{ str_replace('_',' ', $movimiento->accion) }}</strong>
                                <span>{{ $movimiento->created_at?->format('d/m/Y g:i A') }} · {{ $movimiento->user?->name ?? 'Sistema' }}</span>
                            </div>
                        @empty
                            <div class="od-empty">Sin movimientos registrados todavía.</div>
                        @endforelse
                    </div>
                </section>
            </aside>
        </div>
    </div>
</x-layouts::app>
