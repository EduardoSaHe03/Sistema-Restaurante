<?php
/**ew iweje jiuj ijw */
return [
    'windows' => [
        'web_service' => env('RUNTIME_WEB_SERVICE', 'SistemaRestauranteWeb'),
        'supervisor_task' => env('RUNTIME_SUPERVISOR_TASK', 'SistemaRestaurante-Runtime'),
        'web_port' => (int) env('RUNTIME_WEB_PORT', 8000),
        'reverb_port' => (int) env('RUNTIME_REVERB_PORT', 8080),
        'php_worker_ports' => array_values(array_filter(array_map(
            static fn (string $port): int => (int) trim($port),
            explode(',', (string) env('RUNTIME_PHP_WORKER_PORTS', '9071,9072,9073,9074'))
        ))),
        'state_file' => storage_path('app/runtime/windows-runtime.json'),
    ],
];
