<?php

namespace App\Console\Commands;

use App\Services\ProductionReadinessService;
use Illuminate\Console\Command;

class PrepareProductionDatabase extends Command
{
    protected $signature = 'restaurante:preparar-produccion
        {--execute : Ejecuta la limpieza; sin esta opcion solo muestra dry-run}
        {--backup-id= : Respaldo COMPLETADO especifico que debe validar la ejecucion}
        {--force : Permite repetir una preparacion ya marcada}
        {--confirm= : Debe ser PREPARAR PRODUCCION para ejecucion no interactiva}';

    protected $description = 'Prepara la base para el primer dia de produccion con dry-run por defecto y ejecucion protegida.';

    public function handle(ProductionReadinessService $service): int
    {
        if (! $this->option('execute')) {
            $report = $service->dryRun();

            $this->info('DRY-RUN preparacion produccion. No se escribio en la base.');
            $this->line('Preparada previamente: '.($report['already_prepared'] ? 'SI' : 'NO'));
            $this->line('Respaldo reciente valido: '.($report['recent_backup'] ? 'SI' : 'NO'));
            $this->printPlan($report['cleanup_plan']);

            return self::SUCCESS;
        }

        $confirmation = (string) $this->option('confirm');
        if ($confirmation !== 'PREPARAR PRODUCCION') {
            $this->error('Confirmacion requerida: --confirm="PREPARAR PRODUCCION"');

            return self::FAILURE;
        }

        if ($this->input->isInteractive() && ! $this->confirm('Esta accion limpiara datos operativos de arranque. Ya tienes respaldo reciente y verificado?')) {
            $this->error('Operacion cancelada.');

            return self::FAILURE;
        }

        try {
            $report = $service->prepare($this->option('backup-id'), (bool) $this->option('force'));
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Preparacion de produccion completada.');
        $this->line('Respaldo usado: '.$report['backup_id']);
        $this->line('Marcador: '.$report['prepared_at']);
        $this->line('Registros limpiados:');

        foreach ($report['deleted'] as $table => $count) {
            if ($count > 0) {
                $this->line(" - {$table}: {$count}");
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array<int, string>>  $plan
     */
    private function printPlan(array $plan): void
    {
        foreach ($plan as $section => $items) {
            $this->line("{$section}:");
            foreach ($items as $item) {
                $this->line(" - {$item}");
            }
        }
    }
}
