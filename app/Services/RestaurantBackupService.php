<?php

namespace App\Services;

use App\Models\Respaldo;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class RestaurantBackupService
{
    public function __construct(private readonly Filesystem $files)
    {
    }

    /**
     * @return array{backup: Respaldo, directory: string, dump: string, manifest: string}
     */
    public function create(string $type = 'MANUAL', ?int $userId = null, ?bool $includeFiles = null, ?bool $verifyRestore = null): array
    {
        if (! config('restaurant_backup.enabled', true)) {
            throw new RuntimeException('Los respaldos estan deshabilitados por configuracion.');
        }

        $type = strtoupper($type) === 'AUTOMATICO' ? 'AUTOMATICO' : 'MANUAL';
        $includeFiles ??= (bool) config('restaurant_backup.include_files', true);
        $verifyRestore ??= (bool) config('restaurant_backup.verify_restore', true);

        $backup = Respaldo::query()->create([
            'tipo' => $type,
            'estado' => 'EN_PROCESO',
            'incluye_base_datos' => true,
            'incluye_archivos' => $includeFiles,
            'iniciado_por_id' => $userId,
            'iniciado_at' => now(),
            'metadata' => [
                'version' => 2,
                'verification_requested' => $verifyRestore,
            ],
        ]);

        $directory = '';

        try {
            $root = $this->ensureBackupRoot();
            $this->assertDiskSpace($root);

            $folderName = sprintf('%s_%s_%06d', now()->format('Ymd_His'), strtolower($type), $backup->id);
            $directory = $root.DIRECTORY_SEPARATOR.$folderName;
            $this->files->makeDirectory($directory, 0755, true, true);

            $dumpPath = $directory.DIRECTORY_SEPARATOR.'database.sql';
            $this->dumpDatabase($dumpPath);

            $filesInfo = [
                'included' => false,
                'count' => 0,
                'bytes' => 0,
            ];

            if ($includeFiles) {
                $filesInfo = $this->copyImportantFiles($directory.DIRECTORY_SEPARATOR.'files');
            }

            $verification = [
                'status' => 'SKIPPED',
                'tables_expected' => null,
                'tables_restored' => null,
            ];

            if ($verifyRestore) {
                $verification = $this->verifyDumpByTemporaryRestore($dumpPath);
            }

            $checksum = hash_file('sha256', $dumpPath);
            if ($checksum === false) {
                throw new RuntimeException('No se pudo calcular el SHA-256 del respaldo SQL.');
            }

            $manifest = [
                'format_version' => 1,
                'created_at' => now()->toIso8601String(),
                'application' => config('app.name'),
                'database_connection' => config('database.default'),
                'database_name' => (string) config('database.connections.'.config('database.default').'.database'),
                'dump_file' => 'database.sql',
                'dump_sha256' => $checksum,
                'files' => $filesInfo,
                'verification' => $verification,
            ];

            $manifestPath = $directory.DIRECTORY_SEPARATOR.'manifest.json';
            $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (! is_string($manifestJson) || file_put_contents($manifestPath, $manifestJson.PHP_EOL) === false) {
                throw new RuntimeException('No se pudo escribir el manifiesto del respaldo.');
            }

            $size = $this->directorySize($directory);

            $backup->forceFill([
                'estado' => 'COMPLETADO',
                'ruta' => $folderName,
                'tamano_bytes' => $size,
                'terminado_at' => now(),
                'mensaje_error' => null,
                'metadata' => array_merge($this->metadataArray($backup->metadata), [
                    'dump_sha256' => $checksum,
                    'verification' => $verification,
                    'files' => $filesInfo,
                ]),
            ])->save();

            $deleted = $this->pruneExpired();
            if ($deleted > 0) {
                $metadata = $this->metadataArray($backup->metadata);
                $metadata['retention_deleted'] = $deleted;
                $backup->forceFill(['metadata' => $metadata])->save();
            }

            Log::info('Respaldo del restaurante completado', [
                'backup_id' => $backup->id,
                'type' => $type,
                'size_bytes' => $size,
                'verification' => $verification['status'],
            ]);

            return [
                'backup' => $backup->fresh(),
                'directory' => $directory,
                'dump' => $dumpPath,
                'manifest' => $manifestPath,
            ];
        } catch (Throwable $exception) {
            $backup->forceFill([
                'estado' => 'FALLIDO',
                'ruta' => $directory !== '' ? basename($directory) : null,
                'terminado_at' => now(),
                'mensaje_error' => $this->safeErrorMessage($exception),
                'metadata' => array_merge($this->metadataArray($backup->metadata), [
                    'exception_class' => $exception::class,
                ]),
            ])->save();

            Log::error('Respaldo del restaurante fallido', [
                'backup_id' => $backup->id,
                'type' => $type,
                'error' => $this->safeErrorMessage($exception),
            ]);

            throw $exception;
        }
    }

    public function ensureBackupRoot(): string
    {
        $root = rtrim((string) config('restaurant_backup.directory'), "\\/");
        if ($root === '') {
            throw new RuntimeException('La carpeta de respaldos no esta configurada.');
        }

        if (! $this->files->isDirectory($root) && ! $this->files->makeDirectory($root, 0755, true, true)) {
            throw new RuntimeException('No se pudo crear la carpeta de respaldos.');
        }

        if (! is_writable($root)) {
            throw new RuntimeException('La carpeta de respaldos no tiene permisos de escritura.');
        }

        return $root;
    }

    public function mysqlDumpExecutable(): ?string
    {
        return $this->discoverMysqlExecutable('mysqldump', (string) config('restaurant_backup.mysqldump_path'));
    }

    public function mysqlExecutable(): ?string
    {
        return $this->discoverMysqlExecutable('mysql', (string) config('restaurant_backup.mysql_path'));
    }

    public function pruneExpired(): int
    {
        $days = max(1, (int) config('restaurant_backup.retention_days', 30));
        $threshold = now()->subDays($days);
        $root = $this->ensureBackupRoot();
        $deleted = 0;

        Respaldo::query()
            ->where('created_at', '<', $threshold)
            ->whereIn('estado', ['COMPLETADO', 'FALLIDO'])
            ->whereNotNull('ruta')
            ->orderBy('id')
            ->chunkById(50, function ($records) use ($root, &$deleted): void {
                foreach ($records as $record) {
                    $candidate = $root.DIRECTORY_SEPARATOR.basename((string) $record->ruta);
                    if ($this->isSafeChildPath($root, $candidate) && $this->files->isDirectory($candidate)) {
                        $this->files->deleteDirectory($candidate);
                    }

                    $metadata = $this->metadataArray($record->metadata);
                    $metadata['retention_removed_at'] = now()->toIso8601String();
                    $record->forceFill([
                        'ruta' => null,
                        'metadata' => $metadata,
                    ])->save();
                    $deleted++;
                }
            });

        return $deleted;
    }

    /**
     * @return array{status: string, tables_expected: int, tables_restored: int}
     */
    private function verifyDumpByTemporaryRestore(string $dumpPath): array
    {
        $mysql = $this->mysqlExecutable();
        if ($mysql === null) {
            throw new RuntimeException('No se encontro mysql.exe para comprobar la restauracion del respaldo.');
        }

        $connection = $this->mysqlConnectionConfig();
        $sourceDatabase = (string) $connection['database'];
        $expectedTables = (int) (DB::selectOne(
            'SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = ?',
            [$sourceDatabase]
        )->total ?? 0);

        if ($expectedTables <= 0) {
            throw new RuntimeException('La base de datos no contiene tablas para verificar.');
        }

        $tempDatabase = substr($this->safeIdentifier($sourceDatabase).'_verify_'.now()->format('His').'_'.bin2hex(random_bytes(2)), 0, 60);
        $quotedDatabase = '`'.str_replace('`', '``', $tempDatabase).'`';

        try {
            $this->runMysql($mysql, $connection, ['--execute=CREATE DATABASE '.$quotedDatabase.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci']);

            $input = fopen($dumpPath, 'rb');
            if ($input === false) {
                throw new RuntimeException('No se pudo abrir el respaldo SQL para verificarlo.');
            }

            try {
                $this->runMysql($mysql, $connection, ['--database='.$tempDatabase], $input, 0);
            } finally {
                fclose($input);
            }

            $output = $this->runMysql($mysql, $connection, [
                '--batch',
                '--skip-column-names',
                '--execute=SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '."'".str_replace("'", "''", $tempDatabase)."'",
            ]);

            $restoredTables = (int) trim($output);
            if ($restoredTables !== $expectedTables) {
                throw new RuntimeException("La restauracion de prueba creo {$restoredTables} tablas de {$expectedTables} esperadas.");
            }

            return [
                'status' => 'PASSED',
                'tables_expected' => $expectedTables,
                'tables_restored' => $restoredTables,
            ];
        } finally {
            try {
                $this->runMysql($mysql, $connection, ['--execute=DROP DATABASE IF EXISTS '.$quotedDatabase]);
            } catch (Throwable $cleanupException) {
                Log::warning('No se pudo limpiar la base temporal de verificacion', [
                    'database' => $tempDatabase,
                    'error' => $this->safeErrorMessage($cleanupException),
                ]);
            }
        }
    }

    private function dumpDatabase(string $dumpPath): void
    {
        $mysqldump = $this->mysqlDumpExecutable();
        if ($mysqldump === null) {
            throw new RuntimeException('No se encontro mysqldump.exe. Configura BACKUP_MYSQLDUMP_PATH si es necesario.');
        }

        $connection = $this->mysqlConnectionConfig();
        $help = $this->runProcess([$mysqldump, '--no-defaults', '--help'], [], 60, false);

        $arguments = [
            $mysqldump,
            '--no-defaults',
            '--host='.(string) $connection['host'],
            '--port='.(string) $connection['port'],
            '--user='.(string) $connection['username'],
            '--single-transaction',
            '--quick',
            '--triggers',
            '--default-character-set=utf8mb4',
        ];

        if (str_contains($help, '--no-tablespaces')) {
            $arguments[] = '--no-tablespaces';
        }
        if (str_contains($help, '--set-gtid-purged')) {
            $arguments[] = '--set-gtid-purged=OFF';
        }
        if (str_contains($help, '--column-statistics')) {
            $arguments[] = '--column-statistics=0';
        }

        $arguments[] = (string) $connection['database'];

        $handle = fopen($dumpPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('No se pudo crear el archivo SQL del respaldo.');
        }

        $stderr = '';
        $process = new Process($arguments, base_path(), $this->mysqlEnvironment($connection));
        $process->setTimeout((float) config('restaurant_backup.process_timeout_seconds', 900));

        try {
            $exitCode = $process->run(function (string $type, string $buffer) use ($handle, &$stderr): void {
                if ($type === Process::OUT) {
                    fwrite($handle, $buffer);
                } else {
                    $stderr .= $buffer;
                }
            });
        } finally {
            fclose($handle);
        }

        if ($exitCode !== 0) {
            throw new RuntimeException('mysqldump fallo: '.$this->sanitizeProcessError($stderr));
        }

        clearstatcache(true, $dumpPath);
        if (! is_file($dumpPath) || (int) filesize($dumpPath) < 128) {
            throw new RuntimeException('mysqldump termino sin generar un archivo SQL valido.');
        }
    }

    /**
     * @return array{included: bool, count: int, bytes: int}
     */
    private function copyImportantFiles(string $destination): array
    {
        $source = (string) config('restaurant_backup.files_source');
        if (! is_dir($source)) {
            return ['included' => true, 'count' => 0, 'bytes' => 0];
        }

        if (! $this->files->copyDirectory($source, $destination)) {
            throw new RuntimeException('No se pudieron copiar los archivos privados al respaldo.');
        }

        return [
            'included' => true,
            'count' => $this->directoryFileCount($destination),
            'bytes' => $this->directorySize($destination),
        ];
    }

    /**
     * @param array<string, mixed> $connection
     * @param array<int, string> $extraArguments
     * @param resource|string|null $input
     */
    private function runMysql(string $mysql, array $connection, array $extraArguments, mixed $input = null, ?float $timeout = null): string
    {
        $arguments = [
            $mysql,
            '--no-defaults',
            '--host='.(string) $connection['host'],
            '--port='.(string) $connection['port'],
            '--user='.(string) $connection['username'],
            '--default-character-set=utf8mb4',
            ...$extraArguments,
        ];

        $process = new Process($arguments, base_path(), $this->mysqlEnvironment($connection));
        $process->setTimeout($timeout ?? (float) config('restaurant_backup.process_timeout_seconds', 900));
        if ($input !== null) {
            $process->setInput($input);
        }
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('mysql fallo: '.$this->sanitizeProcessError($process->getErrorOutput()));
        }

        return $process->getOutput();
    }

    /**
     * @param array<int, string> $command
     * @param array<string, string> $environment
     */
    private function runProcess(array $command, array $environment = [], ?float $timeout = null, bool $throw = true): string
    {
        $process = new Process($command, base_path(), $environment);
        $process->setTimeout($timeout ?? 60);
        $process->run();

        if ($throw && ! $process->isSuccessful()) {
            throw new RuntimeException($this->sanitizeProcessError($process->getErrorOutput()));
        }

        return $process->getOutput().$process->getErrorOutput();
    }

    /**
     * @return array<string, mixed>
     */
    private function mysqlConnectionConfig(): array
    {
        $connectionName = (string) config('database.default');
        $connection = config('database.connections.'.$connectionName);

        if (! in_array($connectionName, ['mysql', 'mariadb'], true) || ! is_array($connection)) {
            throw new RuntimeException('El sistema de respaldos requiere la conexion MySQL/MariaDB activa.');
        }

        foreach (['host', 'port', 'database', 'username'] as $key) {
            if (! isset($connection[$key]) || (string) $connection[$key] === '') {
                throw new RuntimeException("Falta configurar DB_".strtoupper($key).' para crear respaldos.');
            }
        }

        return $connection;
    }

    /**
     * @param array<string, mixed> $connection
     * @return array<string, string>
     */
    private function mysqlEnvironment(array $connection): array
    {
        $environment = [];
        if (isset($connection['password']) && (string) $connection['password'] !== '') {
            $environment['MYSQL_PWD'] = (string) $connection['password'];
        }

        return $environment;
    }

    private function discoverMysqlExecutable(string $binary, string $configuredPath): ?string
    {
        if ($configuredPath !== '' && is_file($configuredPath)) {
            return $configuredPath;
        }

        $extension = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';
        $candidateName = $binary.$extension;

        $whichCommand = PHP_OS_FAMILY === 'Windows' ? ['where.exe', $candidateName] : ['which', $candidateName];
        try {
            $output = trim($this->runProcess($whichCommand, [], 10, false));
            foreach (preg_split('/\R/', $output) ?: [] as $line) {
                $line = trim($line);
                if ($line !== '' && is_file($line)) {
                    return $line;
                }
            }
        } catch (Throwable) {
            // Continua con ubicaciones conocidas.
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $known = [
                'C:\\AppServ\\MySQL\\bin\\'.$candidateName,
                'C:\\xampp\\mysql\\bin\\'.$candidateName,
                'C:\\wamp64\\bin\\mysql\\mysql8.0.31\\bin\\'.$candidateName,
            ];

            foreach ($known as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }

            foreach (glob('C:\\Program Files\\MySQL\\MySQL Server *\\bin\\'.$candidateName) ?: [] as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function assertDiskSpace(string $path): void
    {
        $free = @disk_free_space($path);
        if ($free === false) {
            return;
        }

        $minimum = (int) config('restaurant_backup.minimum_free_mb', 2048) * 1024 * 1024;
        if ($free < $minimum) {
            throw new RuntimeException('No hay suficiente espacio libre para crear un respaldo seguro.');
        }
    }

    private function directorySize(string $directory): int
    {
        if (! is_dir($directory)) {
            return 0;
        }

        $size = 0;
        foreach ($this->files->allFiles($directory) as $file) {
            $size += $file->getSize();
        }

        return $size;
    }

    private function directoryFileCount(string $directory): int
    {
        if (! is_dir($directory)) {
            return 0;
        }

        return count($this->files->allFiles($directory));
    }

    private function isSafeChildPath(string $root, string $candidate): bool
    {
        $root = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $candidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $candidate);

        return str_starts_with(strtolower($candidate), strtolower($root));
    }

    private function safeIdentifier(string $value): string
    {
        $value = preg_replace('/[^A-Za-z0-9_]/', '_', $value) ?: 'restaurante';

        return trim($value, '_') ?: 'restaurante';
    }

    private function sanitizeProcessError(string $message): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $message) ?? '');

        return $message !== '' ? mb_substr($message, 0, 700) : 'el proceso termino con error sin detalle adicional';
    }

    /** @return array<string, mixed> */
    private function metadataArray(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    private function safeErrorMessage(Throwable $exception): string
    {
        return mb_substr($exception->getMessage(), 0, 1000);
    }
}
