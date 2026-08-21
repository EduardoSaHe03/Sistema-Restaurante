@extends('layouts.tablet', [
    'title' => 'Salida de cocina',
    'showHeader' => false,
    'htmlClass' => '',
    'bodyClass' => 'min-h-screen bg-[#F7F3EA] text-[#263238] antialiased',
    'mainClass' => 'min-h-screen px-2 py-2 md:px-3',
])

@section('content')
    @php
        $currentTeam = request()->route('current_team');
        $signature = $grupos
            ->map(fn ($detalles, $key) => $key.':'.$detalles->pluck('id')->implode('-').':'.$detalles->pluck('estado')->implode('-').':'.$detalles->pluck('listo_at')->implode('-'))
            ->implode('|');
    @endphp

    <section
        data-salida-root
        data-salida-signature="{{ md5($signature) }}"
        class="flex h-[calc(100dvh-16px)] flex-col overflow-hidden rounded-lg border border-[#D9DED9] bg-white shadow-[0_18px_44px_rgba(23,63,53,0.14)]"
    >
        <header class="sticky top-0 z-20 flex min-h-16 flex-wrap items-center gap-3 border-b border-[#D9DED9] bg-[#173F35] px-4 py-3 text-white">
            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-black leading-tight">Salida de cocina</h1>
                <p class="text-xs font-bold uppercase text-white/75">{{ $grupos->flatten(1)->count() }} producto(s) listos para entregar</p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="h-10 rounded-lg border border-white/20 px-3 text-sm font-black active:scale-95">Salir</button>
            </form>
        </header>

        @if ($grupos->isEmpty())
            <div class="grid min-h-0 flex-1 place-items-center p-6 text-center">
                <div>
                    <div class="text-2xl font-black text-[#263238]">No hay productos listos.</div>
                    <div class="mt-2 text-sm font-bold text-[#60716D]">Los productos completados por cocina apareceran aqui automaticamente.</div>
                </div>
            </div>
        @else
            <div class="min-h-0 flex-1 overflow-y-auto p-3">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($grupos as $detalles)
                        @php
                            $orden = $detalles->first()->orden;
                            $ubicacion = $orden->etiquetaUbicacion();
                            $listos = $detalles->count();
                            $totalOrden = $orden->detalles()->where('estado', '!=', 'CANCELADO')->count();
                            $completa = $totalOrden > 0 && $listos === $totalOrden;
                        @endphp

                        <article class="overflow-hidden rounded-lg border border-[#D9DED9] bg-white shadow-sm">
                            <header class="border-b border-[#D9DED9] bg-[#F7F3EA] px-3 py-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-xs font-black uppercase text-[#173F35]">{{ $completa ? 'Comanda completa' : 'Parcialmente lista' }}</div>
                                        <div class="mt-1 text-2xl font-black text-[#263238]">{{ $ubicacion }}</div>
                                    </div>
                                    <div class="text-right text-xs font-black text-[#60716D]">
                                        <div>{{ $orden->folio }}</div>
                                        <div>{{ $orden->mesero?->name ?? 'Sin mesero' }}</div>
                                    </div>
                                </div>
                            </header>

                            <div class="divide-y divide-[#D9DED9]">
                                @foreach ($detalles as $detalle)
                                    @php
                                        $formId = 'salida-entregar-'.$detalle->id;
                                        $inicio = $detalle->listo_at?->timestamp ?? $detalle->updated_at?->timestamp ?? time();
                                    @endphp

                                    <div class="grid cursor-pointer select-none grid-cols-[42px_1fr_auto] gap-2 px-3 py-3" data-salida-double-submit="{{ $formId }}">
                                        <div class="text-xl font-black text-[#173F35]">{{ (int) $detalle->cantidad }}x</div>
                                        <div class="min-w-0">
                                            <div class="break-words text-base font-black leading-tight text-[#263238]">{{ $detalle->producto?->nombre }}</div>
                                            @if (! empty($detalle->modificadores_resumen))
                                                <div class="mt-1 space-y-0.5 text-xs font-bold text-[#60716D]">
                                                    @foreach ($detalle->modificadores_resumen as $modificador)
                                                        <div>{{ $modificador['modificador'] ?? 'Opcion' }}: {{ $modificador['opcion'] ?? '' }}</div>
                                                    @endforeach
                                                </div>
                                            @endif
                                            @if ($detalle->observaciones)
                                                <div class="mt-1 break-words rounded-md bg-amber-50 px-2 py-1 text-xs font-black text-amber-700">{{ $detalle->observaciones }}</div>
                                            @endif
                                        </div>
                                        <div class="text-right">
                                            <div class="rounded-full bg-[#2E7D5B] px-2 py-1 text-xs font-black uppercase text-white">Listo</div>
                                            <div class="mt-1 text-xs font-black text-[#60716D]" data-salida-timer data-start-ts="{{ $inicio }}">00:00</div>
                                        </div>
                                    </div>

                                    <form id="{{ $formId }}" method="POST" action="{{ route('salida-cocina.detalles.entregar', ['current_team' => $currentTeam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="hidden">
                                        @csrf
                                    </form>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <script>
        (function () {
            const root = document.querySelector('[data-salida-root]');
            let polling = false;
            let websocketConnected = Boolean(window.restaurantRealtimeConnected?.());
            let realtimeBound = false;
            let pollTimer = null;
            const fallbackRefreshMs = @json((int) config('restaurant_realtime.fallback_poll_ms', 12000));
            const safetyRefreshMs = @json((int) config('restaurant_realtime.safety_poll_ms', 60000));

            function elapsed(seconds) {
                const minutes = Math.floor(Math.max(0, seconds) / 60);
                const remainder = Math.max(0, seconds) % 60;

                return String(minutes).padStart(2, '0') + ':' + String(remainder).padStart(2, '0');
            }

            function updateTimers() {
                const now = Math.floor(Date.now() / 1000);

                document.querySelectorAll('[data-salida-timer]').forEach(function (timer) {
                    timer.textContent = elapsed(now - Number(timer.dataset.startTs || now));
                });
            }

            function bindDoubleSubmit() {
                document.querySelectorAll('[data-salida-double-submit]').forEach(function (element) {
                    if (element.dataset.salidaBound === '1') {
                        return;
                    }

                    element.dataset.salidaBound = '1';
                    let lastTap = 0;
                    const submit = function (event) {
                        event.preventDefault();
                        document.getElementById(element.dataset.salidaDoubleSubmit || '')?.submit();
                    };

                    element.addEventListener('dblclick', submit);
                    element.addEventListener('touchend', function (event) {
                        const now = Date.now();

                        if (lastTap && now - lastTap < 420) {
                            submit(event);
                        }

                        lastTap = now;
                    }, { passive: false });
                });
            }

            function updateFrom(nextRoot) {
                if (! root || ! nextRoot) {
                    return;
                }

                root.innerHTML = nextRoot.innerHTML;
                root.dataset.salidaSignature = nextRoot.dataset.salidaSignature || '';
                bindDoubleSubmit();
                updateTimers();
            }

            async function poll() {
                if (polling || ! root) {
                    return;
                }

                polling = true;

                try {
                    const currentSignature = root.dataset.salidaSignature || '';
                    const response = await fetch(location.href, { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });

                    if (! response.ok) {
                        return;
                    }

                    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const nextRoot = doc.querySelector('[data-salida-root]');

                    if (nextRoot && (nextRoot.dataset.salidaSignature || '') !== currentSignature) {
                        updateFrom(nextRoot);
                    }
                } finally {
                    polling = false;
                }
            }

            function realtimeConnected() {
                return Boolean(window.restaurantRealtimeConnected?.());
            }

            function bindRealtime() {
                if (realtimeBound || !window.Echo) {
                    return false;
                }

                try {
                    const listen = window.restaurantRealtimeListen || function (channel, event, scope, handler) {
                        window.Echo.channel(channel).listen(event, handler);
                    };

                    listen('kds.SALIDA', '.kds.updated', 'kds-salida', function () {
                        websocketConnected = realtimeConnected();
                        poll();
                    });

                    realtimeBound = true;
                    websocketConnected = realtimeConnected();
                    return true;
                } catch (error) {
                    websocketConnected = false;
                    return false;
                }
            }

            function scheduleFallbackPoll() {
                if (pollTimer) {
                    clearTimeout(pollTimer);
                }

                const delay = realtimeConnected() ? safetyRefreshMs : fallbackRefreshMs;
                pollTimer = setTimeout(async function () {
                    websocketConnected = realtimeConnected();
                    if (!document.hidden) {
                        await poll();
                    }
                    scheduleFallbackPoll();
                }, delay);
            }

            window.addEventListener('restaurant:realtime-state', function (event) {
                websocketConnected = Boolean(event.detail?.connected);
                bindRealtime();
                if (websocketConnected) {
                    poll();
                }
                scheduleFallbackPoll();
            });

            bindDoubleSubmit();
            updateTimers();
            setInterval(function () {
                if (!document.hidden) {
                    updateTimers();
                }
            }, 1000);
            bindRealtime();
            setTimeout(bindRealtime, 1200);
            scheduleFallbackPoll();
        })();
    </script>
@endsection
