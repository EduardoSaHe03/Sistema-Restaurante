<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $htmlClass ?? '' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, maximum-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'Restaurante Restaurante Demo') : config('app.name', 'Restaurante Restaurante Demo') }}</title>

        <link rel="icon" href="{{ asset('images/restaurante_demo-logo.png') }}" type="image/png">
        <link rel="apple-touch-icon" href="{{ asset('images/restaurante_demo-logo.png') }}">
        <link rel="manifest" href="{{ asset('manifest-mesero.webmanifest') }}">
        <meta name="theme-color" content="#10264a">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Restaurante Demo Mesero">

        <style>
            *, *::before, *::after { box-sizing: border-box; }
            html { min-height: 100%; -webkit-text-size-adjust: 100%; }
            body { margin: 0; min-height: 100dvh; font-family: Arial, Helvetica, system-ui, sans-serif; }
            button, input, select, textarea { font: inherit; }
            button, a { -webkit-tap-highlight-color: transparent; }
            .waiter-lite-main { min-height: 100dvh; padding: 0; }
        </style>
        @stack('head')
    </head>
    <body class="{{ $bodyClass ?? '' }}">
        <main class="{{ $mainClass ?? 'waiter-lite-main' }}">
            @yield('content')
        </main>

        <script>
            if ('serviceWorker' in navigator && (window.isSecureContext || ['localhost', '127.0.0.1'].includes(window.location.hostname))) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
                }, { once: true });
            }
        </script>
        @stack('scripts')
    </body>
</html>
