<?php

test('production installer uses bundled php and preserves existing secrets', function () {
    $installer = file_get_contents(base_path('INSTALAR_SISTEMA_RESTAURANTE.ps1'));

    expect($installer)->toContain('runtime\php-8.4.24\php.exe')
        ->and($installer)->toContain("APP_KEY existente conservada")
        ->and($installer)->toContain("Copy-Item -LiteralPath (Join-Path \$ProjectPath '.env.example')")
        ->and($installer)->toContain('CREATE DATABASE IF NOT EXISTS')
        ->and($installer)->toContain('runtime\mysql\bin\mysqld.exe')
        ->and($installer)->toContain('--initialize-insecure')
        ->and($installer)->toContain('CREATE USER IF NOT EXISTS')
        ->and($installer)->toContain('ALTER USER')
        ->and($installer)->toContain('ProductionInfrastructureSeeder')
        ->and($installer)->toContain('ProductionBaseSeeder')
        ->and($installer)->not->toContain('DemoSeeder');
});

test('windows tasks use stable idempotent names', function () {
    $backupConfig = config('restaurant_backup.task_name');
    $backupScript = file_get_contents(base_path('scripts/registrar_tarea_respaldo.ps1'));
    $runtimeScript = file_get_contents(base_path('scripts/instalar_runtime_windows.ps1'));

    expect($backupConfig)->toBe('Respaldo automatico')
        ->and($backupScript)->toContain("[string]\$TaskName='Respaldo automatico'")
        ->and($backupScript)->toContain('Register-ScheduledTask')
        ->and($backupScript)->toContain('-Force')
        ->and($runtimeScript)->toContain('$backupTaskName')
        ->and($runtimeScript)->not->toContain("TaskName 'SistemaRestaurante-BackupDiario'");
});

test('diagnostic script is read only and checks operational surface', function () {
    $diagnostic = file_get_contents(base_path('DIAGNOSTICAR_SISTEMA.ps1'));

    expect($diagnostic)->toContain('SISTEMA RESTAURANTE')
        ->and($diagnostic)->toContain('PHP 8.4.24')
        ->and($diagnostic)->toContain('Servicio MySQL')
        ->and($diagnostic)->toContain("'SistemaRestaurante-Runtime'")
        ->and($diagnostic)->toContain('Get-ScheduledTask')
        ->and($diagnostic)->toContain('Firewall')
        ->and($diagnostic)->toContain('SISTEMA OPERATIVO')
        ->and($diagnostic)->not->toContain('Register-ScheduledTask')
        ->and($diagnostic)->not->toContain('New-NetFirewallRule')
        ->and($diagnostic)->not->toContain('Set-EnvValue');
});

test('commercial package is prepared for offline runtime without operational data', function () {
    $packageScript = file_get_contents(base_path('scripts/crear_paquete_comercial.ps1'));

    expect($packageScript)->toContain('/runtime/php-8.4.24/php.exe')
        ->and($packageScript)->toContain('/runtime/caddy/caddy.exe')
        ->and($packageScript)->toContain('*.log')
        ->and($packageScript)->toContain('storage\mysql-data')
        ->and($packageScript)->toContain('ZIP comercial contiene una entrada prohibida');
});

test('caddy template blocks sensitive paths and keeps lan headers', function () {
    $template = file_get_contents(base_path('scripts/Caddyfile.template'));

    expect($template)->toContain('@blocked')
        ->and($template)->toContain('/.env')
        ->and($template)->toContain('/storage/*')
        ->and($template)->toContain('/vendor/*')
        ->and($template)->toContain('X-Content-Type-Options nosniff')
        ->and($template)->toContain('php_fastcgi __UPSTREAMS__');
});
