<?php

namespace App\Console\Commands;

use App\Services\InventoryReadinessService;
use Illuminate\Console\Command;

class AuditInventoryReadiness extends Command
{
    protected $signature = 'restaurante:auditar-inventario';

    protected $description = 'Audita inventario, recetas, stock, costos, proveedores y pendientes para produccion.';

    public function handle(InventoryReadinessService $service): int
    {
        $audit = $service->audit();

        $this->info('AUDITORIA INVENTARIO');
        $this->line('Generada: '.$audit['generated_at']);
        $this->line('ESTRUCTURA INVENTARIO: '.($audit['structure_ok'] ? 'OK' : 'INCOMPLETA'));

        $this->newLine();
        $this->line('Conteos:');
        foreach ($audit['counts'] as $key => $value) {
            $this->line(" - {$key}: {$value}");
        }

        $this->newLine();
        $this->line('Ultimo conteo: '.($audit['last_count'] ? json_encode($audit['last_count'], JSON_UNESCAPED_UNICODE) : 'SIN CONTEOS'));

        if ($audit['recipe_problems'] !== []) {
            $this->newLine();
            $this->warn('Recetas pendientes:');
            foreach (array_slice($audit['recipe_problems'], 0, 40) as $problem) {
                $this->warn(" - {$problem['producto']}: {$problem['status']}");
            }
            if (count($audit['recipe_problems']) > 40) {
                $this->warn(' - ... '.(count($audit['recipe_problems']) - 40).' mas');
            }
        }

        if ($audit['pending_checklist'] !== []) {
            $this->newLine();
            $this->line('PENDIENTE DEL RESTAURANTE:');
            foreach (array_slice($audit['pending_checklist'], 0, 80) as $item) {
                $this->line(' - '.$item);
            }
            if (count($audit['pending_checklist']) > 80) {
                $this->line(' - ... '.(count($audit['pending_checklist']) - 80).' mas');
            }
        }

        $this->newLine();
        if ($audit['operation_ready']) {
            $this->info('INVENTARIO PARA PRODUCCION: LISTO');
        } else {
            $this->error('INVENTARIO PARA PRODUCCION: INCOMPLETO');
            foreach ($audit['reasons'] as $reason) {
                $this->error(' - '.$reason);
            }
        }

        return self::SUCCESS;
    }
}
