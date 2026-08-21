<?php

namespace App\Console\Commands;

use App\Services\RestaurantTeamAuditService;
use Illuminate\Console\Command;

class VerifyRestaurantTeam extends Command
{
    protected $signature = 'restaurante:verificar-team';

    protected $description = 'Verifica que el sistema quedo consolidado a un unico Team/restaurante.';

    public function handle(RestaurantTeamAuditService $service): int
    {
        $verification = $service->verify();

        if ($verification['ok']) {
            $this->info('OK');
            return self::SUCCESS;
        }

        $this->error('ERRORES EN RESTAURANTE UNICO');

        foreach ($verification['errors'] as $error) {
            $this->error(' - '.$error);
        }

        return self::FAILURE;
    }
}
