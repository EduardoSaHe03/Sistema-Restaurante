@props([
    'title' => null,
])

@php
    $currentTeam = request()->route('current_team') ?? auth()->user()?->currentTeam;
    $hasTeam = filled($currentTeam);
    $routeFor = fn (string $name, array $params = []) => $hasTeam
        ? route($name, array_merge(['current_team' => $currentTeam], $params))
        : url('/');
    $roleCode = auth()->user()?->role?->codigo;
    $canViewReports = auth()->user()?->tienePermiso('REPORTES.VER') ?? false;

    $icon = fn (string $name) => match ($name) {
        'home' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5v9a1.5 1.5 0 0 1-1.5 1.5H15v-6H9v6H4.5A1.5 1.5 0 0 1 3 19.5v-9Z"/></svg>',
        'tables' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h16v3H4v-3Zm2 4h3v6H6v-6Zm9 0h3v6h-3v-6ZM7 5h10a3 3 0 0 1 3 3H4a3 3 0 0 1 3-3Z"/></svg>',
        'takeaway' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 7h12l-1 14H7L6 7Zm2-4h8l2 3H6l2-3Zm2 8v6h2v-6h-2Zm4 0v6h2v-6h-2Z"/></svg>',
        'cash' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v12H3V6Zm3 3v6h12V9H6Zm6 1.2A1.8 1.8 0 1 0 12 13.8a1.8 1.8 0 0 0 0-3.6Z"/></svg>',
        'kitchen' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h2v8a2 2 0 0 0 2 2v8H7V13a4 4 0 0 1-1-10Zm8 0h2v7h1V3h2v7a4 4 0 0 1-3 3.87V21h-3v-7.13A4 4 0 0 1 10 10V3h2v7h2V3Z"/></svg>',
        'bar' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14l-1.2 7A6 6 0 0 1 13 15.9V20h4v2H7v-2h4v-4.1A6 6 0 0 1 6.2 11L5 4Zm3 2 .8 4.6A3.9 3.9 0 0 0 12 14a3.9 3.9 0 0 0 3.2-3.4L16 6H8Z"/></svg>',
        'tag' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12 12 3h8v8l-9 9-8-8Zm13-4a2 2 0 1 0 4 0 2 2 0 0 0-4 0Z"/></svg>',
        'product' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7 12 3l8 4v10l-8 4-8-4V7Zm3 1.2 5 2.5 5-2.5-5-2.5-5 2.5ZM6 10v5.8l5 2.5v-5.8L6 10Zm7 8.3 5-2.5V10l-5 2.5v5.8Z"/></svg>',
        'sliders' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 6h7a3 3 0 0 0 5.83 1H19V5h-1.17A3 3 0 0 0 12 6H5v2Zm0 10h1.17A3 3 0 0 0 12 15h7v2h-7a3 3 0 0 0-5.83 1H5v-2Z"/></svg>',
        'box' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4V5Zm2 2v3h12V7H6Zm0 5v5h12v-5H6Zm3 1h6v2H9v-2Z"/></svg>',
        'truck' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h11v9H3V6Zm12 3h3l3 3v3h-2a3 3 0 0 1-6 0H9a3 3 0 0 1-6 0H2v-2h13V9Zm1.5 6a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Zm-10.5 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z"/></svg>',
        'recipe' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18H6V3Zm3 4h6V5H9v2Zm0 4h6V9H9v2Zm0 4h4v-2H9v2Z"/></svg>',
        'count' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5V4Zm3 3v2h8V7H8Zm0 4v2h8v-2H8Zm0 4v2h5v-2H8Z"/></svg>',
        'users' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 12a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm8 1a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7ZM2 21a6 6 0 0 1 12 0H2Zm12.5 0a7.4 7.4 0 0 0-2-5h3.5a5.5 5.5 0 0 1 5.5 5h-7Z"/></svg>',
        'shield' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 20 5v6c0 5-3.2 9-8 11-4.8-2-8-6-8-11V5l8-3Zm-1 13.5 6-6-1.4-1.4L11 12.7 8.4 10.1 7 11.5l4 4Z"/></svg>',
        'chart' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19h16v2H2V3h2v16Zm3-2V9h3v8H7Zm5 0V5h3v12h-3Zm5 0v-6h3v6h-3Z"/></svg>',
        'device' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14a2 2 0 0 1 2 2v10H3V6a2 2 0 0 1 2-2Zm-2 14h18v2H3v-2Z"/></svg>',
        'printer' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10v5H7V3Zm-3 7h16a2 2 0 0 1 2 2v6h-4v3H6v-3H2v-6a2 2 0 0 1 2-2Zm4 6v3h8v-3H8Zm10-3a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z"/></svg>',
        'backup' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5a7 7 0 1 1-6.32 4H3l4-4 4 4H7.9A5 5 0 1 0 12 7V5Zm-1 4h2v4l3 2-1 1.7-4-2.7V9Z"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.5 2h3l.5 3a7 7 0 0 1 1.6.7L18 4l2 2-1.7 2.4c.3.5.5 1 .7 1.6l3 .5v3l-3 .5a7 7 0 0 1-.7 1.6L20 18l-2 2-2.4-1.7c-.5.3-1 .5-1.6.7l-.5 3h-3l-.5-3a7 7 0 0 1-1.6-.7L6 20l-2-2 1.7-2.4c-.3-.5-.5-1-.7-1.6l-3-.5v-3l3-.5c.2-.6.4-1.1.7-1.6L4 6l2-2 2.4 1.7c.5-.3 1-.5 1.6-.7l.5-3ZM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z"/></svg>',
        default => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5h14v14H5V5Z"/></svg>',
    };

    $configuracionRestaurante = null;
    try {
        $configuracionRestaurante = \App\Models\ConfiguracionRestaurante::query()->first();
    } catch (\Throwable $exception) {
        $configuracionRestaurante = null;
    }

    $restaurantName = $configuracionRestaurante?->nombre ?: 'Restaurante Restaurante Demo';
    $restaurantLogo = $configuracionRestaurante?->logo_path ?: 'images/restaurante_demo-logo.png';
    $restaurantTagline = 'Bar & Dinner';
    $dashboardRouteName = match ($roleCode) {
        'ADMINISTRADOR' => 'admin.index',
        'SUPERVISOR' => 'supervisor.index',
        'CAJERO' => 'caja.index',
        default => 'dashboard',
    };
    $dashboardUrl = $hasTeam && in_array($dashboardRouteName, ['admin.index', 'supervisor.index', 'caja.index'], true)
        ? route($dashboardRouteName, ['current_team' => $currentTeam])
        : route('dashboard');
    $showModuleExit = ! request()->routeIs($dashboardRouteName);

    if ($roleCode === 'ADMINISTRADOR') {
        $navGroups = [
            'COMEDOR' => [
                ['label' => 'Inicio', 'href' => $routeFor('admin.index'), 'active' => request()->routeIs('admin.index'), 'icon' => 'home'],
                ['label' => 'Mesas', 'href' => $routeFor('admin.mesas-control.index'), 'active' => request()->routeIs('admin.mesas-control.*'), 'icon' => 'tables'],
                ['label' => 'Administrar mesas', 'resource' => 'mesas', 'icon' => 'tables'],
                ['label' => 'Órdenes para llevar', 'href' => $routeFor('admin.ordenes-llevar.index'), 'active' => request()->routeIs('admin.ordenes-llevar.*'), 'icon' => 'takeaway'],
                ['label' => 'Servicio rápido', 'href' => $routeFor('admin.servicio-rapido'), 'active' => request()->routeIs('admin.servicio-rapido*'), 'icon' => 'takeaway'],
                ['label' => 'Caja', 'href' => $routeFor('caja.index'), 'active' => request()->routeIs('caja.*'), 'icon' => 'cash'],
                ['label' => 'Cocina', 'href' => $routeFor('cocina.index'), 'active' => request()->routeIs('cocina.*'), 'icon' => 'kitchen'],
                ['label' => 'Salida cocina', 'href' => $routeFor('salida-cocina.index'), 'active' => request()->routeIs('salida-cocina.*'), 'icon' => 'kitchen'],
                ['label' => 'Barra', 'href' => $routeFor('barra.index'), 'active' => request()->routeIs('barra.*'), 'icon' => 'bar'],
            ],
            'CAJA' => [
                ['label' => 'Caja', 'href' => $routeFor('caja.index'), 'active' => request()->routeIs('caja.*'), 'icon' => 'cash'],
                ['label' => 'Órdenes del día', 'href' => $routeFor('admin.ordenes-llevar.index'), 'active' => request()->routeIs('admin.ordenes-llevar.*'), 'icon' => 'takeaway'],
                ...($canViewReports ? [
                    ['label' => 'Reportes de ventas', 'href' => $routeFor('admin.reportes.ventas'), 'active' => request()->routeIs('admin.reportes.*'), 'icon' => 'chart'],
                ] : []),
            ],
            'MENÚ' => [
                ['label' => 'Estaciones', 'resource' => 'estaciones', 'icon' => 'kitchen'],
                ['label' => 'Categorías', 'resource' => 'categorias', 'icon' => 'tag'],
                ['label' => 'Productos', 'resource' => 'productos', 'icon' => 'product'],
                ['label' => 'Modificadores', 'resource' => 'modificadores', 'icon' => 'sliders'],
                ['label' => 'Opciones', 'resource' => 'opciones-modificador', 'icon' => 'sliders'],
            ],
            'ALMACÉN' => [
                ['label' => 'Existencias', 'href' => $routeFor('admin.inventario.index'), 'active' => request()->routeIs('admin.inventario.index'), 'icon' => 'box'],
                ['label' => 'Compras', 'href' => $routeFor('admin.inventario.compras'), 'active' => request()->routeIs('admin.inventario.compras'), 'icon' => 'truck'],
                ['label' => 'Recetas', 'href' => $routeFor('admin.inventario.recetas'), 'active' => request()->routeIs('admin.inventario.recetas'), 'icon' => 'recipe'],
                ['label' => 'Proveedores', 'href' => $routeFor('admin.inventario.proveedores'), 'active' => request()->routeIs('admin.inventario.proveedores'), 'icon' => 'truck'],
                ['label' => 'Conteos', 'href' => $routeFor('admin.inventario.conteos'), 'active' => request()->routeIs('admin.inventario.conteos'), 'icon' => 'count'],
            ],
            'REPORTES' => [
                ...($canViewReports ? [
                    ['label' => 'Ventas', 'href' => $routeFor('admin.reportes.ventas'), 'active' => request()->routeIs('admin.reportes.*'), 'icon' => 'chart'],
                ] : []),
                ['label' => 'Inventario', 'href' => $routeFor('admin.inventario.index'), 'active' => request()->routeIs('admin.inventario.*'), 'icon' => 'box'],
            ],
            'CONFIGURACIÓN' => [
                ['label' => 'Usuarios', 'resource' => 'usuarios', 'icon' => 'users'],
                ['label' => 'Roles', 'resource' => 'roles', 'icon' => 'shield'],
                ['label' => 'Permisos', 'resource' => 'permisos', 'icon' => 'shield'],
                ['label' => 'Dispositivos', 'resource' => 'dispositivos', 'icon' => 'device'],
                ['label' => 'Impresoras', 'resource' => 'impresoras', 'icon' => 'printer'],
                ['label' => 'Respaldos', 'resource' => 'respaldos', 'icon' => 'backup'],
                ['label' => 'Estado del sistema', 'resource' => 'sistema-estado', 'icon' => 'device'],
                ['label' => 'Configuración', 'resource' => 'configuracion', 'icon' => 'settings'],
            ],
        ];
    } else {
        $navGroups = [
            'COMEDOR' => [],
        ];

        if (in_array($roleCode, ['CAJERO', 'SUPERVISOR'], true)) {
            $navGroups['COMEDOR'][] = ['label' => 'Caja', 'href' => $routeFor('caja.index'), 'active' => request()->routeIs('caja.*'), 'icon' => 'cash'];
        }

        if ($roleCode === 'SUPERVISOR') {
            $navGroups['COMEDOR'][] = ['label' => 'Supervisor', 'href' => $routeFor('supervisor.index'), 'active' => request()->routeIs('supervisor.*'), 'icon' => 'shield'];
        }
    }

    $navGroups = collect($navGroups)
        ->map(function ($items) use ($routeFor) {
            return collect($items)->map(function ($item) use ($routeFor) {
                $href = $item['href'] ?? $routeFor('admin.crud.index', ['resource' => $item['resource']]);
                $active = $item['active'] ?? (
                    request()->routeIs('admin.crud.*')
                    && request()->route('resource') === ($item['resource'] ?? null)
                );

                return $item + ['href' => $href, 'active' => $active];
            })->values();
        })
        ->filter(fn ($items) => $items->isNotEmpty());
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    
    <head>
        @include('partials.head')

        {{-- Aplicación web instalable (PWA) --}}
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <meta name="theme-color" content="#0f241b">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Restaurante Restaurante Demo">
        <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    </head>

    <body class="admin-page admin-touch-ui min-h-screen antialiased">
        @if (session('error') || $errors->any())
            <div class="fixed right-4 top-4 z-[100] max-w-md rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900 shadow-[0_18px_46px_rgba(180,83,9,0.20)]">
                <div class="flex items-start gap-3">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-amber-500 text-xs font-bold text-white">!</span>
                    <span class="pt-1">{{ session('error') ?? $errors->first() }}</span>
                </div>
            </div>
        @endif

        <div class="admin-layout">
            <header class="admin-topbar" data-admin-topbar>
                <div class="admin-topbar-brand">
                    <img src="{{ asset($restaurantLogo) }}" alt="{{ $restaurantName }}" class="admin-topbar-logo">
                    <div class="admin-topbar-copy">
                        <div class="admin-topbar-name">{{ $restaurantName }}</div>
                        <div class="admin-topbar-subtitle">{{ $restaurantTagline }}</div>
                    </div>
                </div>

                <button type="button" class="admin-topbar-menu-button" data-admin-topnav-toggle aria-expanded="false">
                    <span></span>
                    <span></span>
                    <span></span>
                    <strong>Menú</strong>
                </button>

                <nav class="admin-topnav" data-admin-topnav aria-label="Navegacion principal">
                    @foreach ($navGroups as $group => $items)
                        @php
                            $groupKey = \Illuminate\Support\Str::slug($group);
                            $groupActive = $items->contains(fn ($item) => (bool) $item['active']);
                        @endphp

                        <details class="admin-topnav-group" data-admin-nav-group="{{ $groupKey }}">
                            <summary class="{{ $groupActive ? 'is-active' : '' }}">
                                <span class="admin-topnav-icon admin-nav-icon">{!! $icon($items->first()['icon'] ?? 'home') !!}</span>
                                <span>{{ $group }}</span>
                                <span class="admin-topnav-chevron" aria-hidden="true">⌄</span>
                            </summary>
                            <div class="admin-topnav-menu">
                                @foreach ($items as $item)
                                    <a href="{{ $item['href'] }}" class="admin-topnav-link {{ $item['active'] ? 'is-active' : '' }}">
                                        <span class="admin-topnav-link-icon admin-nav-icon">{!! $icon($item['icon'] ?? 'home') !!}</span>
                                        <span class="admin-nav-text">{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </nav>

                <div class="admin-topbar-status">
                    <x-module-window-controls :exit-url="$dashboardUrl" :show-exit="$showModuleExit" />

                    <details class="admin-topbar-user">
                        <summary>
                            <span class="admin-user-avatar">{{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}</span>
                            <span class="admin-user-copy">
                                <span>{{ auth()->user()?->name ?? 'Administrador' }}</span>
                                <small>{{ auth()->user()?->role?->nombre ?? 'Sesion activa' }}</small>
                            </span>
                            <span aria-hidden="true">⌄</span>
                        </summary>
                        <div class="admin-topbar-user-menu">
                            <a href="{{ route('profile.edit') }}">Perfil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">Cerrar sesión</button>
                            </form>
                        </div>
                    </details>

                    <div class="admin-topbar-clock">
                        <span data-admin-date>{{ now()->format('d/m/Y') }}</span>
                        <strong data-admin-clock>{{ now()->format('h:i a') }}</strong>
                        <small><span class="admin-live-dot"></span> Conectado</small>
                    </div>
                </div>
            </header>

            <main class="admin-stage">
                {{ $slot }}
            </main>
        </div>

        @persist('toast')
            <flux:toast />
        @endpersist

        @fluxScripts
        @include('partials.touch-keyboard-viewport')
    </body>
</html>
