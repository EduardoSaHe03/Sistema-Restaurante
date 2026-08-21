<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RestaurantVersion extends Command
{
    protected $signature = 'restaurante:version';

    protected $description = 'Muestra la version comercial instalada del sistema de restaurante';

    public function handle(): int
    {
        $this->line(sprintf(
            '%s v%s (%s, %s)',
            (string) config('version.product', 'Sistema Restaurante'),
            (string) config('version.version', 'desconocida'),
            (string) config('version.channel', 'unknown'),
            (string) config('version.released_at', 'sin fecha'),
        ));

        return self::SUCCESS;
    }
}
