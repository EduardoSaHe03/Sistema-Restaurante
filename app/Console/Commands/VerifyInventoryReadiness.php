<?php

namespace App\Console\Commands;

use App\Services\InventoryReadinessService;
use Illuminate\Console\Command;

class VerifyInventoryReadiness extends Command
{
    protected $signature = 'restaurante:verificar-inventario';

    protected $description = 'Verifica estructura y operacion del inventario para produccion.';

    public function handle(InventoryReadinessService $service): int
    {
        $verification = $service->verify();

        $this->line('ESTRUCTURA INVENTARIO: '.($verification['structure_ok'] ? 'OK' : 'INCOMPLETA'));
        $this->line('OPERACION INVENTARIO: '.($verification['operation_ready'] ? 'OK' : 'INCOMPLETA'));

        if ($verification['operation_ready'] && $verification['structure_ok']) {
            return self::SUCCESS;
        }

        $this->error('Motivos:');
        foreach ($verification['errors'] as $error) {
            $this->error(' - '.$error);
        }

        return self::FAILURE;
    }
}
