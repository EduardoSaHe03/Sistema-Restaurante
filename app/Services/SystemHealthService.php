<?php

namespace App\Services;

use App\Models\Respaldo;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class SystemHealthService
{
    public function __construct(private readonly RestaurantBackupService $backupService)
    {
    }

    /**
     * @return array{overall: string, checks: array<int, array<string, mixed>>, checked_at: string}
     */
    public function check(): array
    {
        $checks = [
            $this->applicationCheck(),
            $this->databaseCheck(),
            $this->storageCheck(),
            $this->logsCheck(),
            $this->backupDirectoryCheck(),
            $this->backupToolsCheck(),
            $this->lastBackupCheck(),
            $this->automaticBackupCheck(),
            $this->diskCheck(),
            $this->permissionsCheck(),
            $this->securityCheck(),
            $this->versionCheck(),
            $this->productionRuntimeCheck(),
            $this->reverbCheck(),
        ];

        $overall = collect($checks)->contains(fn (array $check) => $check['status'] === 'ERROR')
            ? 'ERROR'
            : (collect($checks)->contains(fn (array $check) => $check['status'] === 'WARN') ? 'WARN' : 'OK');

        return [
            'overall' => $overall,
            'checks' => $checks,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function applicationCheck(): array
    {
        return $this->result(
            'Aplicacion Laravel',
            app()->environment('production') && config('app.debug') === false ? 'OK' : 'WARN',
            app()->environment('production') && config('app.debug') === false
                ? 'Produccion activa y modo debug deshabilitado.'
                : 'Revisa APP_ENV=production y APP_DEBUG=false.'
        );
    }

    /** @return array<string, mixed> */
    private function databaseCheck(): array
    {
        try {
            DB::select('SELECT 1');
            return $this->result('Base de datos MySQL', 'OK', 'Conexion disponible.');
        } catch (Throwable) {
            return $this->result('Base de datos MySQL', 'ERROR', 'No se pudo comprobar la conexion.');
        }
    }

    /** @return array<string, mixed> */
    private function storageCheck(): array
    {
        $paths = [storage_path(), storage_path('framework'), base_path('bootstrap/cache')];
        foreach ($paths as $path) {
            if (! is_dir($path) || ! is_writable($path)) {
                return $this->result('Almacenamiento Laravel', 'ERROR', 'Una carpeta requerida no tiene permisos de escritura.');
            }
        }

        return $this->result('Almacenamiento Laravel', 'OK', 'Storage y cache tienen permisos de escritura.');
    }

    /** @return array<string, mixed> */
    private function logsCheck(): array
    {
        $directory = storage_path('logs');
        if (! is_dir($directory) || ! is_writable($directory)) {
            return $this->result('Logs', 'ERROR', 'La carpeta de logs no permite escritura.');
        }

        $probe = $directory.DIRECTORY_SEPARATOR.'.health-write-test';
        try {
            if (file_put_contents($probe, now()->toIso8601String()) === false) {
                throw new RuntimeException('write failed');
            }
            @unlink($probe);
        } catch (Throwable) {
            return $this->result('Logs', 'ERROR', 'No fue posible escribir un archivo de diagnostico.');
        }

        $days = (int) config('logging.channels.daily.days', 14);
        return $this->result('Logs', 'OK', "Rotacion diaria activa; retencion configurada en {$days} dias.");
    }

    /** @return array<string, mixed> */
    private function backupDirectoryCheck(): array
    {
        try {
            $root = $this->backupService->ensureBackupRoot();
            if (! is_writable($root)) {
                throw new RuntimeException('not writable');
            }
            return $this->result('Carpeta de respaldos', 'OK', 'Disponible y escribible.');
        } catch (Throwable) {
            return $this->result('Carpeta de respaldos', 'ERROR', 'No esta disponible para escritura.');
        }
    }

    /** @return array<string, mixed> */
    private function backupToolsCheck(): array
    {
        $dump = $this->backupService->mysqlDumpExecutable();
        $mysql = $this->backupService->mysqlExecutable();

        if ($dump === null || $mysql === null) {
            return $this->result('Herramientas MySQL', 'ERROR', 'Falta mysqldump.exe o mysql.exe para respaldar y verificar restauraciones.');
        }

        return $this->result('Herramientas MySQL', 'OK', 'Respaldo y restauracion de prueba disponibles.');
    }

    /** @return array<string, mixed> */
    private function lastBackupCheck(): array
    {
        try {
            $last = Respaldo::query()->where('estado', 'COMPLETADO')->latest('terminado_at')->first();
        } catch (Throwable) {
            return $this->result('Ultimo respaldo', 'ERROR', 'No se pudo consultar el historial de respaldos.');
        }

        if (! $last || ! $last->terminado_at) {
            return $this->result('Ultimo respaldo', 'WARN', 'Todavia no existe un respaldo completado por el nuevo sistema.');
        }

        $maxAge = (int) config('restaurant_backup.max_age_hours', 36);
        $hours = \Illuminate\Support\Carbon::parse($last->terminado_at)->diffInHours(now());
        if ($hours > $maxAge) {
            return $this->result('Ultimo respaldo', 'ERROR', "El ultimo respaldo valido tiene mas de {$maxAge} horas.");
        }

        $verification = strtoupper((string) data_get($last->metadata, 'verification.status', ''));
        if ((bool) config('restaurant_backup.verify_restore', true) && $verification !== 'PASSED') {
            return $this->result('Ultimo respaldo', 'WARN', 'Existe un respaldo reciente, pero no consta una restauracion de prueba aprobada.');
        }

        return $this->result('Ultimo respaldo', 'OK', 'Existe un respaldo reciente y verificado.');
    }

    /** @return array<string, mixed> */
    private function automaticBackupCheck(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return $this->result('Respaldo automatico', 'INFO', 'La tarea programada se valida en el servidor Windows.');
        }

        try {
            $taskName = (string) config('restaurant_backup.task_name', 'Respaldo automatico');
            $process = new Process(['schtasks.exe', '/Query', '/TN', $taskName]);
            $process->setTimeout(10);
            $process->run();

            if (! $process->isSuccessful()) {
                return $this->result('Respaldo automatico', 'ERROR', "La tarea diaria de Windows {$taskName} no esta registrada.");
            }

            return $this->result('Respaldo automatico', 'OK', "Tarea diaria de Windows {$taskName} registrada.");
        } catch (Throwable) {
            return $this->result('Respaldo automatico', 'WARN', 'No fue posible consultar el Programador de tareas.');
        }
    }

    /** @return array<string, mixed> */
    private function diskCheck(): array
    {
        try {
            $root = $this->backupService->ensureBackupRoot();
            $free = @disk_free_space($root);
            if ($free === false) {
                return $this->result('Espacio en disco', 'WARN', 'Windows no informo el espacio disponible.');
            }

            $freeGb = round($free / 1024 / 1024 / 1024, 1);
            $minimumMb = (int) config('restaurant_backup.minimum_free_mb', 2048);
            if ($free < ($minimumMb * 1024 * 1024)) {
                return $this->result('Espacio en disco', 'ERROR', "Solo quedan {$freeGb} GB libres; se requiere liberar espacio.");
            }

            return $this->result('Espacio en disco', 'OK', "{$freeGb} GB libres en la unidad de respaldos.");
        } catch (Throwable) {
            return $this->result('Espacio en disco', 'WARN', 'No se pudo medir el espacio de la unidad de respaldos.');
        }
    }

    /** @return array<string, mixed> */
    private function permissionsCheck(): array
    {
        try {
            $supervisor = Role::query()->where('codigo', 'SUPERVISOR')->first();
            $cashier = Role::query()->where('codigo', 'CAJERO')->first();

            if (! $supervisor || ! $cashier) {
                return $this->result('Permisos sensibles', 'ERROR', 'No se encontraron los roles operativos requeridos.');
            }

            $supervisorRequired = [
                'CAJA.MOVIMIENTOS_AUTORIZAR',
                'PAGOS.CANCELAR',
                'PAGOS.DEVOLVER',
                'TICKETS.REIMPRIMIR',
            ];

            foreach ($supervisorRequired as $permission) {
                if (! $supervisor->tienePermiso($permission)) {
                    return $this->result('Permisos sensibles', 'ERROR', 'La matriz de permisos sensibles no esta completa.');
                }
            }

            if (! $cashier->tienePermiso('TICKETS.REIMPRIMIR') || $cashier->tienePermiso('PAGOS.DEVOLVER')) {
                return $this->result('Permisos sensibles', 'ERROR', 'La separacion Cajero/Supervisor no es la esperada.');
            }

            return $this->result('Permisos sensibles', 'OK', 'Cajero y Supervisor tienen una separacion explicita para reimpresiones, movimientos, cancelaciones y devoluciones.');
        } catch (Throwable) {
            return $this->result('Permisos sensibles', 'ERROR', 'No fue posible validar la matriz de permisos.');
        }
    }

    /** @return array<string, mixed> */
    private function securityCheck(): array
    {
        $origins = (array) config('reverb.apps.apps.0.allowed_origins', []);
        $backupRoot = realpath((string) config('restaurant_backup.directory')) ?: (string) config('restaurant_backup.directory');
        $publicRoot = realpath(public_path()) ?: public_path();
        $backupInsidePublic = $backupRoot !== '' && str_starts_with(strtolower($backupRoot), strtolower($publicRoot.DIRECTORY_SEPARATOR));

        $problems = [];
        if (config('app.debug') !== false || ! app()->environment('production')) {
            $problems[] = 'entorno no endurecido';
        }
        if (config('session.http_only') !== true || ! in_array((string) config('session.same_site'), ['lax', 'strict'], true)) {
            $problems[] = 'cookies de sesion';
        }
        if (in_array('*', $origins, true)) {
            $problems[] = 'Reverb acepta cualquier origen';
        }
        if ($backupInsidePublic) {
            $problems[] = 'respaldos dentro de public';
        }
        if (is_file(public_path('.env'))) {
            $problems[] = '.env expuesto en public';
        }
        if ((bool) config('filesystems.disks.local.serve')) {
            $problems[] = 'disco privado local expuesto por HTTP';
        }

        if ($problems !== []) {
            return $this->result('Seguridad LAN', 'ERROR', 'Revisa: '.implode(', ', $problems).'.');
        }

        return $this->result('Seguridad LAN', 'OK', 'Produccion sin debug, cookies HttpOnly/SameSite, Reverb restringido y archivos sensibles fuera de public.');
    }

    /** @return array<string, mixed> */
    private function versionCheck(): array
    {
        $version = trim((string) config('version.version', ''));
        $channel = trim((string) config('version.channel', ''));

        if ($version === '' || $version === '0.0.0') {
            return $this->result('Version comercial', 'ERROR', 'La version instalada no esta identificada.');
        }

        return $this->result('Version comercial', 'OK', "v{$version} ({$channel}).");
    }

    /** @return array<string, mixed> */
    private function productionRuntimeCheck(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return $this->result('Runtime Windows', 'INFO', 'El runtime comercial se valida en el servidor Windows.');
        }

        $service = (string) config('restaurant_runtime.windows.web_service', 'SistemaRestauranteWeb');
        $task = (string) config('restaurant_runtime.windows.supervisor_task', 'SistemaRestaurante-Runtime');
        $webPort = (int) config('restaurant_runtime.windows.web_port', 8000);
        $workerPorts = array_map('intval', (array) config('restaurant_runtime.windows.php_worker_ports', []));

        try {
            $serviceQuery = new Process([
                'powershell.exe', '-NoProfile', '-NonInteractive', '-Command',
                "(Get-Service -Name '".$service."' -ErrorAction Stop).Status.ToString()",
            ]);
            $serviceQuery->setTimeout(8);
            $serviceQuery->run();
            if (! $serviceQuery->isSuccessful() || trim($serviceQuery->getOutput()) !== 'Running') {
                return $this->result('Runtime Windows', 'ERROR', 'El servicio web comercial no esta activo.');
            }

            $taskQuery = new Process(['schtasks.exe', '/Query', '/TN', $task]);
            $taskQuery->setTimeout(8);
            $taskQuery->run();
            if (! $taskQuery->isSuccessful()) {
                return $this->result('Runtime Windows', 'ERROR', 'La tarea supervisora del runtime no esta registrada.');
            }

            if (! $this->socketResponds('127.0.0.1', $webPort, 1.0)) {
                return $this->result('Runtime Windows', 'ERROR', 'Caddy esta registrado pero el puerto web no responde.');
            }

            foreach ($workerPorts as $port) {
                if ($port <= 0 || ! $this->socketResponds('127.0.0.1', $port, 1.0)) {
                    return $this->result('Runtime Windows', 'ERROR', 'Uno o mas workers PHP FastCGI no responden.');
                }
            }

            $stateFile = (string) config('restaurant_runtime.windows.state_file');
            if ($stateFile === '' || ! is_file($stateFile)) {
                return $this->result('Runtime Windows', 'WARN', 'El runtime responde, pero falta su archivo de estado.');
            }

            return $this->result('Runtime Windows', 'OK', 'Caddy, supervisor y workers PHP FastCGI estan operativos.');
        } catch (Throwable) {
            return $this->result('Runtime Windows', 'WARN', 'No fue posible consultar completamente los servicios de Windows.');
        }
    }

    private function socketResponds(string $host, int $port, float $timeout): bool
    {
        $socket = @fsockopen($host, $port, $code, $message, $timeout);
        if (! is_resource($socket)) {
            return false;
        }
        fclose($socket);
        return true;
    }

    /** @return array<string, mixed> */
    private function reverbCheck(): array
    {
        if ((string) config('broadcasting.default') !== 'reverb') {
            return $this->result('Tiempo real', 'INFO', 'Reverb no esta activo; las pantallas usan polling de respaldo.');
        }

        $host = (string) config('reverb.apps.apps.0.options.host', config('broadcasting.connections.reverb.options.host', '127.0.0.1'));
        $port = (int) config('broadcasting.connections.reverb.options.port', 8080);
        $host = in_array($host, ['0.0.0.0', 'localhost'], true) ? '127.0.0.1' : $host;

        $socket = @fsockopen($host, $port, $errorCode, $errorMessage, 1.5);
        if (is_resource($socket)) {
            fclose($socket);
            return $this->result('Tiempo real', 'OK', 'El puerto de Reverb responde.');
        }

        return $this->result('Tiempo real', 'ERROR', 'Reverb esta configurado pero no responde.');
    }

    /** @return array<string, mixed> */
    private function result(string $name, string $status, string $message): array
    {
        return [
            'name' => $name,
            'status' => $status,
            'message' => $message,
        ];
    }
}
