<?php

namespace App\Console\Commands;

use App\Models\Mesa;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Throwable;

class PerformanceCheck extends Command
{
    protected $signature = 'restaurante:performance-check
        {--json : Imprime el resultado como JSON}
        {--repeat=1 : Repite los probes de rutas en el mismo proceso}
        {--sleep-ms=0 : Espera entre repeticiones para pruebas prolongadas}';

    protected $description = 'Mide rutas criticas, assets, imagenes y patrones JS de rendimiento sin ejecutar operaciones destructivas';

    public function handle(Kernel $kernel): int
    {
        $repeat = max(1, (int) $this->option('repeat'));
        $sleepMs = max(0, (int) $this->option('sleep-ms'));
        $memoryStart = memory_get_usage(true);
        $routeSamples = [];

        for ($iteration = 1; $iteration <= $repeat; $iteration++) {
            $routeSamples[] = $this->probeRoutes($kernel);

            if ($iteration < $repeat && $sleepMs > 0) {
                usleep($sleepMs * 1000);
            }
        }

        $report = [
            'generated_at' => now()->toIso8601String(),
            'budgets' => [
                'route_wall_ms' => 1000,
                'route_queries' => 80,
                'largest_product_image_kb' => 180,
                'safety_poll_ms_when_realtime_connected' => 300000,
            ],
            'repeat' => [
                'iterations' => $repeat,
                'sleep_ms' => $sleepMs,
            ],
            'routes' => $this->summarizeRouteSamples($routeSamples),
            'assets' => $this->assetReport(),
            'images' => $this->imageReport(),
            'javascript' => $this->javascriptReport(),
            'runtime' => $this->runtimeReport(),
            'memory' => [
                'start_mb' => round($memoryStart / 1024 / 1024, 2),
                'end_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
                'delta_mb' => round((memory_get_usage(true) - $memoryStart) / 1024 / 1024, 2),
            ],
        ];

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return self::SUCCESS;
        }

        $this->info('Rutas criticas');
        $this->table(
            ['Ruta', 'HTTP', 'ms', 'queries', 'query ms', 'HTML KB'],
            array_map(fn (array $row): array => [
                $row['name'],
                $row['status'],
                $row['wall_ms_avg'],
                $row['queries'],
                $row['query_ms_avg'],
                $row['html_kb'],
            ], $report['routes'])
        );

        $this->info('Assets');
        $this->table(['Archivo', 'KB', 'gzip KB'], array_map(fn (array $row): array => [
            $row['name'],
            $row['kb'],
            $row['gzip_kb'],
        ], $report['assets']));

        $this->info('Resumen');
        $this->line('Imagenes productos: '.$report['images']['count'].' archivos, '.$report['images']['total_mb'].' MB total, mayor '.$report['images']['largest_kb'].' KB.');
        $this->line('JS: '.$report['javascript']['set_interval'].' setInterval, '.$report['javascript']['echo_channel_direct'].' Echo.channel directos, '.$report['javascript']['service_worker_register'].' serviceWorker.register.');
        $this->line('OPcache CLI: '.($report['runtime']['opcache_cli_enabled'] ? 'activo' : 'inactivo'));
        $this->line('Memoria PHP: inicio '.$report['memory']['start_mb'].' MB, final '.$report['memory']['end_mb'].' MB, pico '.$report['memory']['peak_mb'].' MB.');

