@php
    $detalles = $orden->detalles->where('estado', '!=', 'CANCELADO')->values();
    $detallesAgrupados = $detalles
        ->groupBy(fn ($detalle) => implode('|', [
            $detalle->producto_id,
            number_format((float) $detalle->precio_unitario, 2, '.', ''),
            md5(json_encode($detalle->modificadores_resumen ?? [])),
            md5((string) ($detalle->observaciones ?? '')),
        ]))
        ->map(function ($grupo) {
            return (object) [
                'detalle' => $grupo->first(),
                'cantidad' => $grupo->sum(fn ($detalle) => (int) $detalle->cantidad),
                'total' => $grupo->sum(fn ($detalle) => max(0, ((float) $detalle->precio_unitario * (int) $detalle->cantidad) - (float) $detalle->descuento)),
            ];
        })
        ->values();
@endphp

<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Cuenta {{ $orden->folio }}</title>
        <style>
            * { box-sizing: border-box; }
            body {
                margin: 0;
                background: #f5f7fb;
                color: #111827;
                font-family: Arial, sans-serif;
                font-size: 13px;
            }
            .ticket {
                width: min(420px, 100%);
                margin: 0 auto;
                min-height: 100vh;
                background: #fff;
                padding: 18px;
            }
            .logo {
                display: block;
                width: 82px;
                height: 82px;
                object-fit: contain;
                margin: 0 auto 10px;
                background: #000;
                border-radius: 8px;
            }
            h1, h2, p { margin: 0; }
            h1 { text-align: center; font-size: 22px; }
            .muted { color: #64748b; }
            .center { text-align: center; }
            .row {
                display: flex;
                justify-content: space-between;
                gap: 12px;
                padding: 4px 0;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 14px;
            }
            th {
                border-bottom: 1px solid #dbe4f0;
                color: #334155;
                font-size: 11px;
                padding: 7px 0;
                text-align: left;
                text-transform: uppercase;
            }
            td {
                border-bottom: 1px solid #eef2f7;
                padding: 8px 0;
                vertical-align: top;
            }
            .qty { width: 34px; font-weight: 700; }
            .price { width: 82px; text-align: right; font-weight: 700; }
            .totals {
                margin-top: 14px;
                border-top: 1px solid #dbe4f0;
                padding-top: 10px;
            }
            .total {
                font-size: 22px;
                font-weight: 800;
            }
            .actions {
                margin-top: 18px;
                display: flex;
                gap: 8px;
            }
            button {
                flex: 1;
                border: 0;
                border-radius: 8px;
                background: #10264a;
                color: white;
                cursor: pointer;
                font-size: 14px;
                font-weight: 800;
                padding: 12px;
            }
            @media print {
                body { background: white; }
                .ticket { width: 80mm; min-height: auto; padding: 8mm; }
                .actions { display: none; }
            }
        </style>
    </head>
    <body>
        <main class="ticket">
            <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="logo">
            <h1>Restaurante Restaurante Demo</h1>
            <p class="center muted">Cuenta de Mesa {{ $orden->mesa->numero }}</p>
            <p class="center muted">{{ now()->format('d/m/Y H:i') }}</p>

            <div style="margin-top: 14px;">
                <div class="row">
                    <span>Folio</span>
                    <strong>{{ $orden->folio }}</strong>
                </div>
                <div class="row">
                    <span>Mesero</span>
                    <strong>{{ $orden->mesero?->name ?? 'Sin mesero' }}</strong>
                </div>
                <div class="row">
                    <span>Comensales</span>
                    <strong>{{ $orden->numero_personas }}</strong>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="qty">Cant.</th>
                        <th>Producto</th>
                        <th class="price">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detallesAgrupados as $linea)
                        @php
                            $detalle = $linea->detalle;
                        @endphp
                        <tr>
                            <td class="qty">{{ (int) $linea->cantidad }}</td>
                            <td>
                                <strong>{{ $detalle->producto?->nombre ?? 'Producto' }}</strong>
                                <div class="muted">${{ number_format((float) $detalle->precio_unitario, 2) }} c/u</div>
                                @if (! empty($detalle->modificadores_resumen))
                                    @foreach ($detalle->modificadores_resumen as $modificadorResumen)
                                        <div class="muted">
                                            {{ $modificadorResumen['modificador'] ?? 'Opcion' }}: {{ $modificadorResumen['opcion'] ?? '' }}
                                            @if ((float) ($modificadorResumen['precio_delta'] ?? 0) > 0)
                                                +${{ number_format((float) $modificadorResumen['precio_delta'], 2) }}
                                            @endif
                                        </div>
                                    @endforeach
                                @endif
                                @if ($detalle->observaciones)
                                    <div class="muted">{{ $detalle->observaciones }}</div>
                                @endif
                            </td>
                            <td class="price">${{ number_format((float) $linea->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <section class="totals">
                <div class="row">
                    <span>Subtotal</span>
                    <strong>${{ number_format((float) $orden->subtotal, 2) }}</strong>
                </div>
                @if ((float) $orden->descuento > 0)
                    <div class="row">
                        <span>Descuento</span>
                        <strong>-${{ number_format((float) $orden->descuento, 2) }}</strong>
                    </div>
                @endif
                <div class="row total">
                    <span>Total</span>
                    <span>${{ number_format((float) $orden->total, 2) }}</span>
                </div>
            </section>

            <div class="actions">
                <button type="button" onclick="window.print()">Imprimir</button>
                <button type="button" onclick="window.close()">Cerrar</button>
            </div>
        </main>

        @include('partials.browser-autoprint', [
            'enabled' => true,
            'printKey' => 'mesa-cuenta-'.$orden->id.'-'.$orden->ticket_impresiones_count,
            'delay' => 250,
        ])
    </body>
</html>
