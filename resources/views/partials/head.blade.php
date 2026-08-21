<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}" />

@if ((string) config('broadcasting.default') === 'reverb' && config('restaurant_realtime.enabled', true))
    <meta name="restaurant-realtime"
          data-enabled="1"
          data-key="{{ config('broadcasting.connections.reverb.key') }}"
          data-host="{{ request()->getHost() }}"
          data-port="{{ config('broadcasting.connections.reverb.options.port', 8080) }}"
          data-scheme="{{ config('broadcasting.connections.reverb.options.scheme', 'http') }}" />
@endif

@if (auth()->check() && filled(request()->route('current_team')))
    <meta name="device-monitor-heartbeat-url" content="{{ route('monitor.heartbeat', ['current_team' => request()->route('current_team')]) }}" />
    @if (auth()->user()?->role?->codigo === 'ADMINISTRADOR')
        <meta name="device-monitor-status-url" content="{{ route('admin.monitor.estado', ['current_team' => request()->route('current_team')]) }}" />
    @endif
@endif

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="{{ asset('images/restaurante_demo-logo.png') }}" type="image/png">
<link rel="apple-touch-icon" href="{{ asset('images/restaurante_demo-logo.png') }}">
@php
    $manifestFile = request()->routeIs('mesero.*')
        ? 'manifest-mesero.webmanifest'
        : 'manifest.webmanifest';
@endphp
<link rel="manifest" href="{{ asset($manifestFile) }}">
<meta name="theme-color" content="#0f241b">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Restaurante Restaurante Demo">

@unless (request()->routeIs('mesero.*'))
    @fonts
@endunless

@vite(['resources/css/app.css', 'resources/js/app.js'])

@unless (request()->routeIs('mesero.*'))
    @fluxAppearance
@endunless
