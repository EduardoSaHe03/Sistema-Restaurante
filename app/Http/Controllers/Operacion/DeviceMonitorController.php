<?php

namespace App\Http\Controllers\Operacion;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionRestaurante;
use App\Models\Dispositivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class DeviceMonitorController extends Controller
{
    public function heartbeat(Request $request, string $currentTeam): JsonResponse
    {
        $data = $request->validate([
            'codigo' => ['required', 'string', 'max:60'],
            'nombre' => ['nullable', 'string', 'max:120'],
            'tipo' => ['required', 'in:SERVIDOR,TABLETA,COCINA,BARRA,CAJA,ADMINISTRACION'],
            'pantalla' => ['nullable', 'string', 'max:80'],
            'latencia_ms' => ['nullable', 'integer', 'min:0', 'max:60000'],
            'online' => ['nullable', 'boolean'],
            'url' => ['nullable', 'string', 'max:255'],
        ]);

        $latencia = (int) ($data['latencia_ms'] ?? 0);
        $estado = ($data['online'] ?? true) && $latencia <= 5000
            ? 'EN_LINEA'
            : 'SIN_CONEXION';

        $dispositivo = Dispositivo::query()->updateOrCreate(
            ['codigo' => Str::upper($data['codigo'])],
            [
                'nombre' => $data['nombre'] ?: $this->nombrePorTipo($data['tipo']),
                'tipo' => $data['tipo'],
                'ip_address' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
                'ultimo_ping_at' => now(),
                'estado' => $estado,
                'metadata' => [
                    'pantalla' => $data['pantalla'] ?? null,
                    'latencia_ms' => $latencia,
                    'url' => $data['url'] ?? null,
                    'usuario_id' => $request->user()?->id,
                    'usuario' => $request->user()?->name,
                    'equipo' => $request->header('X-Device-Name'),
                    'actualizado_por_monitor' => true,
                ],
            ]
        );

        return response()->json([
            'ok' => true,
            'server_time' => now()->toISOString(),
            'dispositivo' => [
                'codigo' => $dispositivo->codigo,
                'estado' => $dispositivo->estado,
                'ultimo_ping_at' => $dispositivo->ultimo_ping_at?->toISOString(),
            ],
        ]);
    }

    public function estado(Request $request, string $currentTeam): JsonResponse
    {
        $ahora = now();
        $dispositivos = Dispositivo::query()
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get()
            ->map(function (Dispositivo $dispositivo) use ($ahora): array {
                $segundos = $dispositivo->ultimo_ping_at
                    ? $dispositivo->ultimo_ping_at->diffInSeconds($ahora)
                    : null;
                $estadoCalculado = $this->estadoCalculado($dispositivo, $segundos);

                $estadoPersistente = $estadoCalculado === 'SIN_CONEXION' ? 'SIN_CONEXION' : 'EN_LINEA';

                if ($dispositivo->estado !== 'MANTENIMIENTO' && $dispositivo->estado !== $estadoPersistente) {
                    $dispositivo->forceFill(['estado' => $estadoPersistente])->save();
                }

                return [
                    'codigo' => $dispositivo->codigo,
                    'nombre' => $dispositivo->nombre,
                    'tipo' => $dispositivo->tipo,
                    'estado' => $dispositivo->estado === 'MANTENIMIENTO' ? 'MANTENIMIENTO' : $estadoCalculado,
                    'segundos_desde_ping' => $segundos,
                    'ultimo_ping' => $dispositivo->ultimo_ping_at?->format('H:i:s'),
                    'ip' => $dispositivo->ip_address,
                    'pantalla' => data_get($dispositivo->metadata, 'pantalla'),
                    'latencia_ms' => data_get($dispositivo->metadata, 'latencia_ms'),
                ];
            });

        return response()->json([
            'ok' => true,
            'checked_at' => $ahora->toISOString(),
            'resumen' => [
                'total' => $dispositivos->count(),
                'en_linea' => $dispositivos->where('estado', 'EN_LINEA')->count(),
                'lentos' => $dispositivos->where('estado', 'LENTO')->count(),
                'sin_conexion' => $dispositivos->where('estado', 'SIN_CONEXION')->count(),
                'mantenimiento' => $dispositivos->where('estado', 'MANTENIMIENTO')->count(),
            ],
            'dispositivos' => $dispositivos->values(),
            'impresoras' => $this->estadoImpresoras(),
        ]);
    }

    private function estadoCalculado(Dispositivo $dispositivo, ?int $segundos): string
    {
        if ($dispositivo->estado === 'MANTENIMIENTO') {
            return 'MANTENIMIENTO';
        }

        if ($segundos === null || $segundos > 45) {
            return 'SIN_CONEXION';
        }

        $latencia = (int) data_get($dispositivo->metadata, 'latencia_ms', 0);

        return $segundos > 20 || $latencia > 2500 ? 'LENTO' : 'EN_LINEA';
    }

    private function estadoImpresoras(): array
    {
        $configuracion = ConfiguracionRestaurante::query()->first();
        $impresoras = $configuracion?->configuracion_impresoras;

        if (! is_array($impresoras)) {
            return [];
        }

        return collect($impresoras)
            ->map(function ($config, $key): array {
                $item = is_array($config) ? $config : [];
                $tipo = Str::upper((string) Arr::get($item, 'tipo', Arr::get($item, 'conexion', '')));
                $ip = Arr::get($item, 'ip') ?: Arr::get($item, 'ip_address');
                $puerto = (int) (Arr::get($item, 'puerto') ?: 9100);

                $estado = 'NO_VERIFICABLE';
                $detalle = 'Requiere prueba desde el equipo donde esta conectada.';

                if ($ip) {
                    $inicio = microtime(true);
                    $socket = @fsockopen((string) $ip, $puerto, $errno, $errstr, 0.45);

                    if ($socket) {
                        fclose($socket);
                        $estado = 'EN_LINEA';
                        $detalle = 'Puerto '.$puerto.' responde en '.(int) round((microtime(true) - $inicio) * 1000).' ms.';
                    } else {
                        $estado = 'SIN_CONEXION';
                        $detalle = trim((string) $errstr) ?: 'No responde en red.';
                    }
                }

                return [
                    'codigo' => is_string($key) ? $key : ('IMPRESORA_'.$key),
                    'nombre' => Arr::get($item, 'nombre', is_string($key) ? $key : 'Impresora'),
                    'tipo' => $tipo ?: 'SIN_TIPO',
                    'area' => Arr::get($item, 'area', Arr::get($item, 'uso', '-')),
                    'ip' => $ip,
                    'estado' => $estado,
                    'detalle' => $detalle,
                ];
            })
            ->values()
            ->all();
    }

    private function nombrePorTipo(string $tipo): string
    {
        return match ($tipo) {
            'TABLETA' => 'Tableta',
            'COCINA' => 'Pantalla cocina',
            'BARRA' => 'Pantalla barra',
            'CAJA' => 'Caja',
            'ADMINISTRACION' => 'Administracion',
            default => 'Dispositivo',
        };
    }
}
