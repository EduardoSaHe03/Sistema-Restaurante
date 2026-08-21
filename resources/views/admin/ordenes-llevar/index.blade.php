<x-layouts::app :title="'Órdenes para llevar'">
    @php
        $currentTeam = request()->route('current_team');
        $estadoLabels = [
            'PENDIENTE' => 'PENDIENTE',
            'EN_PREPARACION' => 'EN PREPARACIÓN',
            'LISTA' => 'LISTA PARA ENTREGA',
            'EN_ENTREGA' => 'EN ENTREGA',
            'ENTREGADA' => 'ENTREGADA',
            'CANCELADA' => 'CANCELADA',
        ];
        $estadoClass = [
            'PENDIENTE' => 'takeout-status pending',
            'EN_PREPARACION' => 'takeout-status preparing',
            'LISTA' => 'takeout-status ready',
            'EN_ENTREGA' => 'takeout-status delivery',
            'ENTREGADA' => 'takeout-status delivered',
            'CANCELADA' => 'takeout-status cancelled',
        ];
    @endphp

    <style>
        .takeout-page{max-width:1500px;margin:0 auto;padding:18px 14px 34px;color:#10264a}
        .takeout-head,.takeout-panel,.takeout-card,.takeout-metric{background:#fff;border:1px solid #d9e5f3;border-radius:16px;box-shadow:0 16px 42px rgba(16,38,74,.08)}
        .takeout-head{padding:22px;display:flex;gap:18px;align-items:center;justify-content:space-between;flex-wrap:wrap}
        .takeout-title{font-size:clamp(26px,3vw,40px);font-weight:950;line-height:1;color:#10264a}.takeout-sub{margin-top:8px;color:#607596;font-weight:700}
        .takeout-new{display:inline-flex;align-items:center;justify-content:center;min-height:52px;padding:0 22px;border:0;border-radius:13px;background:#10264a;color:white;font-weight:950;font-size:14px;letter-spacing:.02em;cursor:pointer;box-shadow:0 12px 26px rgba(16,38,74,.22)}
        .takeout-metrics{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-top:14px}.takeout-metric{padding:15px}.takeout-metric small{display:block;color:#7285a3;font-size:11px;font-weight:900;text-transform:uppercase}.takeout-metric strong{display:block;margin-top:6px;font-size:30px;font-weight:950}
        .takeout-panel{margin-top:14px;padding:14px}.takeout-filters{display:grid;grid-template-columns:minmax(200px,1fr) 190px 170px auto;gap:9px}.takeout-input{width:100%;min-height:44px;border:1px solid #cad8ea;border-radius:11px;padding:0 12px;background:#fbfdff;color:#10264a;font-weight:750}.takeout-filter-btn{border:0;border-radius:11px;background:#2e7d5b;color:#fff;font-weight:900;padding:0 18px;cursor:pointer}.takeout-clear{display:inline-flex;align-items:center;justify-content:center;border:1px solid #cad8ea;border-radius:11px;padding:0 14px;color:#154a9a;font-weight:900;text-decoration:none;background:white}
        .takeout-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px}.takeout-card{padding:17px;display:flex;flex-direction:column;min-height:330px}.takeout-card-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}.takeout-folio{font-size:21px;font-weight:950}.takeout-time{font-size:12px;font-weight:850;color:#7486a3}.takeout-client{margin-top:14px;font-size:18px;font-weight:950}.takeout-address,.takeout-phone{margin-top:4px;color:#5f7395;font-weight:750;overflow-wrap:anywhere}.takeout-items{margin-top:12px;padding:10px 11px;background:#f7faff;border-radius:11px;color:#324f78;font-size:13px;font-weight:800;line-height:1.55;min-height:72px}.takeout-total{display:flex;justify-content:space-between;align-items:center;margin-top:12px;font-weight:950;font-size:18px}.takeout-badges{display:flex;flex-wrap:wrap;gap:6px;margin-top:11px}.takeout-status{display:inline-flex;border-radius:999px;padding:6px 9px;font-size:10px;font-weight:950;letter-spacing:.03em}.pending{background:#fff5d6;color:#8a5a00}.preparing{background:#eaf2ff;color:#154a9a}.ready{background:#e5f8ef;color:#0b734e}.delivery{background:#eee9ff;color:#5b3db0}.delivered{background:#ecf8f2;color:#257254}.cancelled{background:#feecec;color:#b42318}.paid{background:#e5f8ef;color:#0b734e}.unpaid{background:#fff1dc;color:#9b5a00}.takeout-actions{display:flex;gap:8px;margin-top:auto;padding-top:14px}.takeout-view{flex:1;display:inline-flex;align-items:center;justify-content:center;min-height:43px;border-radius:11px;background:#10264a;color:#fff;text-decoration:none;font-weight:950}.takeout-printed{font-size:11px;font-weight:850;color:#2e7d5b;margin-top:8px}.takeout-empty{text-align:center;padding:50px 18px;color:#667b9d;font-weight:800}.takeout-pages{margin-top:14px;display:flex;justify-content:space-between;gap:10px}.takeout-pages a,.takeout-pages span{padding:10px 16px;border-radius:10px;border:1px solid #d5e1f0;background:#fff;color:#154a9a;text-decoration:none;font-weight:900}.takeout-pages span{opacity:.45}
        @media(max-width:1100px){.takeout-metrics{grid-template-columns:repeat(3,1fr)}.takeout-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:760px){.takeout-metrics{grid-template-columns:repeat(2,1fr)}.takeout-grid{grid-template-columns:1fr}.takeout-filters{grid-template-columns:1fr}.takeout-new{width:100%}}
    </style>

    <div class="takeout-page" id="takeout-panel" data-status-url="{{ route('admin.ordenes-llevar.estado', ['current_team' => $currentTeam]) }}" data-signature="{{ $signature }}">
        <section class="takeout-head">
            <div>
                <div style="font-size:11px;font-weight:950;color:#6d82a5;text-transform:uppercase;letter-spacing:.08em">Operación del administrador</div>
                <h1 class="takeout-title">Órdenes para llevar</h1>
                <p class="takeout-sub">Pedidos a domicilio, cocina/barra, cobro, ticket del repartidor y seguimiento de entrega.</p>
            </div>
            <form method="POST" action="{{ route('admin.ordenes-llevar.create', ['current_team' => $currentTeam]) }}">
                @csrf
                <button type="submit" class="takeout-new">+ NUEVA ORDEN PARA LLEVAR</button>
            </form>
        </section>

        <section class="takeout-metrics">
            <div class="takeout-metric"><small>Pendientes</small><strong id="metric-pendientes">{{ $metricas['pendientes'] }}</strong></div>
            <div class="takeout-metric"><small>En preparación</small><strong id="metric-preparacion">{{ $metricas['preparacion'] }}</strong></div>
            <div class="takeout-metric"><small>Listas</small><strong id="metric-listas">{{ $metricas['listas'] }}</strong></div>
            <div class="takeout-metric"><small>Por cobrar</small><strong id="metric-cobrar">{{ $metricas['por_cobrar'] }}</strong></div>
            <div class="takeout-metric"><small>Entregadas hoy</small><strong id="metric-entregadas">{{ $metricas['entregadas_hoy'] }}</strong></div>
        </section>

        <section class="takeout-panel">
            <form method="GET" class="takeout-filters">
                <input class="takeout-input" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar folio, cliente, teléfono o calle">
                <select class="takeout-input" name="estado">
                    <option value="">Todos los estados</option>
                    @foreach ($estadoLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('estado') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select class="takeout-input" name="pago">
                    <option value="">Todos los pagos</option>
                    <option value="PENDIENTE" @selected(request('pago') === 'PENDIENTE')>Pendiente de pago</option>
                    <option value="PAGADO" @selected(request('pago') === 'PAGADO')>Pagado</option>
                </select>
                <div style="display:flex;gap:7px">
                    <button class="takeout-filter-btn" type="submit">FILTRAR</button>
                    <a class="takeout-clear" href="{{ route('admin.ordenes-llevar.index', ['current_team' => $currentTeam]) }}">LIMPIAR</a>
                </div>
            </form>
        </section>

        <section class="takeout-grid">
            @forelse ($ordenes as $orden)
                @php
                    $entrega = $orden->entrega;
                    $estado = $entrega?->estado_entrega ?? 'PENDIENTE';
                    $pagado = (float) $orden->pagos->where('estado', 'REGISTRADO')->sum('total_pagado');
                    $pagoCompleto = max(0, (float) $orden->total - $pagado) <= 0.009 && (float) $orden->total > 0;
                    $activos = $orden->detalles->where('estado', '!=', 'CANCELADO');
                    $lineas = $activos->take(4);
                @endphp
                <article class="takeout-card">
                    <div class="takeout-card-top">
                        <div class="takeout-folio">{{ $orden->folio }}</div>
                        <div class="takeout-time">{{ $orden->created_at?->format('d/m/Y g:i A') }}</div>
                    </div>
                    <div class="takeout-client">{{ $orden->cliente_nombre ?: 'Cliente sin nombre' }}</div>
                    @if ($orden->cliente_telefono)<div class="takeout-phone">{{ $orden->cliente_telefono }}</div>@endif
                    <div class="takeout-address">{{ $entrega?->calle }} #{{ $entrega?->numero }}</div>
                    <div class="takeout-items">
                        @foreach ($lineas as $detalle)
                            <div>{{ (int) $detalle->cantidad }} × {{ $detalle->producto?->nombre }}</div>
                        @endforeach
                        @if ($activos->count() > 4)<div>+ {{ $activos->count() - 4 }} producto(s) más</div>@endif
                    </div>
                    <div class="takeout-total"><span>Total</span><span>${{ number_format((float) $orden->total, 2) }}</span></div>
                    <div class="takeout-badges">
                        <span class="{{ $estadoClass[$estado] ?? 'takeout-status pending' }}">{{ $estadoLabels[$estado] ?? $estado }}</span>
                        <span class="takeout-status {{ $pagoCompleto ? 'paid' : 'unpaid' }}">{{ $pagoCompleto ? 'PAGADO' : 'PENDIENTE DE PAGO' }}</span>
                    </div>
                    @if (($entrega?->ticket_repartidor_impresiones_count ?? 0) > 0)
                        <div class="takeout-printed">✓ TICKET IMPRESO · {{ $entrega->ticket_repartidor_impreso_at?->format('d/m/Y g:i A') }}</div>
                    @endif
                    <div class="takeout-actions">
                        <a class="takeout-view" href="{{ route('admin.ordenes-llevar.show', ['current_team' => $currentTeam, 'orden' => $orden]) }}">VER ORDEN</a>
                    </div>
                </article>
            @empty
                <div class="takeout-panel takeout-empty" style="grid-column:1/-1">
                    No hay órdenes para llevar con estos filtros.
                </div>
            @endforelse
        </section>

        <div class="takeout-pages">
            @if ($ordenes->previousPageUrl())<a href="{{ $ordenes->previousPageUrl() }}">← Anterior</a>@else<span>← Anterior</span>@endif
            @if ($ordenes->nextPageUrl())<a href="{{ $ordenes->nextPageUrl() }}">Siguiente →</a>@else<span>Siguiente →</span>@endif
        </div>
    </div>

    <script>
        (() => {
            const root = document.getElementById('takeout-panel');
            if (!root) return;
            let signature = root.dataset.signature || '';
            let busy = false;
            let realtimeBound = false;
            let pollTimer = null;
            const fallbackRefreshMs = @json((int) config('restaurant_realtime.fallback_poll_ms', 12000));
            const safetyRefreshMs = @json((int) config('restaurant_realtime.safety_poll_ms', 60000));
            const check = async () => {
                if (busy || document.hidden) return;
                busy = true;
                try {
                    const response = await fetch(root.dataset.statusUrl, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, cache: 'no-store'});
                    if (!response.ok) return;
                    const data = await response.json();
                    const m = data.metricas || {};
                    document.getElementById('metric-pendientes').textContent = m.pendientes ?? 0;
                    document.getElementById('metric-preparacion').textContent = m.preparacion ?? 0;
                    document.getElementById('metric-listas').textContent = m.listas ?? 0;
                    document.getElementById('metric-cobrar').textContent = m.por_cobrar ?? 0;
                    document.getElementById('metric-entregadas').textContent = m.entregadas_hoy ?? 0;
                    if (signature && data.signature && data.signature !== signature) {
                        window.location.reload();
                    }
                    signature = data.signature || signature;
                } catch (_) {
                    // El panel conserva la información visible si la red local falla temporalmente.
                } finally {
                    busy = false;
                }
            };
            const realtimeConnected = () => Boolean(window.restaurantRealtimeConnected?.());
            const bindRealtime = () => {
                if (realtimeBound || !window.Echo) return false;
                try {
                    const listen = window.restaurantRealtimeListen || ((channel, event, scope, handler) => {
                        window.Echo.channel(channel).listen(event, handler);
                    });

                    listen('restaurant.takeout', '.restaurant.updated', 'admin-takeout-index', () => check());
                    realtimeBound = true;
                    return true;
                } catch (_) {
                    return false;
                }
            };
            const schedulePanelPoll = () => {
                if (pollTimer) clearTimeout(pollTimer);
                const delay = realtimeConnected() ? safetyRefreshMs : fallbackRefreshMs;
                pollTimer = setTimeout(async () => {
                    if (!document.hidden) {
                        await check();
                    }
                    schedulePanelPoll();
                }, delay);
            };
            window.addEventListener('restaurant:realtime-state', (event) => {
                bindRealtime();
                if (event.detail?.connected) check();
                schedulePanelPoll();
            });
            bindRealtime();
            setTimeout(bindRealtime, 1200);
            schedulePanelPoll();
        })();
    </script>
</x-layouts::app>
