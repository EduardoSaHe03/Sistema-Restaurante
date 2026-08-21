<?php

test('browser autoprint is guarded against refresh duplicates', function () {
    $view = view('partials.browser-autoprint', [
        'enabled' => true,
        'printKey' => 'ticket-test-1',
        'delay' => 250,
    ])->render();

    expect($view)->toContain('restaurant.printed.')
        ->and($view)->toContain('sessionStorage.getItem(storageKey)')
        ->and($view)->toContain('sessionStorage.setItem(storageKey')
        ->and($view)->toContain('window.print()');
});

test('pwa service worker keeps mutable restaurant traffic out of cache', function () {
    $serviceWorker = file_get_contents(public_path('sw.js'));
    $manifest = file_get_contents(public_path('manifest.webmanifest'));

    expect($serviceWorker)->toContain("request.method !== 'GET'")
        ->and($serviceWorker)->toContain("request.url.includes('/livewire/')")
        ->and($serviceWorker)->toContain("request.url.includes('/api/')")
        ->and($serviceWorker)->toContain('/offline')
        ->and($manifest)->toContain('"display": "standalone"')
        ->and($manifest)->toContain('"scope": "/"');
});

test('reverb and polling fallback are configured for lan operation', function () {
    $reverbConfig = file_get_contents(config_path('reverb.php'));

    expect($reverbConfig)->toContain("'host' => env('REVERB_SERVER_HOST', '0.0.0.0')")
        ->and((int) config('reverb.servers.reverb.port'))->toBe(8080)
        ->and((int) config('restaurant_realtime.fallback_poll_ms'))->toBeGreaterThanOrEqual(5000)
        ->and((int) config('restaurant_realtime.safety_poll_ms'))->toBeGreaterThanOrEqual(30000);
});

test('station launcher opens operational routes and supports kiosk printing', function () {
    $script = file_get_contents(base_path('scripts/abrir_estacion_restaurante.ps1'));

    expect($script)->toContain("ValidateSet('ADMIN','CAJA','COCINA','BARRA')")
        ->and($script)->toContain('/restaurante-principal/caja')
        ->and($script)->toContain('/restaurante-principal/cocina')
        ->and($script)->toContain('/restaurante-principal/barra')
        ->and($script)->toContain('--kiosk-printing')
        ->and($script)->toContain('/up')
        ->and($script)->toContain('AllowOpenWhenUnavailable')
        ->and($script)->toContain('No se abre la estacion para evitar operaciones ambiguas');
});
