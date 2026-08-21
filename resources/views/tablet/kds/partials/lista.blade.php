@php
    $currentTeam = request()->route('current_team');
    $vistaActiva = in_array(request('vista', 'nuevas'), ['nuevas', 'preparacion', 'completadas'], true)
        ? request('vista', 'nuevas')
        : 'nuevas';
    $soloVisual = (bool) ($soloVisual ?? false);
    $routeName = request()->route()?->getName();
    $tabParams = ['current_team' => $currentTeam];
    $usaRutaEstacion = isset($stationRouteParam) && str_starts_with((string) $routeName, 'cocina.estacion');

    if ($usaRutaEstacion) {
        $tabParams['station'] = $stationRouteParam;
    }

    $tiempoObjetivoMinutos = (int) ($tiempoObjetivoMinutos ?? 15);
    $mostrarMapaTiemposCocina = in_array(strtoupper((string) $codigoEstacion), ['COCINA', 'ESTACION_1', 'ESTACION_2'], true);
    $tiempoCocinaEtiqueta = fn ($detalle) => (int) ($detalle->tiempo_servicio ?? 1) === 1 ? 'ENTRADA' : 'PLATILLO FUERTE';
    $tiempoCocinaOrden = fn ($detalle) => $mostrarMapaTiemposCocina
        ? ((int) ($detalle->tiempo_servicio ?? 1) === 1 ? 1 : 2)
        : 1;

    $tiempoMasViejo = fn ($detalles, $campos) => $detalles
        ->map(function ($detalle) use ($campos) {
            foreach ($campos as $campo) {
                if ($detalle->{$campo}) {
                    return $detalle->{$campo}->timestamp;
                }
            }

            return $detalle->created_at?->timestamp ?? PHP_INT_MAX;
        })
        ->min();

    $numeroComandaDelDia = function ($detalles): int {
        static $cache = [];

        $primerDetalle = $detalles->first();
        $fechaComanda = ($primerDetalle?->enviado_at ?? $primerDetalle?->created_at ?? now())->toDateString();
        $numeroEnvioActual = (int) ($primerDetalle?->numero_envio ?? 1);
        $cacheKey = $fechaComanda;

        if (! array_key_exists($cacheKey, $cache)) {
            $cache[$cacheKey] = \App\Models\OrdenDetalle::query()
                ->where(function ($query) use ($fechaComanda) {
                    $query
                        ->whereDate('enviado_at', $fechaComanda)
                        ->orWhere(function ($fallbackQuery) use ($fechaComanda) {
                            $fallbackQuery
                                ->whereNull('enviado_at')
                                ->whereDate('created_at', $fechaComanda);
                        });
                })
                ->get()
                ->groupBy(fn ($detalle) => $detalle->orden_id.'-'.((int) ($detalle->numero_envio ?? 1)))
                ->map(function ($grupo) {
                    $primero = $grupo->sortBy(fn ($detalle) => [
                        $detalle->enviado_at?->timestamp ?? $detalle->created_at?->timestamp ?? 0,
                        (int) $detalle->orden_id,
                        (int) ($detalle->numero_envio ?? 1),
                    ])->first();

                    return [
                        'orden_id' => (int) $primero->orden_id,
                        'numero_envio' => (int) ($primero->numero_envio ?? 1),
                        'timestamp' => $primero->enviado_at?->timestamp ?? $primero->created_at?->timestamp ?? 0,
                    ];
                })
                ->sortBy(fn ($item) => [$item['timestamp'], $item['orden_id'], $item['numero_envio']])
                ->values()
                ->mapWithKeys(fn ($item, $index) => [$item['orden_id'].'-'.$item['numero_envio'] => $index + 1])
                ->all();
        }

        return (int) ($cache[$cacheKey][((int) $primerDetalle?->orden_id).'-'.$numeroEnvioActual] ?? 1);
    };

    $gruposNuevos = $grupos
        ->map(fn ($detalles) => $detalles->filter(fn ($detalle) => $detalle->estado === 'ENVIADO')->values())
        ->filter(fn ($detalles) => $detalles->isNotEmpty())
        ->sortBy(fn ($detalles) => $tiempoMasViejo($detalles, ['enviado_at', 'created_at']));

    $gruposPreparacion = $grupos
        ->filter(function ($detalles) {
            $activos = $detalles->filter(fn ($detalle) => $detalle->estado !== 'CANCELADO');

            return $activos->isNotEmpty()
                && ! $activos->contains(fn ($detalle) => $detalle->estado === 'ENVIADO')
                && ! $activos->every(fn ($detalle) => in_array($detalle->estado, ['LISTO', 'ENTREGADO'], true));
        })
        ->filter(fn ($detalles) => $detalles->isNotEmpty())
        ->sortBy(fn ($detalles) => $tiempoMasViejo($detalles, ['preparacion_iniciada_at', 'aceptado_at', 'enviado_at', 'created_at']));

    $gruposCompletados = $grupos
        ->filter(function ($detalles) {
            $activos = $detalles->filter(fn ($detalle) => $detalle->estado !== 'CANCELADO');

            return $activos->isNotEmpty()
                && $activos->every(fn ($detalle) => in_array($detalle->estado, ['LISTO', 'ENTREGADO'], true));
        })
        ->sortByDesc(fn ($detalles) => $tiempoMasViejo($detalles, ['listo_at', 'updated_at', 'created_at']));

    $gruposVisibles = match ($vistaActiva) {
        'preparacion' => $gruposPreparacion,
        'completadas' => $gruposCompletados,
        default => $gruposNuevos,
    };
    $nuevasKeys = $gruposNuevos->keys()->values()->implode(',');
    $kdsSignature = $grupos
        ->map(fn ($detalles, $key) => $key.':'.$detalles->pluck('id')->implode('-').':'.$detalles->pluck('estado')->implode('-').':'.$detalles->sum(fn ($detalle) => (int) $detalle->cantidad))
        ->implode('|');
