<?php

namespace App\Console\Commands;

use App\Services\SystemHealthService;
use Illuminate\Console\Command;

class SecurityCheck extends Command
{
    protected $signature = 'restaurante:security-check';

    protected $description = 'Comprueba el endurecimiento basico de seguridad LAN sin mostrar secretos.';

    public function handle(SystemHealthService $healthService): int
    {
        $health = $healthService->check();
        $checks = collect($health['checks'])->whereIn('name', ['Permisos sensibles', 'Seguridad LAN'])->values();

        if ($checks->count() !== 2) {
            $this->error('No se encontraron todas las comprobaciones de seguridad esperadas.');
            return self::FAILURE;
        }

        $failed = false;
        foreach ($checks as $check) {
            $line = sprintf('[%s] %s - %s', $check['status'], $check['name'], $check['message']);
            if ($check['status'] === 'OK') {
                $this->info($line);
            } else {
                $failed = true;
                $this->error($line);
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
