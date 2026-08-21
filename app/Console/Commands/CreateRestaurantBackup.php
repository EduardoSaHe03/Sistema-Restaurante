<?php

namespace App\Console\Commands;

use App\Services\RestaurantBackupService;
use Illuminate\Console\Command;
use Throwable;

class CreateRestaurantBackup extends Command
{
    protected $signature = 'restaurante:backup
        {--automatico : Registra el respaldo como automatico}
        {--sin-archivos : Respalda solamente MySQL}
        {--sin-verificar : Omite la restauracion temporal de comprobacion}';

    protected $description = 'Crea y verifica un respaldo real del sistema de restaurante';

    public function handle(RestaurantBackupService $service): int
    {
        $type = $this->option('automatico') ? 'AUTOMATICO' : 'MANUAL';

        $this->info('Creando respaldo '.$type.'...');

        try {
            $result = $service->create(
                $type,
                null,
                ! $this->option('sin-archivos'),
                ! $this->option('sin-verificar'),
            );

            $backup = $result['backup'];
            $verification = data_get($backup->metadata, 'verification.status', 'SKIPPED');

            $this->info('Respaldo completado.');
            $this->line('ID: '.$backup->id);
            $this->line('Tamano: '.$this->humanBytes((int) $backup->tamano_bytes));
            $this->line('Verificacion: '.$verification);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('El respaldo fallo: '.$exception->getMessage());
            return self::FAILURE;
        }
    }

    private function humanBytes(int $bytes): string
    {
        if ($bytes >= 1024 ** 3) {
            return number_format($bytes / (1024 ** 3), 2).' GB';
        }
        if ($bytes >= 1024 ** 2) {
            return number_format($bytes / (1024 ** 2), 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    }
}
