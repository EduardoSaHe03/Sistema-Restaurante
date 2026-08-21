<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Corte de caja #{{ $caja->id }}</title>
    <style>
        :root {
            color-scheme: light;
            font-family: "Courier New", Courier, monospace;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #eef4fb;
            color: #111827;
        }
        .ticket {
            width: min(80mm, calc(100vw - 20px));
            margin: 20px auto;
            background: #fff;
            padding: 5mm 4mm;
            box-shadow: 0 18px 54px rgba(16, 38, 74, .16);
        }
        .center { text-align: center; }
        .brand { font-size: 19px; font-weight: 900; letter-spacing: .5px; }
        .title { margin-top: 3px; font-size: 15px; font-weight: 900; }
        .muted { color: #4b5563; font-size: 10px; line-height: 1.45; }
        .separator { border-top: 1px dashed #111827; margin: 9px 0; }
        .section-title {
            margin: 10px 0 5px;
            text-align: center;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .7px;
        }
        .row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 9px;
            padding: 2px 0;
            font-size: 10.5px;
            line-height: 1.35;
        }
        .row > :first-child { min-width: 0; }
        .row > :last-child { text-align: right; white-space: nowrap; font-weight: 800; }
        .cash-highlight {
            margin: 7px 0;
            border: 2px solid #111827;
            padding: 7px 6px;
        }
        .cash-highlight .label {
            text-align: center;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .5px;
        }
        .cash-highlight .amount {
            margin-top: 3px;
            text-align: center;
            font-size: 22px;
            font-weight: 900;
        }
        .total-row {
            margin-top: 4px;
            border-top: 1px solid #111827;
            padding-top: 5px;
            font-size: 12px;
            font-weight: 900;
        }
        .difference-positive { font-weight: 900; }
        .notes {
            margin-top: 8px;
            padding: 6px;
            border: 1px dashed #6b7280;
            font-size: 9.5px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }
        .actions {
            width: min(80mm, calc(100vw - 20px));
            margin: 0 auto 24px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .actions button,
        .actions a {
            border: 0;
            border-radius: 10px;
            padding: 12px 10px;
            text-align: center;
            text-decoration: none;
            font: 800 13px Arial, sans-serif;
            cursor: pointer;
        }
        .actions button { background: #10264a; color: #fff; }
        .actions a { background: #fff; color: #10264a; border: 1px solid #cbd5e1; }
        @page { size: 80mm auto; margin: 2mm; }
        @media print {
            body { background: #fff; }
            .ticket {
                width: 76mm;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            .actions { display: none !important; }
        }
    </style>
</head>
<body>
    @php
        $diferencia = data_get($resumen, 'diferencia');
        $otrosAjustes = (float) data_get($resumen, 'otros_ajustes_efectivo', 0);
    @endphp

    <main class="ticket">
        <header class="center">
            <div class="brand">RESTAURANTE Restaurante Demo</div>
            <div class="title">CORTE DE CAJA</div>
            <div class="muted">Corte #{{ $caja->id }} · {{ $caja->estado }}</div>
        </header>

        <div class="separator"></div>

        <section>
            <div class="row"><span>Terminal</span><strong>{{ $caja->terminalCaja?->nombre ?? 'Sin terminal' }}</strong></div>
            <div class="row"><span>Cajero</span><strong>{{ $caja->cajero?->name ?? 'Sin cajero' }}</strong></div>
            <div class="row"><span>Turno</span><strong>{{ $caja->turno ?: 'Sin turno' }}</strong></div>
            <div class="row"><span>Apertura</span><strong>{{ $caja->abierta_at?->format('d/m/Y H:i') ?? 'No registrada' }}</strong></div>
            <div class="row"><span>Cierre</span><strong>{{ $caja->cerrada_at?->format('d/m/Y H:i') ?? 'Caja abierta' }}</strong></div>
        </section>

        <div class="separator"></div>

        <div class="cash-highlight">
            <div class="label">VENTAS EN EFECTIVO</div>
            <div class="amount">${{ number_format((float) data_get($resumen, 'ventas_efectivo', 0), 2) }}</div>
            <div class="muted center">Incluye la parte en efectivo de pagos mixtos.</div>
        </div>

        <section>
            <div class="section-title">RESUMEN DE VENTAS</div>
            <div class="row"><span>Pagos registrados</span><strong>{{ number_format((int) data_get($resumen, 'total_pagos', 0)) }}</strong></div>
            <div class="row"><span>Ventas totales</span><strong>${{ number_format((float) data_get($resumen, 'total_ventas', 0), 2) }}</strong></div>
            <div class="row"><span>Ventas en efectivo</span><strong>${{ number_format((float) data_get($resumen, 'ventas_efectivo', 0), 2) }}</strong></div>
            <div class="row"><span>Ventas otros metodos</span><strong>${{ number_format((float) data_get($resumen, 'ventas_otros_metodos', 0), 2) }}</strong></div>
            <div class="row"><span>Devoluciones efectivo</span><strong>-${{ number_format((float) data_get($resumen, 'devoluciones_efectivo', 0), 2) }}</strong></div>
            <div class="row total-row"><span>Efectivo neto por ventas</span><strong>${{ number_format((float) data_get($resumen, 'efectivo_neto_ventas', 0), 2) }}</strong></div>
        </section>

        <section>
            <div class="section-title">VENTAS POR METODO</div>
            @forelse (data_get($resumen, 'metodos', collect()) as $metodo)
                <div class="row">
                    <span>{{ $metodo->nombre }} ({{ (int) $metodo->operaciones }})</span>
                    <strong>${{ number_format((float) $metodo->total, 2) }}</strong>
                </div>
            @empty
                <div class="muted center">Sin ventas registradas.</div>
            @endforelse
        </section>

        <div class="separator"></div>

        <section>
            <div class="section-title">ARQUEO DE EFECTIVO</div>
            <div class="row"><span>Fondo inicial</span><strong>${{ number_format((float) data_get($resumen, 'fondo_inicial', 0), 2) }}</strong></div>
            <div class="row"><span>+ Ventas efectivo</span><strong>${{ number_format((float) data_get($resumen, 'ventas_efectivo', 0), 2) }}</strong></div>
            <div class="row"><span>+ Entradas</span><strong>${{ number_format((float) data_get($resumen, 'entradas_efectivo', 0), 2) }}</strong></div>
            <div class="row"><span>- Salidas / gastos</span><strong>${{ number_format((float) data_get($resumen, 'salidas_efectivo', 0), 2) }}</strong></div>
            <div class="row"><span>- Devoluciones</span><strong>${{ number_format((float) data_get($resumen, 'devoluciones_efectivo', 0), 2) }}</strong></div>
            @if (abs($otrosAjustes) >= 0.01)
                <div class="row"><span>Otros ajustes</span><strong>{{ $otrosAjustes >= 0 ? '+' : '-' }}${{ number_format(abs($otrosAjustes), 2) }}</strong></div>
            @endif
            <div class="row total-row"><span>EFECTIVO ESPERADO</span><strong>${{ number_format((float) data_get($resumen, 'efectivo_esperado', 0), 2) }}</strong></div>
            <div class="row"><span>Efectivo contado</span><strong>{{ data_get($resumen, 'efectivo_contado') === null ? 'Pendiente' : '$'.number_format((float) data_get($resumen, 'efectivo_contado'), 2) }}</strong></div>
            <div class="row"><span>Diferencia</span><strong>{{ $diferencia === null ? 'Pendiente' : (($diferencia >= 0 ? '+' : '-').'$'.number_format(abs((float) $diferencia), 2)) }}</strong></div>
        </section>

        @if ($movimientos->isNotEmpty())
            <div class="separator"></div>
            <section>
                <div class="section-title">MOVIMIENTOS DE CAJA</div>
                @foreach ($movimientos as $movimiento)
                    @continue(in_array($movimiento->tipo, ['APERTURA', 'CORTE'], true))
                    <div class="row">
                        <span>{{ $movimiento->tipo }} · {{ $movimiento->concepto }}</span>
                        <strong>${{ number_format((float) $movimiento->monto, 2) }}</strong>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($caja->observaciones)
            <div class="notes"><strong>OBSERVACIONES:</strong> {{ $caja->observaciones }}</div>
        @endif

        <div class="separator"></div>
        <footer class="center muted">
            Generado {{ now()->format('d/m/Y H:i:s') }}<br>
            Documento de control interno · Restaurante Restaurante Demo
        </footer>
    </main>

    <div class="actions">
        <button type="button" onclick="window.print()">Imprimir corte</button>
        <a href="{{ route('caja.index', ['current_team' => $currentTeam]) }}">Volver a caja</a>
    </div>

    @include('partials.browser-autoprint', [
        'enabled' => $autoprint,
        'printKey' => 'caja-corte-'.$caja->id.'-'.$caja->cerrada_at?->timestamp,
        'delay' => 300,
    ])
</body>
</html>
