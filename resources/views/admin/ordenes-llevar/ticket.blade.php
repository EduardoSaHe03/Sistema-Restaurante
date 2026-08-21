<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $orden->folio }} - Ticket repartidor</title>
    <style>
        * { box-sizing: border-box; }
        @page { size: 80mm auto; margin: 3mm; }
        body { margin: 0; background: #eef3f8; color: #111; font-family: "Courier New", Courier, monospace; }
        .ticket { width: 74mm; max-width: 100%; margin: 16px auto; background: #fff; padding: 4mm; box-shadow: 0 10px 30px rgba(0,0,0,.14); }
        .center { text-align: center; }
        .title { margin: 0; font-size: 18px; font-weight: 900; letter-spacing: .6px; }
        .folio { margin: 3px 0 0; font-size: 17px; font-weight: 900; }
        .small { font-size: 11px; }
        .line { border-top: 1px dashed #111; margin: 8px 0; }
        .section-title { margin: 0 0 5px; font-size: 12px; font-weight: 900; }
        .value { white-space: normal; overflow-wrap: anywhere; font-size: 12px; line-height: 1.35; }
        .item { margin: 0 0 8px; }
        .item-main { display: flex; gap: 5px; align-items: flex-start; justify-content: space-between; font-size: 12px; font-weight: 900; }
        .item-name { flex: 1; }
        .item-note { margin: 2px 0 0 14px; font-size: 11px; line-height: 1.25; }
        .row { display: flex; justify-content: space-between; gap: 10px; font-size: 12px; line-height: 1.5; }
        .total { font-size: 16px; font-weight: 900; }
        .pay { font-size: 13px; font-weight: 900; }
        .badge { display: inline-block; border: 1px solid #111; padding: 2px 5px; margin-top: 3px; font-weight: 900; }
        .actions { width: 74mm; max-width: calc(100% - 24px); margin: 0 auto 24px; display: flex; gap: 8px; }
        .actions button, .actions a { flex: 1; border: 0; border-radius: 10px; padding: 12px; background: #10264a; color: #fff; text-align: center; text-decoration: none; font-family: Arial, sans-serif; font-weight: 800; cursor: pointer; }
        @media print {
            body { background: #fff; }
            .ticket { width: 74mm; margin: 0; padding: 0; box-shadow: none; }
            .actions { display: none !important; }
        }
    </style>
</head>
<body>
    @php
        $direccion = data_get($contenido, 'direccion', []);
        $pago = data_get($contenido, 'pago', []);
        $totales = data_get($contenido, 'totales', []);
        $esReimpresion = strtoupper((string) $ticket->tipo) === 'REIMPRESION';
    @endphp

    <main class="ticket">
        <div class="center">
            <h1 class="title">ORDEN A DOMICILIO</h1>
            <div class="folio">{{ data_get($contenido, 'folio', $orden->folio) }}</div>
            @if ($esReimpresion)
                <div class="badge small">REIMPRESION</div>
            @endif
            <div class="small" style="margin-top:5px;">
                {{ data_get($contenido, 'fecha') }} &nbsp; {{ data_get($contenido, 'hora') }}
            </div>
        </div>

        <div class="line"></div>

        <section>
            <div class="section-title">CLIENTE</div>
            <div class="value">{{ data_get($contenido, 'cliente') ?: 'Sin nombre' }}</div>
            @if (data_get($contenido, 'telefono'))
                <div class="value">Tel: {{ data_get($contenido, 'telefono') }}</div>
            @endif
        </section>

        <div class="line"></div>

        <section>
            <div class="section-title">DIRECCION</div>
            <div class="value">
                {{ data_get($direccion, 'calle') }} #{{ data_get($direccion, 'numero') }}
            </div>
            @if (data_get($direccion, 'entre_calles'))
                <div class="value">Entre: {{ data_get($direccion, 'entre_calles') }}</div>
            @endif
            @if (data_get($direccion, 'referencias'))
                <div class="section-title" style="margin-top:7px;">REFERENCIAS</div>
                <div class="value">{{ data_get($direccion, 'referencias') }}</div>
            @endif
        </section>

        <div class="line"></div>

        <section>
            <div class="section-title">PEDIDO</div>
            @foreach (data_get($contenido, 'items', []) as $item)
                <div class="item">
                    <div class="item-main">
                        <span class="item-name">{{ (int) ($item['cantidad'] ?? 0) }}x {{ $item['producto'] ?? 'Producto' }}</span>
                        <span>${{ number_format((float) ($item['total'] ?? 0), 2) }}</span>
                    </div>
                    @foreach (($item['modificadores'] ?? []) as $modificador)
                        <div class="item-note">- {{ $modificador['modificador'] ?? 'Opcion' }}: {{ $modificador['opcion'] ?? '' }}</div>
                    @endforeach
                    @if (! empty($item['nota']))
                        <div class="item-note">NOTA: {{ $item['nota'] }}</div>
                    @endif
                </div>
            @endforeach
        </section>

        <div class="line"></div>

        <section>
            <div class="row"><span>Subtotal</span><strong>${{ number_format((float) data_get($totales, 'subtotal', 0), 2) }}</strong></div>
            @if ((float) data_get($totales, 'descuento', 0) > 0)
                <div class="row"><span>Descuento</span><strong>-${{ number_format((float) data_get($totales, 'descuento', 0), 2) }}</strong></div>
            @endif
            <div class="row total"><span>TOTAL</span><strong>${{ number_format((float) data_get($totales, 'total', 0), 2) }}</strong></div>
        </section>

        <div class="line"></div>

        <section>
            <div class="row pay"><span>PAGO</span><strong>{{ data_get($pago, 'estado', 'PENDIENTE') }}</strong></div>
            @if ((float) data_get($pago, 'pagado', 0) > 0)
                <div class="row"><span>Pagado</span><strong>${{ number_format((float) data_get($pago, 'pagado', 0), 2) }}</strong></div>
            @endif
            @if (data_get($pago, 'estado') !== 'PAGADO')
                <div class="row"><span>Saldo</span><strong>${{ number_format((float) data_get($pago, 'saldo', 0), 2) }}</strong></div>
                @if (data_get($pago, 'paga_con') !== null)
                    <div class="row"><span>PAGA CON</span><strong>${{ number_format((float) data_get($pago, 'paga_con', 0), 2) }}</strong></div>
                    <div class="row"><span>CAMBIO APROX.</span><strong>${{ number_format((float) data_get($pago, 'cambio_estimado', 0), 2) }}</strong></div>
                @endif
            @else
                @foreach (data_get($pago, 'metodos', []) as $metodo)
                    <div class="row"><span>{{ $metodo['nombre'] ?? 'Pago' }}</span><strong>${{ number_format((float) ($metodo['monto'] ?? 0), 2) }}</strong></div>
                @endforeach
            @endif
        </section>

        <div class="line"></div>
        <div class="center small">
            Ticket para repartidor<br>
            Impreso: {{ $ticket->impreso_at?->format('d/m/Y g:i A') }}
        </div>
    </main>

    <div class="actions">
        <button type="button" onclick="window.print()">Imprimir</button>
        <a href="{{ route('admin.ordenes-llevar.show', ['current_team' => request()->route('current_team'), 'orden' => $orden]) }}">Volver</a>
    </div>

    @include('partials.browser-autoprint', [
        'enabled' => request()->boolean('autoprint'),
        'printKey' => 'orden-llevar-ticket-'.$ticket->id,
        'delay' => 250,
    ])
</body>
</html>
