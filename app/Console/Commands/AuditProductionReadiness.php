<?php

namespace App\Console\Commands;

use App\Services\ProductionReadinessService;
use Illuminate\Console\Command;

class AuditProductionReadiness extends Command
{
    protected $signature = 'restaurante:auditar-produccion';

    protected $description = 'Audita la base de datos y configuracion antes de poner el restaurante en produccion.';

    public function handle(ProductionReadinessService $service): int
    {
        $audit = $service->audit();

        $this->info('AUDITORIA PRODUCCION RESTAURANTE');
        $this->line('Generada: '.$audit['generated_at']);
        $this->line('Entorno: '.$audit['environment']['app_env'].' | debug='.($audit['environment']['app_debug'] ? 'true' : 'false').' | db='.$audit['environment']['db_connection']);
        $this->line('Preparado: '.($audit['prepared_at'] ?: 'NO'));

        $this->newLine();
        $this->line('Configuracion restaurante:');
        foreach (($audit['restaurant'] ?? []) as $key => $value) {
            $this->line(" - {$key}: ".($value === null ? 'NULL' : (string) $value));
        }

        $this->newLine();
        $this->line('Conteos principales:');
        foreach ($audit['counts'] as $label => $count) {
            $this->line(" - {$label}: {$count}");
        }

        $this->newLine();
        $this->line('Plan de limpieza:');
        foreach ($audit['cleanup_plan'] as $section => $items) {
            $this->line(" {$section}:");
            foreach ($items as $item) {
                $this->line("  - {$item}");
            }
        }

        $this->newLine();
        if ($audit['findings'] === []) {
            $this->info('ESTADO PRODUCCION: LISTO');

            return self::SUCCESS;
        }

        $this->warn('Hallazgos:');
        foreach ($audit['findings'] as $finding) {
            $this->warn(' - '.$finding);
        }

        $this->error('ESTADO PRODUCCION: NO LISTO');

        return self::SUCCESS;
    }
}
