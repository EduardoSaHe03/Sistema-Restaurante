<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Throwable;

class ProductionRuntimeCheck extends Command
{
    protected $signature = 'restaurante:runtime-check';

    protected $description = 'Comprueba el runtime comercial de Windows: Caddy, FastCGI y supervisor';

    public function handle(): int
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->line('[INFO] La comprobacion del runtime comercial se ejecuta en Windows.');
            return self::SUCCESS;
        }

        $service = (string) config('restaurant_runtime.windows.web_service', 'SistemaRestauranteWeb');
        $task = (string) config('restaurant_runtime.windows.supervisor_task', 'SistemaRestaurante-Runtime');
        $webPort = (int) config('restaurant_runtime.windows.web_port', 8000);
        $reverbPort = (int) config('restaurant_runtime.windows.reverb_port', 8080);
        $workers = array_map('intval', (array) config('restaurant_runtime.windows.php_worker_ports', []));

        $errors = [];

        if (! $this->windowsServiceRunning($service)) {
            $errors[] = "Servicio web {$service} no esta en ejecucion";
        }
        if (! $this->windowsCommandSuccessful(['schtasks.exe', '/Query', '/TN', $task], null)) {
            $errors[] = "Tarea supervisora {$task} no esta registrada";
        }
        if (! $this->portOpen($webPort)) {
            $errors[] = "Puerto web {$webPort} no responde";
        }
        if (! $this->portOpen($reverbPort)) {
            $errors[] = "Puerto Reverb {$reverbPort} no responde";
        }
        foreach ($workers as $port) {
            if ($port <= 0 || ! $this->portOpen($port)) {
                $errors[] = "Worker FastCGI {$port} no responde";
            }
        }

        $stateFile = (string) config('restaurant_runtime.windows.state_file');
        if ($stateFile === '' || ! is_file($stateFile)) {
            $errors[] = 'No existe el estado del runtime comercial';
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->error('[ERROR] '.$error.'.');
            }
            return self::FAILURE;
        }

        $this->info('[OK] Runtime comercial Windows operativo: Caddy + FastCGI + Reverb.');
        return self::SUCCESS;
    }

    private function windowsServiceRunning(string $service): bool
    {
        try {
            $process = new Process([
                'powershell.exe', '-NoProfile', '-NonInteractive', '-Command',
                "(Get-Service -Name '".$service."' -ErrorAction Stop).Status.ToString()",
            ]);
            $process->setTimeout(8);
            $process->run();
            return $process->isSuccessful() && trim($process->getOutput()) === 'Running';
        } catch (Throwable) {
            return false;
        }
    }

    /** @param list<string> $command */
    private function windowsCommandSuccessful(array $command, ?string $needle): bool
    {
        try {
            $process = new Process($command);
            $process->setTimeout(8);
            $process->run();
            if (! $process->isSuccessful()) {
                return false;
            }
            return $needle === null || str_contains(strtoupper($process->getOutput()), strtoupper($needle));
        } catch (Throwable) {
            return false;
        }
    }

    private function portOpen(int $port): bool
    {
        $socket = @fsockopen('127.0.0.1', $port, $code, $message, 1.0);
        if (! is_resource($socket)) {
            return false;
        }
        fclose($socket);
        return true;
    }
}