        return self::SUCCESS;
    }

    /** @return list<array<string, mixed>> */
    private function probeRoutes(Kernel $kernel): array
    {
        $user = User::query()
            ->whereHas('role', fn ($query) => $query->where('codigo', 'ADMINISTRADOR'))
            ->with('currentTeam')
            ->first();

        $team = $user?->currentTeam;

        if (! $user || ! $team) {
            return [[
                'name' => 'sin_usuario_admin',
                'status' => 'SKIP',
                'wall_ms' => 0,
                'queries' => 0,
                'query_ms' => 0,
                'html_kb' => 0,
            ]];
        }

        $params = ['current_team' => $team->slug];
        $routes = [
            'admin.index' => $params,
            'admin.mesas-control.index' => $params,
            'admin.ordenes-llevar.index' => $params,
            'admin.inventario.index' => $params,
            'caja.index' => $params,
            'mesero.index' => $params,
            'cocina.index' => $params,
            'barra.index' => $params,
            'salida-cocina.index' => $params,
        ];

        if ($mesa = Mesa::query()->where('activa', true)->first()) {
            $routes['mesero.mesa'] = $params + ['mesa' => $mesa->id];
        }

        Auth::login($user);

        return collect($routes)
            ->map(function (array $routeParams, string $name) use ($kernel): array {
                if (! Route::has($name)) {
                    return [
                        'name' => $name,
                        'status' => 'MISSING',
                        'wall_ms' => 0,
                        'queries' => 0,
                        'query_ms' => 0,
                        'html_kb' => 0,
                    ];
                }

                DB::flushQueryLog();
                DB::enableQueryLog();

                $request = Request::create(route($name, $routeParams, false), 'GET', [], [], [], [
                    'HTTP_ACCEPT' => 'text/html',
                    'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
                ]);

                $request->setLaravelSession(app('session.store'));
                $request->session()->put(Auth::getName(), Auth::id());

                $start = hrtime(true);

                try {
                    $response = $kernel->handle($request);
                    $kernel->terminate($request, $response);

                    $content = method_exists($response, 'getContent') ? (string) $response->getContent() : '';
                    $queries = DB::getQueryLog();
                    DB::disableQueryLog();

                    return [
                        'name' => $name,
                        'status' => $response->getStatusCode(),
                        'wall_ms' => round((hrtime(true) - $start) / 1_000_000, 2),
                        'queries' => count($queries),
                        'query_ms' => round(collect($queries)->sum('time'), 2),
                        'html_kb' => round(strlen($content) / 1024, 1),
                    ];
                } catch (Throwable $error) {
                    $queries = DB::getQueryLog();
                    DB::disableQueryLog();

                    return [
                        'name' => $name,
                        'status' => 'ERROR',
                        'wall_ms' => round((hrtime(true) - $start) / 1_000_000, 2),
                        'queries' => count($queries),
                        'query_ms' => round(collect($queries)->sum('time'), 2),
                        'html_kb' => 0,
                        'error' => $error->getMessage(),
                    ];
                }
            })
            ->values()
            ->all();
    }

    /**
     * @param list<list<array<string, mixed>>> $samples
     * @return list<array<string, mixed>>
     */
    private function summarizeRouteSamples(array $samples): array
    {
        return collect($samples)
            ->flatten(1)
            ->groupBy('name')
            ->map(function ($rows, string $name): array {
                $wallTimes = $rows->pluck('wall_ms')->map(fn ($value) => (float) $value);
                $queryTimes = $rows->pluck('query_ms')->map(fn ($value) => (float) $value);

                return [
                    'name' => $name,
                    'status' => $rows->pluck('status')->unique()->implode(','),
                    'samples' => $rows->count(),
                    'wall_ms_avg' => round($wallTimes->avg() ?? 0, 2),
                    'wall_ms_min' => round($wallTimes->min() ?? 0, 2),
                    'wall_ms_max' => round($wallTimes->max() ?? 0, 2),
                    'queries' => (int) round($rows->pluck('queries')->avg() ?? 0),
                    'query_ms_avg' => round($queryTimes->avg() ?? 0, 2),
                    'html_kb' => round((float) ($rows->pluck('html_kb')->max() ?? 0), 1),
                ];
            })
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function assetReport(): array
    {
        $path = public_path('build/assets');

        if (! is_dir($path)) {
            return [];
        }

        return collect(File::files($path))
            ->map(function ($file): array {
                $contents = File::get($file->getPathname());

                return [
                    'name' => $file->getFilename(),
                    'kb' => round($file->getSize() / 1024, 1),
                    'gzip_kb' => round(strlen(gzencode($contents, 9)) / 1024, 1),
                ];
            })
            ->sortBy('name')
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function imageReport(): array
    {
        $path = public_path('images/productos');

        if (! is_dir($path)) {
            return [
                'count' => 0,
                'total_mb' => 0,
                'largest_kb' => 0,
                'largest' => [],
            ];
        }

        $images = collect(File::allFiles($path))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'avif'], true))
            ->map(function ($file): array {
                $size = @getimagesize($file->getPathname()) ?: [0, 0];

                return [
                    'name' => $file->getFilename(),
                    'bytes' => $file->getSize(),
                    'kb' => round($file->getSize() / 1024, 1),
                    'width' => (int) ($size[0] ?? 0),
                    'height' => (int) ($size[1] ?? 0),
                ];
            })
            ->sortByDesc('bytes')
            ->values();

        return [
            'count' => $images->count(),
            'total_mb' => round($images->sum('bytes') / 1024 / 1024, 2),
            'largest_kb' => $images->first()['kb'] ?? 0,
            'largest' => $images->take(5)->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function javascriptReport(): array
    {
        $paths = [
            resource_path('js'),
            resource_path('views'),
        ];

        $contents = collect($paths)
            ->filter(fn (string $path) => is_dir($path))
            ->flatMap(fn (string $path) => File::allFiles($path))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['js', 'php'], true))
            ->map(fn ($file) => File::get($file->getPathname()))
            ->implode("\n");

        return [
            'set_interval' => substr_count($contents, 'setInterval'),
            'set_timeout' => substr_count($contents, 'setTimeout'),
            'add_event_listener' => substr_count($contents, 'addEventListener'),
            'echo_channel_direct' => substr_count($contents, 'Echo.channel'),
            'realtime_listen_helper' => substr_count($contents, 'restaurantRealtimeListen'),
            'service_worker_register' => substr_count($contents, 'serviceWorker.register'),
        ];
    }

    /** @return array<string, mixed> */
    private function runtimeReport(): array
    {
        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;

        return [
            'php_version' => PHP_VERSION,
            'opcache_cli_enabled' => (bool) ($opcache['opcache_enabled'] ?? false),
            'realtime_fallback_poll_ms' => (int) config('restaurant_realtime.fallback_poll_ms'),
            'realtime_safety_poll_ms' => (int) config('restaurant_realtime.safety_poll_ms'),
        ];
    }
}
