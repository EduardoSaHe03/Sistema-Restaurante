<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Ticket {{ $ticket->folio }}</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; background: #eef4fb; color: #10264a; }
            main { max-width: 380px; margin: 24px auto; background: #fff; border-radius: 16px; padding: 18px; box-shadow: 0 18px 54px rgba(16,38,74,.16); }
            .logo { display: block; width: 92px; height: 92px; object-fit: contain; background: #000; border-radius: 12px; padding: 6px; margin: 0 auto 12px; }
            h1 { margin: 0; text-align: center; font-size: 22px; }
            .muted { color: #52698f; font-size: 12px; font-weight: 700; text-align: center; }
            .row { display: flex; justify-content: space-between; gap: 12px; border-top: 1px solid #d9e5f3; padding: 8px 0; font-size: 13px; }
            .row strong { font-size: 14px; }
            .total { font-size: 24px; font-weight: 900; }
            button { width: 100%; border: 0; border-radius: 12px; background: #10264a; color: white; padding: 14px; font-weight: 900; margin-top: 14px; }
            @media print { body { background: white; } main { margin: 0; box-shadow: none; border-radius: 0; max-width: none; } button { display: none; } }
        </style>
    </head>
    <body>
        <main>
            <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="logo">
            <h1>Restaurante Restaurante Demo</h1>
            <div class="muted">Ticket {{ $ticket->folio }}</div>
            <div class="muted">{{ $ticket->tipo }}{{ $ticket->observaciones ? ' - '.$ticket->observaciones : '' }}</div>
            <div class="muted">
                {{ $ticket->orden?->etiquetaUbicacion() ?? 'Sin orden' }} - {{ $ticket->impreso_at?->format('Y-m-d H:i') }}
            </div>

            <section style="margin-top: 14px;">
                @foreach (data_get($ticket->contenido, 'items', []) as $item)
                    <div class="row">
                        <div>
                            <strong>{{ $item['cantidad'] }}x {{ $item['producto'] }}</strong>
                            @foreach (($item['opciones'] ?? []) as $opcion)
                                <div class="muted" style="text-align:left">{{ $opcion['modificador'] ?? 'Opcion' }}: {{ $opcion['opcion'] ?? '' }}</div>
                            @endforeach
                            @if (! empty($item['nota']))
                                <div class="muted" style="text-align:left">{{ $item['nota'] }}</div>
                            @endif
                        </div>
                        <strong>${{ number_format((float) $item['total'], 2) }}</strong>
                    </div>
                @endforeach
            </section>

            <section>
                <div class="row"><span>Subtotal</span><strong>${{ number_format((float) data_get($ticket->contenido, 'totales.subtotal', 0), 2) }}</strong></div>
                @if ((float) data_get($ticket->contenido, 'totales.descuento', 0) > 0)
                    <div class="row"><span>Descuento</span><strong>-${{ number_format((float) data_get($ticket->contenido, 'totales.descuento', 0), 2) }}</strong></div>
                @endif
                @if ((float) data_get($ticket->contenido, 'totales.propina', 0) > 0)
                    <div class="row"><span>Propina</span><strong>${{ number_format((float) data_get($ticket->contenido, 'totales.propina', 0), 2) }}</strong></div>
                @endif
                <div class="row total"><span>Total</span><strong>${{ number_format((float) data_get($ticket->contenido, 'totales.total', 0), 2) }}</strong></div>
                <div class="row"><span>Pagado</span><strong>${{ number_format((float) data_get($ticket->contenido, 'totales.pagado_en_ticket', 0), 2) }}</strong></div>
                <div class="row"><span>Cambio</span><strong>${{ number_format((float) data_get($ticket->contenido, 'totales.cambio', 0), 2) }}</strong></div>
            </section>

            <button onclick="window.print()">Imprimir ticket</button>
        </main>

        @include('partials.browser-autoprint', [
            'enabled' => request()->boolean('autoprint'),
            'printKey' => 'caja-ticket-'.$ticket->id,
            'delay' => 250,
        ])
    </body>
</html>
