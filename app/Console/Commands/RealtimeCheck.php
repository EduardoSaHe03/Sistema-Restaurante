<?php

namespace App\Console\Commands;

use App\Events\RestaurantUpdated;
use Illuminate\Console\Command;
use Throwable;

class RealtimeCheck extends Command
{
    protected $signature = 'restaurante:realtime-check';

    protected $description = 'Comprueba configuracion y envio de un evento por Laravel Reverb.';

    public function handle(): int
    {
        if ((string) config('broadcasting.default') !== 'reverb') {
            $this->error('BROADCAST_CONNECTION no esta configurado como reverb.');
            return self::FAILURE;
        }

        $host = (string) config('broadcasting.connections.reverb.options.host');
        $port = (int) config('broadcasting.connections.reverb.options.port', 8080);
        $key = (string) config('broadcasting.connections.reverb.key');

        if ($host === '' || $port <= 0 || $key === '') {
            $this->error('La configuracion de Reverb esta incompleta.');
            return self::FAILURE;
        }

        $socketHost = in_array($host, ['0.0.0.0', 'localhost'], true) ? '127.0.0.1' : $host;
        $socket = @fsockopen($socketHost, $port, $errorCode, $errorMessage, 2.0);

        if (! is_resource($socket)) {
            $this->error("Reverb no responde en {$socketHost}:{$port}.");
            return self::FAILURE;
        }
        fclose($socket);

        try {
            broadcast(new RestaurantUpdated('restaurant.health', 'smoke_test', ['source' => 'artisan']));
        } catch (Throwable $exception) {
            $this->error('Reverb responde por puerto, pero Laravel no pudo publicar: '.$exception->getMessage());
            return self::FAILURE;
        }

        $this->info('OK: Reverb responde y Laravel pudo publicar un evento de prueba.');
        return self::SUCCESS;
    }
}
