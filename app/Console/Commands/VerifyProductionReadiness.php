<?php

namespace App\Console\Commands;

use App\Services\ProductionReadinessService;
use Illuminate\Console\Command;

class VerifyProductionReadiness extends Command
{
    protected $signature = 'restaurante:verificar-produccion';

    protected $description = 'Verifica que la base y configuracion estan listas para el primer dia de produccion.';

    public function handle(ProductionReadinessService $service): int
    {
        $verification = $service->verify();

        if ($verification['ok']) {
            $this->info('OK PRODUCCION LISTA');
            foreach (($verification['audit']['subsystems'] ?? []) as $name => $status) {
                $this->line(" - {$name}: {$status}");
            }

            return self::SUCCESS;
        }

        $this->error('PRODUCCION NO LISTA');
        foreach (($verification['audit']['subsystems'] ?? []) as $name => $status) {
            $this->line(" - {$name}: {$status}");
        }

        foreach ($verification['errors'] as $error) {
            $this->error(' - '.$error);
        }

        return self::FAILURE;
    }
}
