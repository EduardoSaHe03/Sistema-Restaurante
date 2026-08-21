<x-layouts::app :title="'Administracion'">
    @php
        $currentTeam = request()->route('current_team');
        $toneMap = [
            'red' => ['card' => 'border-red-100 bg-red-50', 'value' => 'text-red-700', 'pill' => 'bg-red-600 text-white'],
            'rose' => ['card' => 'border-rose-100 bg-rose-50', 'value' => 'text-rose-700', 'pill' => 'bg-rose-600 text-white'],
            'amber' => ['card' => 'border-amber-100 bg-amber-50', 'value' => 'text-amber-700', 'pill' => 'bg-amber-500 text-white'],
            'orange' => ['card' => 'border-orange-100 bg-orange-50', 'value' => 'text-orange-700', 'pill' => 'bg-orange-600 text-white'],
            'violet' => ['card' => 'border-violet-100 bg-violet-50', 'value' => 'text-violet-700', 'pill' => 'bg-violet-600 text-white'],
            'slate' => ['card' => 'border-slate-200 bg-slate-50', 'value' => 'text-slate-700', 'pill' => 'bg-slate-700 text-white'],
            'emerald' => ['card' => 'border-emerald-100 bg-emerald-50', 'value' => 'text-emerald-700', 'pill' => 'bg-emerald-600 text-white'],
            'blue' => ['card' => 'border-sky-100 bg-sky-50', 'value' => 'text-sky-700', 'pill' => 'bg-sky-600 text-white'],
        ];
        $urlFor = function (array $item) use ($currentTeam) {
            if (isset($item['route'])) {
                return route($item['route'], ['current_team' => $currentTeam]);
            }

            return route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => $item['resource']]);
        };
        $quickGroups = [
            'Operación' => [
                ['label' => 'Mesas', 'route' => 'admin.mesas-control.index'],
                ['label' => 'Órdenes para llevar', 'route' => 'admin.ordenes-llevar.index'],
                ['label' => 'Servicio rápido', 'route' => 'admin.servicio-rapido'],
                ['label' => 'Caja', 'route' => 'caja.index'],
                ['label' => 'Cocina', 'route' => 'cocina.index'],
                ['label' => 'Salida de cocina', 'route' => 'salida-cocina.index'],
                ['label' => 'Barra', 'route' => 'barra.index'],
            ],
            'Menú' => [
                ['label' => 'Estaciones', 'resource' => 'estaciones'],
                ['label' => 'Categorías', 'resource' => 'categorias'],
                ['label' => 'Productos', 'resource' => 'productos'],
                ['label' => 'Modificadores', 'resource' => 'modificadores'],
                ['label' => 'Opciones', 'resource' => 'opciones-modificador'],
            ],
            'Inventario' => [
                ['label' => 'Existencias', 'route' => 'admin.inventario.index'],
                ['label' => 'Compras', 'route' => 'admin.inventario.compras'],
                ['label' => 'Recetas', 'route' => 'admin.inventario.recetas'],
                ['label' => 'Proveedores', 'route' => 'admin.inventario.proveedores'],
                ['label' => 'Conteos', 'route' => 'admin.inventario.conteos'],
            ],
            'Personal' => [
                ['label' => 'Usuarios', 'resource' => 'usuarios'],
                ['label' => 'Roles', 'resource' => 'roles'],
                ['label' => 'Permisos', 'resource' => 'permisos'],
            ],
            'Análisis' => [
                ['label' => 'Reportes de ventas', 'route' => 'admin.reportes.ventas'],
            ],
            'Sistema' => [
                ['label' => 'Dispositivos', 'resource' => 'dispositivos'],
                ['label' => 'Impresoras', 'resource' => 'impresoras'],
                ['label' => 'Respaldos', 'resource' => 'respaldos'],
                ['label' => 'Configuración', 'resource' => 'configuracion'],
            ],
        ];
        if (! auth()->user()?->tienePermiso('REPORTES.VER')) {
            $quickGroups = collect($quickGroups)
                ->map(fn ($items) => collect($items)->reject(fn ($item) => ($item['route'] ?? null) === 'admin.reportes.ventas')->values()->all())
                ->reject(fn ($items) => $items === [])
                ->all();
        }
        $hour = (int) now()->format('H');
        $greeting = $hour < 12 ? 'Buenos dias' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches');
        $attentionItems = collect($actionMetrics)->filter(fn ($metric) => (float) $metric['value'] > 0)->values();
        $ordersToday = \App\Models\Orden::query()->whereDate('created_at', now()->toDateString())->count();
        $occupiedTables = \App\Models\Orden::query()->whereIn('estado', ['ABIERTA', 'EN_PROCESO', 'CUENTA_SOLICITADA'])->whereNotNull('mesa_id')->count();
        $pendingTotal = collect($actionMetrics)->sum(fn ($metric) => (int) $metric['value']);
        $quickActions = [
            ['emoji' => '🍽️', 'label' => 'Comedor', 'detail' => 'Mesas ocupadas y cuentas abiertas', 'route' => 'admin.mesas-control.index', 'class' => 'quick-card-comedor'],
            ['emoji' => '📦', 'label' => 'Inventario', 'detail' => 'Existencias, compras y conteos', 'route' => 'admin.inventario.index', 'class' => 'quick-card-inventario'],
            ['emoji' => '⚡', 'label' => 'Servicio rapido', 'detail' => 'Venta directa para recoger', 'route' => 'admin.servicio-rapido', 'class' => 'quick-card-rapido'],
            ['emoji' => '🛵', 'label' => 'Servicio a domicilio', 'detail' => 'Ordenes para llevar y entrega', 'route' => 'admin.ordenes-llevar.index', 'class' => 'quick-card-domicilio'],
            ['emoji' => '📖', 'label' => 'Menu', 'detail' => 'Productos y catalogo', 'resource' => 'productos', 'class' => 'quick-card-menu'],
        ];
        $turnoAbierto = (bool) $cajaAbierta;
        $puedeCerrarTurno = $cajaAbierta && ((int) $cajaAbierta->cajero_id === (int) auth()->id() || auth()->user()?->tieneRol('ADMINISTRADOR'));
    @endphp

    <div class="min-h-screen bg-[var(--restaurant-bg)] px-3 py-4 text-[var(--restaurant-text)] lg:px-5">
        <main class="mx-auto max-w-[1420px] space-y-4">
            @include('admin.partials.flash')

            <section class="admin-fade-up rounded-lg border border-[#d9e5f3] bg-white p-4 shadow-[0_18px_48px_rgba(16,38,74,0.10)]" style="animation-delay: 80ms">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Accesos rapidos</p>
                        <h2 class="text-2xl font-black">Operacion principal</h2>
                    </div>
                    <p class="max-w-2xl text-sm font-bold text-[#52698f]">Cada tarjeta abre el modulo real del sistema.</p>
                </div>

                <div class="grid gap-3 xl:grid-cols-[1.25fr_0.75fr]">
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($quickActions as $item)
                            <a href="{{ $urlFor($item) }}" class="quick-action-card {{ $item['class'] }}">
                                <span class="text-3xl" aria-hidden="true">{{ $item['emoji'] }}</span>
                                <span class="min-w-0">
                                    <span class="block text-lg font-black leading-tight">{{ $item['label'] }}</span>
                                    <span class="mt-1 block text-xs font-bold leading-5 opacity-85">{{ $item['detail'] }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <section class="rounded-lg border {{ $turnoAbierto ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }} p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-black uppercase tracking-wide {{ $turnoAbierto ? 'text-emerald-700' : 'text-amber-800' }}">Turno de caja</p>
                                <h3 class="mt-1 text-2xl font-black text-[#10264a]">
                                    {{ $turnoAbierto ? '🟢 Turno abierto' : '💵 Abrir turno' }}
                                </h3>
                            </div>
                            <span class="rounded-full bg-white/80 px-3 py-1 text-xs font-black text-[#52698f]">
                                {{ $terminalCaja?->nombre ?? 'Sin terminal' }}
                            </span>
                        </div>

                        @if ($turnoAbierto)
                            <div class="mt-3 grid gap-2 text-sm font-black text-[#31527f]">
                                <div class="rounded-lg bg-white/80 px-3 py-2">Apertura: {{ $cajaAbierta->abierta_at?->format('H:i') ?? 'Sin hora' }}</div>
                                <div class="rounded-lg bg-white/80 px-3 py-2">Usuario: {{ $cajaAbierta->cajero?->name ?? 'No disponible' }}</div>
                                <div class="rounded-lg bg-white/80 px-3 py-2">Fondo inicial: ${{ number_format((float) $cajaAbierta->fondo_inicial, 2) }}</div>
                            </div>

                            <form method="POST" action="{{ route('caja.cerrar', ['current_team' => $currentTeam, 'caja' => $cajaAbierta]) }}" class="mt-4 grid gap-2" data-critical-form>
                                @csrf
                                <label class="grid gap-1 text-sm font-black text-[#52698f]">
                                    Efectivo contado
                                    <input name="efectivo_contado" type="number" step="0.01" min="0" required class="h-12 rounded-lg border border-emerald-200 bg-white px-3 text-lg font-black text-[#10264a]">
                                </label>
                                <label class="grid gap-1 text-sm font-black text-[#52698f]">
                                    Observaciones
                                    <input name="observaciones" type="text" maxlength="255" class="h-11 rounded-lg border border-emerald-200 bg-white px-3 text-sm font-bold text-[#10264a]">
                                </label>
                                <button class="inline-flex min-h-12 items-center justify-center rounded-lg bg-[#8A5A00] px-4 text-sm font-black text-white shadow-[0_12px_26px_rgba(138,90,0,0.22)] disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $puedeCerrarTurno)>
                                    🧾 Cerrar turno
                                </button>
                            </form>
                        @elseif ($terminalCaja)
                            <form method="POST" action="{{ route('caja.abrir', ['current_team' => $currentTeam]) }}" class="mt-4 grid gap-2">
                                @csrf
                                <label class="grid gap-1 text-sm font-black text-[#52698f]">
                                    Efectivo inicial en caja
                                    <input name="fondo_inicial" type="number" step="0.01" min="0" required class="h-12 rounded-lg border border-amber-200 bg-white px-3 text-lg font-black text-[#10264a]">
                                </label>
                                <input type="hidden" name="turno" value="{{ now()->format('Y-m-d H:i') }}">
                                <button class="inline-flex min-h-12 items-center justify-center rounded-lg bg-[#087F5B] px-4 text-sm font-black text-white shadow-[0_12px_26px_rgba(8,127,91,0.20)]">
                                    💵 Abrir turno
                                </button>
                                <button type="button" disabled class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#d9e5f3] bg-white/70 px-4 text-sm font-black text-[#64748B]">
                                    🧾 Cerrar turno
                                </button>
                            </form>
                        @else
                            <div class="mt-4 rounded-lg bg-white/75 px-3 py-3 text-sm font-black text-amber-900">
                                Vincula este navegador a una terminal desde Caja antes de abrir turno.
                            </div>
                            <a href="{{ route('caja.index', ['current_team' => $currentTeam]) }}" class="mt-3 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#10264a] px-4 text-sm font-black text-white">
                                💵 Ir a Caja
                            </a>
                        @endif
                    </section>
                </div>
            </section>

            <section class="admin-fade-up ui-panel p-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="ui-kicker">{{ $greeting }}</p>
                        <h1 class="ui-title mt-1 text-3xl sm:text-4xl">Operacion del restaurante</h1>
                        <p class="ui-subtle mt-2 max-w-3xl text-sm leading-6">
                            {{ now()->translatedFormat('l d/m/Y') }}. Vista operativa restringida para seguimiento de servicio.
                        </p>
                    </div>
                    <img src="{{ asset('images/restaurante_demo-logo.png') }}" alt="Restaurante Restaurante Demo" class="h-16 w-16 rounded-lg bg-black object-contain p-1.5 shadow-[0_10px_22px_rgba(16,38,74,0.16)]">
                </div>
            </section>

            <section class="grid gap-3 lg:grid-cols-[1.05fr_1fr]">
                <div class="ui-panel p-4">
                    <p class="ui-kicker">Hoy</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-lg border border-[#D9DED9] bg-white p-4">
                            <div class="ui-kicker">Ordenes</div>
                            <div class="mt-2 text-3xl font-extrabold">{{ $ordersToday }}</div>
                        </div>
                        <a href="{{ route('admin.mesas-control.index', ['current_team' => $currentTeam]) }}" class="rounded-lg border border-sky-100 bg-sky-50 p-4">
                            <div class="ui-kicker text-sky-700">Mesas ocupadas</div>
                            <div class="mt-2 text-3xl font-extrabold text-sky-700">{{ $occupiedTables }}</div>
                        </a>
                        <div class="rounded-lg border {{ $pendingTotal > 0 ? 'border-amber-100 bg-amber-50' : 'border-emerald-100 bg-emerald-50' }} p-4">
                            <div class="ui-kicker {{ $pendingTotal > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Pendientes</div>
                            <div class="mt-2 text-3xl font-extrabold {{ $pendingTotal > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ $pendingTotal }}</div>
                        </div>
                    </div>

                    <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-bold text-slate-600">
                        Totales de venta, costos y margen solo se consultan desde reportes autorizados.
                    </div>
                </div>

                <div class="ui-panel p-4">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="ui-kicker">Requiere tu atencion</p>
                            <h2 class="ui-title text-2xl">Alertas accionables</h2>
                        </div>
                        <span class="ui-badge {{ $attentionItems->isNotEmpty() ? 'status-warning' : 'status-ok' }}">
                            {{ $attentionItems->count() }} alerta{{ $attentionItems->count() === 1 ? '' : 's' }}
                        </span>
                    </div>

                    <div class="grid gap-2">
                        @forelse ($attentionItems as $metric)
                            @php $tone = $toneMap[$metric['tone']] ?? $toneMap['slate']; @endphp
                            <a href="{{ $urlFor($metric) }}" class="flex min-h-14 items-center justify-between gap-3 rounded-lg border bg-white px-3 py-2 transition hover:border-[#D99A2B]">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-bold">{{ $metric['value'] }} {{ $metric['label'] }}</span>
                                    <span class="ui-subtle block truncate text-sm">{{ $metric['detail'] }}</span>
                                </span>
                                <span class="ui-badge {{ (int) $metric['value'] > 0 ? 'status-warning' : 'status-ok' }}">Ver</span>
                            </a>
                        @empty
                            <div class="ui-empty min-h-36">
                                <div>
                                    <div class="text-lg font-bold text-emerald-700">Operacion sin alertas criticas.</div>
                                    <div class="mt-1 text-sm">No hay comandas atrasadas, cuentas pendientes ni dispositivos fuera de linea.</div>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="admin-fade-up ui-panel p-4" style="animation-delay: 240ms">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="ui-kicker">Operacion</p>
                        <h2 class="ui-title text-2xl">Estaciones fijas de cocina</h2>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('salida-cocina.index', ['current_team' => $currentTeam]) }}" class="ui-btn ui-btn-primary">
                            Abrir salida de cocina
                        </a>
                        <a href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => 'estaciones']) }}" class="ui-btn ui-btn-secondary">
                            CRUD estaciones
                        </a>
                    </div>
                </div>

                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @forelse ($stationPanels as $station)
                        @php
                            $stationUrl = route($station['route'], array_merge(['current_team' => $currentTeam], $station['route_params']));
                        @endphp
                        <section class="rounded-lg border border-[#d9e5f3] bg-[#fbfdff] p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="h-3 w-3 rounded-full" style="background: {{ $station['color'] }}"></span>
                                        <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">{{ $station['codigo'] }}</p>
                                    </div>
                                    <h3 class="mt-2 break-words text-xl font-black text-[#10264a]">{{ $station['nombre'] }}</h3>
                                    <p class="mt-1 text-sm font-bold text-[#52698f]">{{ $station['tipo'] }}</p>
                                </div>
                                <span class="rounded-full {{ $station['pendientes'] > 0 ? 'bg-red-600 text-white' : 'bg-emerald-50 text-emerald-700' }} px-3 py-1 text-xs font-black uppercase">
                                    {{ $station['pendientes'] }} pendientes
                                </span>
                            </div>

                            <div class="mt-3 grid gap-2 text-sm font-bold text-[#52698f]">
                                <div class="flex items-center justify-between rounded-lg bg-white px-3 py-2">
                                    <span>Productos asignados</span>
                                    <span class="font-black text-[#10264a]">{{ $station['productos'] }}</span>
                                </div>
                                <div class="rounded-lg bg-white px-3 py-2">
                                    <div class="text-xs font-black uppercase text-[#7b8cab]">Ingresar con rol</div>
                                    <div class="mt-1 font-black text-[#10264a]">{{ $station['rol'] }}</div>
                                </div>
                                <div class="rounded-lg bg-white px-3 py-2">
                                    <div class="text-xs font-black uppercase text-[#7b8cab]">URL de pantalla</div>
                                    <div class="mt-1 break-all text-xs font-black text-[#154a9a]">{{ $stationUrl }}</div>
                                </div>
                                <div class="rounded-lg bg-white px-3 py-2">
                                    <div class="text-xs font-black uppercase text-[#7b8cab]">Comidas guardadas</div>
                                    <div class="mt-1 line-clamp-3 text-xs font-black text-[#10264a]">{{ $station['productos_lista'] ?: 'Sin comidas asignadas' }}</div>
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <a href="{{ $stationUrl }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#10264a] px-3 py-2 text-center text-sm font-black text-white shadow-[0_10px_22px_rgba(16,38,74,0.18)] transition hover:-translate-y-0.5">
                                    Abrir pantalla
                                </a>
                                <a href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => 'productos', 'station' => $station['id']]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#d9e5f3] bg-white px-3 py-2 text-center text-sm font-black text-[#154a9a] transition hover:-translate-y-0.5">
                                    Ver comidas
                                </a>
                            </div>
                        </section>
                    @empty
                        <div class="col-span-full rounded-lg border border-dashed border-[#c9d8ec] bg-[#fbfdff] p-6 text-center">
                            <div class="text-xl font-black text-[#10264a]">Sin estaciones activas</div>
                            <div class="mt-1 text-sm font-bold text-[#52698f]">Activa Estacion 1 y Estacion 2 para ver sus pantallas aqui.</div>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="hidden admin-fade-up rounded-lg border border-[#d9e5f3] bg-white p-4 shadow-[0_18px_48px_rgba(16,38,74,0.10)]" style="animation-delay: 260ms">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Accesos rapidos</p>
                        <h2 class="text-2xl font-black">Operacion principal</h2>
                    </div>
                    <p class="max-w-2xl text-sm font-bold text-[#52698f]">Cada tarjeta abre el modulo real del sistema.</p>
                </div>

                <div class="grid gap-3 xl:grid-cols-[1.25fr_0.75fr]">
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($quickActions as $item)
                            <a href="{{ $urlFor($item) }}" class="quick-action-card {{ $item['class'] }}">
                                <span class="text-3xl" aria-hidden="true">{{ $item['emoji'] }}</span>
                                <span class="min-w-0">
                                    <span class="block text-lg font-black leading-tight">{{ $item['label'] }}</span>
                                    <span class="mt-1 block text-xs font-bold leading-5 opacity-85">{{ $item['detail'] }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <section class="rounded-lg border {{ $turnoAbierto ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }} p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-black uppercase tracking-wide {{ $turnoAbierto ? 'text-emerald-700' : 'text-amber-800' }}">Turno de caja</p>
                                <h3 class="mt-1 text-2xl font-black text-[#10264a]">
                                    {{ $turnoAbierto ? '🟢 Turno abierto' : '💵 Abrir turno' }}
                                </h3>
                            </div>
                            <span class="rounded-full bg-white/80 px-3 py-1 text-xs font-black text-[#52698f]">
                                {{ $terminalCaja?->nombre ?? 'Sin terminal' }}
                            </span>
                        </div>

                        @if ($turnoAbierto)
                            <div class="mt-3 grid gap-2 text-sm font-black text-[#31527f]">
                                <div class="rounded-lg bg-white/80 px-3 py-2">Apertura: {{ $cajaAbierta->abierta_at?->format('H:i') ?? 'Sin hora' }}</div>
                                <div class="rounded-lg bg-white/80 px-3 py-2">Usuario: {{ $cajaAbierta->cajero?->name ?? 'No disponible' }}</div>
                                <div class="rounded-lg bg-white/80 px-3 py-2">Fondo inicial: ${{ number_format((float) $cajaAbierta->fondo_inicial, 2) }}</div>
                            </div>

                            <form method="POST" action="{{ route('caja.cerrar', ['current_team' => $currentTeam, 'caja' => $cajaAbierta]) }}" class="mt-4 grid gap-2" data-critical-form>
                                @csrf
                                <label class="grid gap-1 text-sm font-black text-[#52698f]">
                                    Efectivo contado
                                    <input name="efectivo_contado" type="number" step="0.01" min="0" required class="h-12 rounded-lg border border-emerald-200 bg-white px-3 text-lg font-black text-[#10264a]">
                                </label>
                                <label class="grid gap-1 text-sm font-black text-[#52698f]">
                                    Observaciones
                                    <input name="observaciones" type="text" maxlength="255" class="h-11 rounded-lg border border-emerald-200 bg-white px-3 text-sm font-bold text-[#10264a]">
                                </label>
                                <button class="inline-flex min-h-12 items-center justify-center rounded-lg bg-[#8A5A00] px-4 text-sm font-black text-white shadow-[0_12px_26px_rgba(138,90,0,0.22)] disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $puedeCerrarTurno)>
                                    🧾 Cerrar turno
                                </button>
                            </form>
                        @elseif ($terminalCaja)
                            <form method="POST" action="{{ route('caja.abrir', ['current_team' => $currentTeam]) }}" class="mt-4 grid gap-2">
                                @csrf
                                <label class="grid gap-1 text-sm font-black text-[#52698f]">
                                    Efectivo inicial en caja
                                    <input name="fondo_inicial" type="number" step="0.01" min="0" required class="h-12 rounded-lg border border-amber-200 bg-white px-3 text-lg font-black text-[#10264a]">
                                </label>
                                <input type="hidden" name="turno" value="{{ now()->format('Y-m-d H:i') }}">
                                <button class="inline-flex min-h-12 items-center justify-center rounded-lg bg-[#087F5B] px-4 text-sm font-black text-white shadow-[0_12px_26px_rgba(8,127,91,0.20)]">
                                    💵 Abrir turno
                                </button>
                                <button type="button" disabled class="inline-flex min-h-11 items-center justify-center rounded-lg border border-[#d9e5f3] bg-white/70 px-4 text-sm font-black text-[#64748B]">
                                    🧾 Cerrar turno
                                </button>
                            </form>
                        @else
                            <div class="mt-4 rounded-lg bg-white/75 px-3 py-3 text-sm font-black text-amber-900">
                                Vincula este navegador a una terminal desde Caja antes de abrir turno.
                            </div>
                            <a href="{{ route('caja.index', ['current_team' => $currentTeam]) }}" class="mt-3 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[#10264a] px-4 text-sm font-black text-white">
                                💵 Ir a Caja
                            </a>
                        @endif
                    </section>
                </div>
            </section>

            <section class="hidden admin-fade-up rounded-lg border border-[#d9e5f3] bg-white p-4 shadow-[0_18px_48px_rgba(16,38,74,0.10)]" style="animation-delay: 260ms">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wide text-[#6d82a5]">Navegación simplificada</p>
                        <h2 class="text-2xl font-black">Accesos por área</h2>
                    </div>
                    <p class="max-w-2xl text-sm font-bold text-[#52698f]">Los módulos están agrupados igual que el menú lateral.</p>
                </div>

                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($quickGroups as $group => $items)
                        <section class="rounded-lg border border-[#d9e5f3] bg-[#fbfdff] p-3">
                            <h3 class="text-sm font-black uppercase tracking-wide text-[#52698f]">{{ $group }}</h3>
                            <div class="mt-3 grid gap-2">
                                @foreach ($items as $item)
                                    <a href="{{ $urlFor($item) }}" class="flex min-h-11 items-center justify-between rounded-lg bg-white px-3 py-2 text-sm font-black text-[#10264a] shadow-sm transition hover:-translate-y-0.5 hover:text-[#154a9a]">
                                        <span>{{ $item['label'] }}</span>
                                        <span class="text-[#7b8cab]">Abrir</span>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            </section>
        </main>
    </div>
</x-layouts::app>
