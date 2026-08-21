<?php

namespace App\Console\Commands;

use App\Services\SystemHealthService;
use Illuminate\Console\Command;

class RestaurantHealth extends Command
{
    protected $signature = 'restaurante:health';

    protected $description = 'Comprueba la salud de los componentes principales del restaurante';

    public function handle(SystemHealthService $service): int
    {
        $health = $service->check();

        $this->line('ESTADO DEL SISTEMA: '.$health['overall']);
        $this->newLine();

        foreach ($health['checks'] as $check) {
            $this->line(sprintf('[%s] %s - %s', $check['status'], $check['name'], $check['message']));
        }

        return $health['overall'] === 'ERROR' ? self::FAILURE : self::SUCCESS;
    }
}
