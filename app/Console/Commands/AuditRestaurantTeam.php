<?php

namespace App\Console\Commands;

use App\Services\RestaurantTeamAuditService;
use Illuminate\Console\Command;

class AuditRestaurantTeam extends Command
{
    protected $signature = 'restaurante:auditar-team';

    protected $description = 'Audita en modo solo lectura la consolidacion a un unico Team/restaurante.';

    public function handle(RestaurantTeamAuditService $service): int
    {
        $audit = $service->audit();

        $this->info('AUDITORIA RESTAURANTE UNICO (solo lectura)');
        $this->line('Teams totales: '.$audit['teams_total']);
        $this->line('Teams operativos: '.$audit['teams_operativos']);

        if ($audit['principal_team']) {
            $team = $audit['principal_team'];
            $this->line("Team principal candidato: #{$team['id']} {$team['name']} ({$team['slug']})");
        } else {
            $this->warn('Team principal candidato: no existe');
        }

        $this->line('Usuarios totales: '.$audit['usuarios_total']);
        $this->line('Usuarios fuera del Team principal: '.$audit['usuarios_fuera_team_principal']);
        $this->line('Usuarios con current_team_id distinto/nulo: '.$audit['usuarios_current_team_diferente']);
        $this->line('Membresias totales: '.$audit['membresias_total']);
        $this->line('Terminales totales: '.$audit['terminales_total']);
        $this->line('Terminales activas: '.$audit['terminales_activas']);
        $this->line('Invitaciones pendientes: '.$audit['invitaciones_pendientes']);

        $this->newLine();
        $this->line('Tablas con team_id:');
        foreach ($audit['tablas_team_id'] as $table) {
            $count = $audit['registros_por_reasignar'][$table] ?? 0;
            $this->line(" - {$table}: {$count} registros por reasignar");
        }

        $this->newLine();
        $this->line('Terminales potencialmente duplicadas:');
        if ($audit['terminales_duplicadas'] === []) {
            $this->line(' - Ninguna');
        } else {
            foreach ($audit['terminales_duplicadas'] as $duplicate) {
                $ids = implode(', ', $duplicate['ids']);
                $this->line(" - {$duplicate['codigo']}: total={$duplicate['total']}, activas={$duplicate['activas']}, ids=[{$ids}]");
            }
        }

        $this->newLine();
        $this->line('Anomalias:');
        if ($audit['anomalias'] === []) {
            $this->info(' - Ninguna');
        } else {
            foreach ($audit['anomalias'] as $anomaly) {
                $this->warn(' - '.$anomaly);
            }
        }

        return self::SUCCESS;
    }
}