@endphp

<style>
    :root {
        --kds-navy: #071a3d;
        --kds-blue: #08265a;
        --kds-red: #C94C4C;
        --kds-green: #07915f;
        --kds-border: #d9e4ef;
    }

    .kds-board {
        display: grid;
        grid-template-columns: repeat(var(--kds-columns, 1), minmax(0, 1fr));
        align-items: start;
        gap: 0.45rem;
    }

    .kds-masonry-column {
        display: flex;
        min-width: 0;
        flex-direction: column;
        gap: 0.45rem;
    }

    .kds-card {
        display: flex;
        min-height: 0;
        flex-direction: column;
        width: 100%;
        max-height: calc(100dvh - 118px);
        overflow: hidden;
        break-inside: avoid;
    }

    .kds-word {
        overflow-wrap: anywhere;
        word-break: normal;
    }

    .kds-icon-line {
        stroke: currentColor;
        stroke-width: 2.2;
        stroke-linecap: round;
        stroke-linejoin: round;
        fill: none;
    }

    main > div[class*="emerald-500/15"],
    main > div[class*="red-500/15"] {
        position: fixed;
        left: 1rem;
        right: 1rem;
        top: 0.7rem;
        z-index: 60;
        margin: 0;
        padding: 0.55rem 1rem;
        opacity: 0.84;
        pointer-events: none;
    }

    .kds-alarm-flash {
        animation: kdsAlarmFlash 0.75s ease-in-out 2;
    }

    @keyframes kdsAlarmFlash {
        0%, 100% { box-shadow: 0 18px 48px rgba(33, 62, 97, 0.14); }
        50% { box-shadow: 0 0 0 5px rgba(220, 38, 38, 0.30), 0 18px 48px rgba(220, 38, 38, 0.24); }
    }

    .kds-scroll {
        scrollbar-color: #10264a #e5edf7;
        scrollbar-width: thin;
    }

    .kds-scroll::-webkit-scrollbar { height: 8px; width: 8px; }
    .kds-scroll::-webkit-scrollbar-thumb { background: #10264a; border-radius: 999px; }
    .kds-scroll::-webkit-scrollbar-track { background: #e5edf7; border-radius: 999px; }
</style>

<section
    id="kds-root"
    data-kds-root
    data-kds-new-groups="{{ $nuevasKeys }}"
    data-kds-signature="{{ md5($kdsSignature) }}"
    data-kds-station="{{ $codigoEstacion }}"
    class="flex h-screen flex-col overflow-hidden rounded-none border-0 bg-white shadow-none"
>
    <header class="sticky top-0 z-20 flex min-h-14 flex-wrap items-center gap-2 border-b border-[#d8e2ee] bg-white px-2 py-1 shadow-sm">
        <h1 class="min-w-[150px] max-w-[260px] truncate text-2xl font-extrabold leading-tight text-[#09172a] md:text-3xl">{{ $titulo }}</h1>

        <div class="grid min-w-[340px] flex-1 grid-cols-3 gap-1.5">
            <a
                href="{{ route($routeName, $tabParams + ['vista' => 'nuevas']) }}"
                class="flex h-12 items-center justify-center gap-2 rounded-lg px-2 shadow-sm active:scale-[0.98] {{ $vistaActiva === 'nuevas' ? 'bg-red-600 text-white' : 'border border-[#ccd7e6] bg-white text-[#09172a]' }}"
            >
                <span class="text-xs font-black uppercase md:text-sm">Nuevas</span>
                <span class="text-2xl font-black leading-none md:text-3xl">{{ $gruposNuevos->count() }}</span>
            </a>
            <a
                href="{{ route($routeName, $tabParams + ['vista' => 'preparacion']) }}"
                class="flex h-12 items-center justify-center gap-2 rounded-lg px-2 shadow-sm active:scale-[0.98] {{ $vistaActiva === 'preparacion' ? 'bg-[#10264a] text-white' : 'border border-[#ccd7e6] bg-white text-[#09172a]' }}"
            >
                <span class="text-xs font-black uppercase md:text-sm">En preparacion</span>
                <span class="text-2xl font-black leading-none md:text-3xl">{{ $gruposPreparacion->count() }}</span>
            </a>
            <a
                href="{{ route($routeName, $tabParams + ['vista' => 'completadas']) }}"
                class="flex h-12 items-center justify-center gap-2 rounded-lg px-2 shadow-sm active:scale-[0.98] {{ $vistaActiva === 'completadas' ? 'bg-emerald-700 text-white' : 'border border-[#ccd7e6] bg-white text-[#09172a]' }}"
            >
                <span class="text-xs font-black uppercase md:text-sm">Completadas</span>
                <span class="text-2xl font-black leading-none md:text-3xl">{{ $gruposCompletados->count() }}</span>
            </a>
        </div>

        @if (! $soloVisual)
            <button
                id="kds-alarm-toggle"
                type="button"
                class="h-11 shrink-0 rounded-lg border border-red-200 bg-red-50 px-3 text-[11px] font-black uppercase text-red-700 active:scale-95"
                data-kds-alarm-toggle
            >
                Activar alarma
            </button>
        @else
            <span class="h-11 shrink-0 rounded-lg border border-[#ccd7e6] bg-[#f8fbff] px-3 py-3 text-[11px] font-black uppercase text-[#31527f]">
                Solo visual
            </span>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="ml-auto">
            @csrf
            <button type="submit" class="grid h-10 w-10 place-items-center rounded-lg border border-transparent active:scale-95" aria-label="Salir">
                <span class="grid gap-0.5">
                    <span class="h-0.5 w-5 rounded-full bg-[#09172a]"></span>
                    <span class="h-0.5 w-5 rounded-full bg-[#09172a]"></span>
                    <span class="h-0.5 w-5 rounded-full bg-[#09172a]"></span>
                </span>
            </button>
        </form>
    </header>

    @if ($gruposVisibles->isEmpty())
        <div class="grid min-h-0 flex-1 place-items-center p-6 text-center">
            <div>
                <div class="text-2xl font-black text-[#09172a]">
                    {{ $vistaActiva === 'preparacion' ? 'No hay ordenes en preparacion.' : $vacio }}
                </div>
                <div class="mt-2 text-sm font-bold text-[#5a6e8d]">
                    {{ $vistaActiva === 'preparacion' ? 'Cuando tomes una comanda aparecera aqui, de la mas vieja a la mas nueva.' : 'Las comandas nuevas apareceran automaticamente.' }}
                </div>
            </div>
        </div>
    @else
        <div id="kds-pagination" class="{{ $gruposVisibles->count() <= 35 ? 'hidden' : '' }} flex h-8 items-center justify-between border-b border-[#d8e2ee] bg-[#f8fbff] px-2 text-[11px] font-black text-[#31527f]">
            <span id="kds-pagination-info">Comandas</span>
            <div class="flex items-center gap-2">
                <button id="kds-pagination-prev" type="button" class="h-6 rounded-md border border-[#ccd7e6] bg-white px-2 active:scale-95">Anterior</button>
                <span id="kds-pagination-page" class="min-w-16 text-center text-[#10264a]">1 / 1</span>
                <button id="kds-pagination-next" type="button" class="h-6 rounded-md border border-[#ccd7e6] bg-white px-2 active:scale-95">Siguiente</button>
            </div>
        </div>
        <section id="kds-board" class="kds-scroll kds-board min-h-0 flex-1 overflow-y-auto p-1.5 pb-4">
            @foreach ($gruposVisibles as $detalles)
                @php
                    $primerDetalle = $detalles->first();
                    $orden = $primerDetalle->orden;
                    $esNueva = $vistaActiva === 'nuevas';
                    $rutaAccion = $esNueva ? $rutaTomar : $rutaCompletar;
                    $usaAccionEstacion = str_contains((string) $rutaAccion, '.estacion.');
                    $textoAccion = $esNueva ? 'Tomar' : 'Completado';
                    $esCompletada = $vistaActiva === 'completadas';
                    $todoCancelado = $detalles->every(fn ($detalle) => $detalle->estado === 'CANCELADO');
                    $numeroEnvio = (int) $primerDetalle->numero_envio;
                    $esDomicilio = $orden->tipo_servicio === 'SERVICIO_A_DOMICILIO';
                    $esServicioRapido = $orden->tipo_servicio === 'PARA_LLEVAR';
                    $esCuentaSinMesa = $orden->mesa_id === null && $orden->tipo_servicio === 'COMER_EN_RESTAURANTE';
                    $folioCorto = $esDomicilio ? $orden->folio : 'Orden '.$numeroComandaDelDia($detalles);
                    $esParaLlevar = $esDomicilio || $esServicioRapido;
                    $ubicacionEtiqueta = $orden->mesa
                        ? 'Mesa '.$orden->mesa->numero
                        : ($esDomicilio
                            ? 'DOMICILIO'
                            : ($esServicioRapido ? 'SERVICIO RAPIDO' : ($esCuentaSinMesa ? 'CUENTA SIN MESA' : 'SIN MESA')));
                    $clasesTarjeta = $esParaLlevar
                        ? 'border-emerald-200 border-l-emerald-600 bg-emerald-50'
                        : ($esCuentaSinMesa
                            ? 'border-sky-200 border-l-sky-600 bg-sky-50'
                            : 'border-[#cfd9e6] bg-white '.($esNueva ? 'border-l-red-600' : 'border-l-[#10264a]'));
                    $esAmpliacionGrupo = $detalles->contains(fn ($detalle) => (bool) $detalle->es_ampliacion);
                    $cantidadProductos = $detalles->sum(fn ($detalle) => (int) $detalle->cantidad);
                    $inicioEspera = $tiempoMasViejo($detalles, $esNueva
                        ? ['enviado_at', 'created_at']
                        : ['preparacion_iniciada_at', 'aceptado_at', 'enviado_at', 'created_at']);
                    $lineasAgrupadas = $detalles
                        ->sortBy(fn ($detalle) => [
                            $tiempoCocinaOrden($detalle),
                            $detalle->estado === 'LISTO' ? 1 : 0,
                            (int) $detalle->id,
                        ])
                        ->values()
                        ->map(fn ($detalle) => (object) [
                            'detalle' => $detalle,
                            'cantidad' => (int) $detalle->cantidad,
                            'es_ampliacion' => (bool) $detalle->es_ampliacion,
                        ]);
                    $pendientesCount = $detalles->filter(fn ($detalle) => ! in_array($detalle->estado, ['LISTO', 'CANCELADO'], true))->sum(fn ($detalle) => (int) $detalle->cantidad);
                    $completadosCount = $detalles->filter(fn ($detalle) => $detalle->estado === 'LISTO')->sum(fn ($detalle) => (int) $detalle->cantidad);
                    $listaParaCerrar = ! $esNueva && ! $esCompletada && $pendientesCount === 0 && $completadosCount > 0;
                @endphp

                <article
                    data-kds-card
                    data-kds-order="{{ $loop->index }}"
                    @if (! $todoCancelado && ! $soloVisual && $esNueva) data-kds-tap-submit="kds-take-order-{{ $orden->id }}-{{ $numeroEnvio }}" @endif
                    class="kds-card min-w-0 rounded-lg border border-l-4 border-[#cfd9e6] bg-white p-2 shadow-[0_6px_14px_rgba(33,62,97,0.06)] {{ $clasesTarjeta }} {{ ! $todoCancelado && ! $soloVisual && $esNueva ? 'cursor-pointer select-none' : '' }}"
                >
                    @php
                        $stationBadges = $lineasAgrupadas
                            ->map(fn ($linea) => $linea->detalle->getAttribute('station_status')?->station)
                            ->filter()
                            ->map(fn ($station) => strtoupper((string) $station->codigo) === 'ESTACION_1' ? 'E1' : (strtoupper((string) $station->codigo) === 'ESTACION_2' ? 'E2' : $station->nombre))
                            ->unique()
                            ->values();
                        $estadoEtiqueta = $esCompletada ? 'OK' : ($esNueva ? 'Nueva' : 'Prep.');
                        $estadoBadgeClass = $esCompletada
                            ? 'bg-emerald-600 text-white'
                            : ($esNueva ? 'bg-red-600 text-white' : 'bg-[#071a3d] text-white');
                        $cantidadColor = $esCompletada ? 'text-emerald-600' : ($esNueva ? 'text-red-600' : 'text-[#071a3d]');
                        $horaCompletada = $esCompletada ? date('H:i', $tiempoMasViejo($detalles, ['listo_at', 'updated_at', 'created_at'])) : null;
                    @endphp

                    <header
                        class="{{ ! $soloVisual && ! $esNueva && ! $esCompletada ? 'cursor-pointer select-none' : '' }}"
                        @if (! $soloVisual && ! $esNueva && ! $esCompletada) data-kds-double-submit="kds-complete-order-{{ $orden->id }}-{{ $numeroEnvio }}" @endif
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex h-8 items-center gap-1 rounded-md px-2.5 text-sm font-black uppercase shadow-sm {{ $estadoBadgeClass }}">
                                        @if ($esCompletada)
                                            <span class="text-lg leading-none">&#10003;</span>
                                        @endif
                                        {{ $estadoEtiqueta }}
                                    </span>
                                    @if (! $esCompletada)
                                        @foreach ($stationBadges as $stationBadge)
                                            <span class="rounded-md border border-[#c9d7e8] bg-[#f6f9fd] px-2 py-1 text-sm font-black text-[#071a3d]">{{ $stationBadge }}</span>
                                        @endforeach
                                        <span class="rounded-md bg-[#f3f4f6] px-2.5 py-1 text-sm font-black text-[#071a3d]">{{ (int) $cantidadProductos }} PROD.</span>
                                        <span class="rounded-md bg-amber-50 px-2 py-1 text-sm font-black text-amber-600">{{ (int) $pendientesCount }}P</span>
                                        <span class="rounded-md bg-emerald-50 px-2 py-1 text-sm font-black text-emerald-700">{{ (int) $completadosCount }}OK</span>
                                        @if ($esAmpliacionGrupo)
                                            <span class="rounded-md bg-orange-50 px-2 py-1 text-sm font-black text-orange-600">+</span>
                                        @endif
                                    @endif
                                </div>
                                <div class="kds-word mt-2 text-4xl font-extrabold leading-none text-[#071a3d]">{{ $folioCorto }}</div>
                                @if ($esDomicilio && filled($orden->cliente_nombre))
                                    <div class="kds-word mt-1 text-base font-black text-emerald-800">Cliente: {{ $orden->cliente_nombre }}</div>
                                @endif
                            </div>

                            <div class="grid shrink-0 gap-3 text-right">
                                <div class="text-2xl font-extrabold text-[#071a3d]">{{ $ubicacionEtiqueta }}</div>
                                @if ($esCompletada)
                                    <div class="text-xl font-black text-emerald-600">{{ $horaCompletada }}</div>
                                @else
                                    <div class="rounded-md bg-[#071a3d] px-3 py-1.5 text-2xl font-extrabold text-white" data-kds-timer data-start-ts="{{ $inicioEspera }}" data-target-minutes="{{ $tiempoObjetivoMinutos }}">00:00</div>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-3 border-b border-[#d8e2ee] pb-3 text-[#071a3d]">
                            <svg class="h-6 w-6 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path class="kds-icon-line" d="M9 4h6" />
                                <path class="kds-icon-line" d="M9 4a3 3 0 0 0 6 0" />
                                <path class="kds-icon-line" d="M6 5h12v16H6z" />
                                <path class="kds-icon-line" d="M9 10h6" />
                                <path class="kds-icon-line" d="M9 14h6" />
                            </svg>
                            <span class="text-lg font-black">{{ (int) $cantidadProductos }} PROD.</span>
                            @foreach ($stationBadges as $stationBadge)
                                <span class="rounded-md border {{ $stationBadge === 'E2' ? 'border-amber-200 bg-amber-50' : 'border-[#c9d7e8] bg-[#f6f9fd]' }} px-2.5 py-1 text-lg font-black text-[#071a3d]">{{ $stationBadge }}</span>
                            @endforeach
                        </div>
                    </header>

                    <div class="kds-card-items kds-scroll mt-2 min-h-0 space-y-0.5 overflow-y-auto pr-1">
                        @php $ultimaEtiquetaTiempoCocina = null; @endphp
                        @foreach ($lineasAgrupadas as $linea)
                            @php
                                $detalle = $linea->detalle;
                                $etiquetaTiempoCocina = $tiempoCocinaEtiqueta($detalle);
                                $detalleFormId = 'kds-complete-detail-'.$detalle->id;
                                $regresarFormId = 'kds-return-detail-'.$detalle->id;
                                $puedeCompletarDetalle = ! $soloVisual && ! $esNueva && ! $esCompletada && ! in_array($detalle->estado, ['LISTO', 'CANCELADO'], true) && strtoupper((string) $codigoEstacion) === 'ESTACION_1';
                                $puedeRegresarDetalle = ! $soloVisual && $detalle->estado === 'LISTO' && strtoupper((string) $codigoEstacion) === 'ESTACION_1';
                                $lineaLista = in_array($detalle->estado, ['LISTO', 'ENTREGADO'], true);
                            @endphp
                            @if ($mostrarMapaTiemposCocina && $etiquetaTiempoCocina !== $ultimaEtiquetaTiempoCocina)
                                <div class="mt-1 rounded-sm bg-[#071a3d] px-2 py-1 text-xs font-black uppercase tracking-wide text-white">
                                    {{ $etiquetaTiempoCocina }}
                                </div>
                                @php $ultimaEtiquetaTiempoCocina = $etiquetaTiempoCocina; @endphp
                            @endif
                            <div
                                class="grid min-h-9 grid-cols-[36px_1fr_32px] items-center gap-2 rounded-sm px-1.5 py-0.5 {{ $lineaLista ? 'bg-[#eef5f4]' : '' }} {{ $puedeCompletarDetalle ? 'cursor-pointer select-none' : '' }}"
                                @if ($puedeCompletarDetalle) data-kds-double-submit="{{ $detalleFormId }}" @endif
                            >
                                <div class="text-2xl font-extrabold leading-none {{ $cantidadColor }}">{{ (int) $linea->cantidad }}x</div>
                                <div class="min-w-0">
                                    <div class="kds-word text-xl font-extrabold leading-tight text-[#071a3d]">{{ $detalle->producto->nombre }}</div>
                                    @if (! empty($detalle->modificadores_resumen))
                                        <div class="mt-0.5 space-y-0.5">
                                            @foreach ($detalle->modificadores_resumen as $modificadorResumen)
                                                <div class="break-words text-sm font-black leading-tight text-[#071a3d]">
                                                    {{ $modificadorResumen['modificador'] ?? 'Opcion' }}: {{ $modificadorResumen['opcion'] ?? '' }}
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if ($detalle->observaciones)
                                        <div class="kds-word mt-0.5 text-sm font-black leading-tight text-[#071a3d]">&#128221; {{ $detalle->observaciones }}</div>
                                    @endif
                                </div>
                                <div class="flex justify-end">
                                    @if ($lineaLista && ! $esCompletada)
                                        <span class="grid size-8 place-items-center rounded-full bg-emerald-600 text-xl font-black text-white">&#10003;</span>
                                    @elseif ($puedeCompletarDetalle)
                                        <span class="grid size-8 place-items-center rounded-full border border-[#d7dee8] bg-white text-sm font-black text-[#071a3d]">2x</span>
                                    @endif
                                </div>
                            </div>
                            @if ($puedeCompletarDetalle)
                                <form id="{{ $detalleFormId }}" method="POST" action="{{ route('cocina.estacion.detalles.completar', ['current_team' => $currentTeam, 'station' => $stationRouteParam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="hidden">
                                    @csrf
                                </form>
                            @endif
                            @if ($puedeRegresarDetalle)
                                <form id="{{ $regresarFormId }}" method="POST" action="{{ route('cocina.estacion.detalles.regresar', ['current_team' => $currentTeam, 'station' => $stationRouteParam, 'orden' => $orden, 'detalle' => $detalle]) }}" class="hidden">
                                    @csrf
                                </form>
                            @endif
                        @endforeach
                    </div>

                    @if (! $esNueva && ! $soloVisual && ! $esCompletada && strtoupper((string) $codigoEstacion) === 'ESTACION_1')
                        @php
                            $actionParams = ['current_team' => $currentTeam, 'orden' => $orden];

                            if ($usaAccionEstacion && isset($stationRouteParam)) {
                                $actionParams['station'] = $stationRouteParam;
                            }
                        @endphp
                        <form id="kds-complete-order-{{ $orden->id }}-{{ $numeroEnvio }}" method="POST" action="{{ route($rutaAccion, $actionParams) }}" class="hidden">
                            @csrf
                            <input type="hidden" name="numero_envio" value="{{ $numeroEnvio }}">
                            <input type="hidden" name="confirmar_pendientes" value="1">
                        </form>
                    @endif

                    @if (! $todoCancelado && ! $soloVisual && ! $esCompletada && $esNueva)
                        @php
                            $actionParams = ['current_team' => $currentTeam, 'orden' => $orden];

                            if ($usaAccionEstacion && isset($stationRouteParam)) {
                                $actionParams['station'] = $stationRouteParam;
                            }
                        @endphp
                        <form id="kds-take-order-{{ $orden->id }}-{{ $numeroEnvio }}" method="POST" action="{{ route($rutaAccion, $actionParams) }}" class="hidden">
                            @csrf
                            <input type="hidden" name="numero_envio" value="{{ $numeroEnvio }}">
                        </form>
                    @elseif ($todoCancelado || (! $esCompletada && $soloVisual))
                        <div class="mt-3 rounded-md border {{ $todoCancelado ? 'border-red-200 bg-red-50 text-red-700' : 'border-[#ccd7e6] bg-[#f8fbff] text-[#31527f]' }} px-2 py-2 text-center text-sm font-black uppercase">
                            {{ $todoCancelado ? 'Comanda cancelada' : 'Pantalla de consulta' }}
                        </div>
                    @endif
                </article>
            @endforeach
        </section>
    @endif
</section>

<script>
    (function () {
        const fallbackRefreshMs = @json((int) config('restaurant_realtime.fallback_poll_ms', 12000));
        const safetyRefreshMs = @json((int) config('restaurant_realtime.safety_poll_ms', 60000));
        const alarmKey = 'restaurante_demo.kds.alarm.' + location.pathname;
        const root = document.querySelector('[data-kds-root]');
        const station = root?.dataset.kdsStation || '';
        let alarmEnabled = localStorage.getItem(alarmKey) === '1';
        let audioContext = null;
        let polling = false;
        let websocketConnected = Boolean(window.restaurantRealtimeConnected?.());
        let realtimeBound = false;
        let pollTimer = null;
        let masonryResizeObserver = null;
        let masonryResizeTimer = null;
        let masonryResizeWidth = 0;
        let kdsPage = Math.max(1, Number(sessionStorage.getItem('restaurante_demo.kds.page.' + location.pathname + '.{{ $vistaActiva }}') || 1));
        const kdsPageSize = 35;

        function getOrderedKdsCards(scope) {
            return Array.from((scope || document).querySelectorAll('[data-kds-card]'))
                .sort(function (a, b) {
                    return Number(a.dataset.kdsOrder || 0) - Number(b.dataset.kdsOrder || 0);
                });
        }

        function layoutKdsMasonry() {
            const board = document.getElementById('kds-board');

            if (! board) {
                return;
            }

            const cards = getOrderedKdsCards(board);
            const visibleCards = cards.filter(function (card) {
                return ! card.classList.contains('hidden');
            });
            const availableWidth = Math.max(1, board.clientWidth);
            const minColumnWidth = availableWidth >= 1400 ? 315 : (availableWidth >= 900 ? 300 : 250);
            const columnCount = Math.max(1, Math.floor(availableWidth / minColumnWidth));
            const columns = [];

            board.style.setProperty('--kds-columns', String(columnCount));
            board.querySelectorAll('[data-kds-masonry-column]').forEach(function (column) {
                column.remove();
            });

            cards.forEach(function (card) {
                board.appendChild(card);
            });

            for (let index = 0; index < columnCount; index += 1) {
                const column = document.createElement('div');
                column.dataset.kdsMasonryColumn = '1';
                column.className = 'kds-masonry-column';
                board.appendChild(column);
                columns.push(column);
            }

            let columnIndex = 0;
            const availableHeight = Math.max(1, board.clientHeight - 4);

            visibleCards.forEach(function (card) {
                let target = columns[columnIndex] || columns[columns.length - 1];
                target.appendChild(card);

                if (
                    target.children.length > 1
                    && target.scrollHeight > availableHeight
                    && columnIndex < columns.length - 1
                ) {
                    target.removeChild(card);
                    columnIndex += 1;
                    target = columns[columnIndex];
                    target.appendChild(card);
                }
            });

            cards
                .filter(function (card) {
                    return card.classList.contains('hidden');
                })
                .forEach(function (card) {
                    board.appendChild(card);
                });
        }

        function scheduleKdsMasonryLayout() {
            window.clearTimeout(masonryResizeTimer);
            masonryResizeTimer = window.setTimeout(layoutKdsMasonry, 40);
        }

        function bindKdsMasonryResize() {
            const board = document.getElementById('kds-board');

            if (! board || ! window.ResizeObserver) {
                return;
            }

            masonryResizeObserver?.disconnect();
            masonryResizeWidth = Math.round(board.clientWidth);
            masonryResizeObserver = new ResizeObserver(function (entries) {
                const width = Math.round(entries[0]?.contentRect?.width || board.clientWidth);

                if (width === masonryResizeWidth) {
                    return;
                }

                masonryResizeWidth = width;
                scheduleKdsMasonryLayout();
            });
            masonryResizeObserver.observe(board);
        }

        function renderKdsPagination() {
            const board = document.getElementById('kds-board');
            const cards = getOrderedKdsCards(board);
            const pagination = document.getElementById('kds-pagination');
            const info = document.getElementById('kds-pagination-info');
            const pageLabel = document.getElementById('kds-pagination-page');
            const prev = document.getElementById('kds-pagination-prev');
            const next = document.getElementById('kds-pagination-next');
            const totalPages = Math.max(1, Math.ceil(cards.length / kdsPageSize));
            kdsPage = Math.min(Math.max(1, kdsPage), totalPages);
            const start = (kdsPage - 1) * kdsPageSize;
            const end = start + kdsPageSize;

            cards.forEach(function (card, index) {
                card.classList.toggle('hidden', index < start || index >= end);
            });

            pagination?.classList.toggle('hidden', cards.length <= kdsPageSize);

            if (info) {
                info.textContent = cards.length === 0 ? 'Sin comandas' : 'Mostrando ' + (start + 1) + '-' + Math.min(end, cards.length) + ' de ' + cards.length + ' comandas';
            }

            if (pageLabel) {
                pageLabel.textContent = kdsPage + ' / ' + totalPages;
            }

            if (prev) {
                prev.disabled = kdsPage <= 1;
                prev.onclick = function () {
                    kdsPage = Math.max(1, kdsPage - 1);
                    sessionStorage.setItem('restaurante_demo.kds.page.' + location.pathname + '.{{ $vistaActiva }}', String(kdsPage));
                    renderKdsPagination();
                    board?.scrollTo({ top: 0, behavior: 'smooth' });
                };
            }

            if (next) {
                next.disabled = kdsPage >= totalPages;
                next.onclick = function () {
                    kdsPage += 1;
                    sessionStorage.setItem('restaurante_demo.kds.page.' + location.pathname + '.{{ $vistaActiva }}', String(kdsPage));
                    renderKdsPagination();
                    board?.scrollTo({ top: 0, behavior: 'smooth' });
                };
            }

            layoutKdsMasonry();
        }

        function newGroupsFrom(element) {
            return (element?.dataset.kdsNewGroups || '')
                .split(',')
                .map(function (value) {
                    return value.trim();
                })
                .filter(Boolean);
        }

        function bindAlarmButton() {
            const button = document.querySelector('[data-kds-alarm-toggle]');

            if (! button) {
                return;
            }

            button.textContent = alarmEnabled ? 'Alarma activa' : 'Activar alarma';
            button.classList.toggle('border-emerald-200', alarmEnabled);
            button.classList.toggle('bg-emerald-50', alarmEnabled);
            button.classList.toggle('text-emerald-700', alarmEnabled);
            button.classList.toggle('border-red-200', ! alarmEnabled);
            button.classList.toggle('bg-red-50', ! alarmEnabled);
            button.classList.toggle('text-red-700', ! alarmEnabled);

            button.onclick = function () {
                alarmEnabled = ! alarmEnabled;
                localStorage.setItem(alarmKey, alarmEnabled ? '1' : '0');
                bindAlarmButton();

                if (alarmEnabled) {
                    playAlarm(true);
                }
            };
        }

        async function ensureAudio() {
            if (! audioContext) {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }

            if (audioContext.state === 'suspended') {
                await audioContext.resume();
            }

            return audioContext;
        }

        async function playAlarm(isTest) {
            if (! alarmEnabled && ! isTest) {
                return;
            }

            try {
                const context = await ensureAudio();
                const start = context.currentTime + 0.02;
                const pattern = [1040, 1320, 1040, 1320, 880, 1320];

                pattern.forEach(function (frequency, index) {
                    const oscillator = context.createOscillator();
                    const gain = context.createGain();
                    const toneStart = start + (index * 0.18);
                    const toneEnd = toneStart + 0.13;

                    oscillator.type = 'square';
                    oscillator.frequency.setValueAtTime(frequency, toneStart);
                    gain.gain.setValueAtTime(0.0001, toneStart);
                    gain.gain.exponentialRampToValueAtTime(0.9, toneStart + 0.015);
                    gain.gain.exponentialRampToValueAtTime(0.0001, toneEnd);
                    oscillator.connect(gain);
                    gain.connect(context.destination);
                    oscillator.start(toneStart);
                    oscillator.stop(toneEnd + 0.02);
                });

                if (navigator.vibrate) {
                    navigator.vibrate([380, 120, 380, 120, 380]);
                }

                root?.classList.add('kds-alarm-flash');
                setTimeout(function () {
                    root?.classList.remove('kds-alarm-flash');
                }, 2800);
            } catch (error) {
                alarmEnabled = false;
                localStorage.setItem(alarmKey, '0');
                bindAlarmButton();
            }
        }

        function updateRootFrom(nextRoot) {
            if (! root || ! nextRoot) {
                return;
            }

            root.innerHTML = nextRoot.innerHTML;
            root.dataset.kdsNewGroups = nextRoot.dataset.kdsNewGroups || '';
            root.dataset.kdsSignature = nextRoot.dataset.kdsSignature || '';
            root.dataset.kdsStation = nextRoot.dataset.kdsStation || station;
            bindAlarmButton();
            bindKdsMasonryResize();
            renderKdsPagination();
            bindTapSubmit();
            bindDoubleSubmit();
            updateClock();
            updateTimers();
        }

        function formatElapsed(seconds) {
            const safeSeconds = Math.max(0, Math.floor(seconds));
            const minutes = Math.floor(safeSeconds / 60);
            const remainder = safeSeconds % 60;

            return String(minutes).padStart(2, '0') + ':' + String(remainder).padStart(2, '0');
        }

        function updateClock() {
            const clock = document.getElementById('kds-clock');

            if (! clock) {
                return;
            }

            const now = new Date();
            clock.textContent = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
        }
        function updateTimers() {
            const nowSeconds = Math.floor(Date.now() / 1000);

            document.querySelectorAll('[data-kds-timer]').forEach(function (timer) {
                const start = Number(timer.dataset.startTs || nowSeconds);
                const target = Math.max(1, Number(timer.dataset.targetMinutes || 15)) * 60;
                const elapsed = Math.max(0, nowSeconds - start);
                const ratio = elapsed / target;

                timer.textContent = formatElapsed(elapsed);
                timer.classList.toggle('bg-emerald-600', ratio < 0.7);
                timer.classList.toggle('bg-amber-500', ratio >= 0.7 && ratio < 1);
                timer.classList.toggle('bg-red-600', ratio >= 1);
                timer.classList.toggle('ring-4', ratio >= 1);
                timer.classList.toggle('ring-red-200', ratio >= 1);
            });
        }

        async function pollKds() {
            if (polling || ! root) {
                return;
            }

            polling = true;

            try {
                const currentGroups = new Set(newGroupsFrom(root));
                const currentSignature = root.dataset.kdsSignature || '';
                const response = await fetch(location.href, {
                    cache: 'no-store',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (! response.ok) {
                    return;
                }

                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextRoot = doc.querySelector('[data-kds-root]');

                if (! nextRoot) {
                    return;
                }

                const nextGroups = newGroupsFrom(nextRoot);
                const hasNewOrder = nextGroups.some(function (groupKey) {
                    return ! currentGroups.has(groupKey);
                });
                const nextSignature = nextRoot.dataset.kdsSignature || '';

                if (hasNewOrder) {
                    playAlarm(false);
                }

                if (nextSignature !== currentSignature) {
                    updateRootFrom(nextRoot);
                }
            } finally {
                polling = false;
            }
        }

        function realtimeConnected() {
            return Boolean(window.restaurantRealtimeConnected?.());
        }

        function bindRealtime() {
            if (realtimeBound || ! window.Echo || ! station) {
                return false;
            }

            try {
                const listen = window.restaurantRealtimeListen || function (channel, event, scope, handler) {
                    window.Echo.channel(channel).listen(event, handler);
                };

                listen('kds.' + station, '.kds.updated', 'kds-' + station, function () {
                    websocketConnected = realtimeConnected();
                    pollKds();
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
                    await pollKds();
                }
                scheduleFallbackPoll();
            }, delay);
        }

        window.addEventListener('restaurant:realtime-state', function (event) {
            websocketConnected = Boolean(event.detail?.connected);
            bindRealtime();

            if (websocketConnected) {
                pollKds();
            }

            scheduleFallbackPoll();
        });

        function bindDoubleSubmit() {
            document.querySelectorAll('[data-kds-double-submit]').forEach(function (element) {
                if (element.dataset.kdsDoubleBound === '1') {
                    return;
                }

                element.dataset.kdsDoubleBound = '1';
                let lastTap = 0;

                function submitTarget(event) {
                    event.preventDefault();
                    const form = document.getElementById(element.dataset.kdsDoubleSubmit || '');

                    if (! form) {
                        return;
                    }

                    form.submit();
                }

                element.addEventListener('dblclick', submitTarget);
                element.addEventListener('touchend', function (event) {
                    const now = Date.now();

                    if (lastTap && now - lastTap < 420) {
                        submitTarget(event);
                    }

                    lastTap = now;
                }, { passive: false });
            });
        }

        function bindTapSubmit() {
            document.querySelectorAll('[data-kds-tap-submit]').forEach(function (element) {
                if (element.dataset.kdsTapBound === '1') {
                    return;
                }

                element.dataset.kdsTapBound = '1';

                element.addEventListener('click', function (event) {
                    if (event.target.closest('a, button, input, textarea, select, form')) {
                        return;
                    }

                    const form = document.getElementById(element.dataset.kdsTapSubmit || '');

                    if (! form || form.dataset.submitted === '1') {
                        return;
                    }

                    form.dataset.submitted = '1';
                    form.submit();
                });
            });
        }

        bindAlarmButton();
        bindKdsMasonryResize();
        renderKdsPagination();
        bindTapSubmit();
        bindDoubleSubmit();
        updateClock();
        updateTimers();
        setInterval(function () {
            if (!document.hidden) {
                updateClock();
                updateTimers();
            }
        }, 1000);
        bindRealtime();
        setTimeout(bindRealtime, 1200);
        scheduleFallbackPoll();
    })();
</script>










