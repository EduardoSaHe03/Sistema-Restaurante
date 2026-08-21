<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $titulo ?? 'Ticket administrativo' }}</title>
        <style>
            * { box-sizing: border-box; }
            body {
                margin: 0;
                background: #f5f7fb;
                color: #111827;
                font-family: Arial, sans-serif;
                font-size: 12px;
            }
            .ticket {
                width: min(420px, 100%);
                min-height: 100vh;
                margin: 0 auto;
                background: #fff;
                padding: 18px;
            }
            .logo {
                display: block;
                width: 72px;
                height: 72px;
                object-fit: contain;
                margin: 0 auto 8px;
                background: #000;
                border-radius: 8px;
            }
            h1, h2, p { margin: 0; }
            h1 { text-align: center; font-size: 18px; }
            h2 {
                margin-top: 14px;
                border-top: 1px dashed #9ca3af;
                padding-top: 8px;
                font-size: 13px;
                text-transform: uppercase;
            }
            .center { text-align: center; }
            .muted { color: #64748b; }
            .row {
                display: flex;
                justify-content: space-between;
                gap: 10px;
                padding: 3px 0;
            }
            .row span:first-child { overflow-wrap: anywhere; }
            .row strong {
                flex: 0 0 auto;
                max-width: 46%;
                text-align: right;
                overflow-wrap: anywhere;
            }
            .meta {
                margin-top: 12px;
                border-top: 1px solid #e5e7eb;
                border-bottom: 1px solid #e5e7eb;
                padding: 8px 0;
            }
            .section { margin-top: 8px; }
            .footer {
                margin-top: 14px;
                border-top: 1px dashed #9ca3af;
                padding-top: 8px;
                text-align: center;
            }
            .actions {
                display: flex;
                gap: 8px;
                margin-top: 16px;
            }
            button {
                flex: 1;
                border: 0;
                border-radius: 8px;
                background: #10264a;
                color: #fff;
                cursor: pointer;
                font-size: 14px;
                font-weight: 800;
                padding: 12px;
            }
            @media print {
                body { background: white; }
                .ticket { width: 80mm; min-height: auto; padding: 7mm; }
                .actions { display: none; }
            }
        </style>
    </head>
    <body>
        <main class="ticket">
            <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="logo">
            <h1>Restaurante Restaurante Demo</h1>
            <p class="center"><strong>{{ $titulo ?? 'Ticket administrativo' }}</strong></p>
            @if (! empty($subtitulo))
                <p class="center muted">{{ $subtitulo }}</p>
            @endif

            @if (! empty($meta))
                <section class="meta">
                    @foreach ($meta as $label => $valor)
                        <div class="row">
                            <span>{{ $label }}</span>
                            <strong>{{ $valor }}</strong>
                        </div>
                    @endforeach
                </section>
            @endif

            @foreach (($secciones ?? []) as $seccion)
                <section class="section">
                    @if (! empty($seccion['titulo']))
                        <h2>{{ $seccion['titulo'] }}</h2>
                    @endif
                    @forelse (($seccion['filas'] ?? []) as $fila)
                        <div class="row">
                            <span>{{ $fila[0] ?? '' }}</span>
                            <strong>{{ $fila[1] ?? '' }}</strong>
                        </div>
                    @empty
                        <p class="muted">Sin datos.</p>
                    @endforelse
                </section>
            @endforeach

            @if (! empty($pie))
                <p class="footer muted">{{ $pie }}</p>
            @endif

            <div class="actions">
                <button type="button" onclick="window.print()">Imprimir</button>
                <button type="button" onclick="window.close()">Cerrar</button>
            </div>
        </main>

        @include('partials.browser-autoprint', [
            'enabled' => $autoprint ?? false,
            'printKey' => 'ticket-generico-'.md5($titulo.request()->fullUrl()),
            'delay' => 250,
        ])
    </body>
</html>
