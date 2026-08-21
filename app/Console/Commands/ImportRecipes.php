<?php

namespace App\Console\Commands;

use App\Models\ProductoReceta;
use App\Services\InventoryReadinessService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportRecipes extends Command
{
    protected $signature = 'restaurante:importar-recetas
        {archivo : CSV con columnas PRODUCTO,INSUMO,CANTIDAD,UNIDAD,MERMA,OBSERVACION}
        {--execute : Guarda los cambios; sin esta opcion es dry-run}
        {--overwrite : Permite sobrescribir una linea de receta existente}';

    protected $description = 'Valida e importa recetas reales desde CSV con dry-run por defecto.';

    public function handle(InventoryReadinessService $service): int
    {
        $path = (string) $this->argument('archivo');
        if (! is_file($path)) {
            $this->error('Archivo no encontrado.');
            return self::FAILURE;
        }

        $rows = $this->readCsv($path);
        $result = $service->validateRecipeImport($rows, (bool) $this->option('overwrite'));

        $this->line(($this->option('execute') ? 'IMPORTACION' : 'DRY-RUN').' RECETAS');
        $this->line('Filas validas: '.count($result['rows']));

        if (! $result['valid']) {
            foreach ($result['errors'] as $error) {
                $this->error(' - '.$error);
            }
            return self::FAILURE;
        }

        if (! $this->option('execute')) {
            $this->info('Dry-run completo. No se modifico la base.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($result): void {
            foreach ($result['rows'] as $row) {
                ProductoReceta::query()->updateOrCreate(
                    [
                        'producto_id' => $row['producto_id'],
                        'inventario_item_id' => $row['inventario_item_id'],
                    ],
                    [
                        'cantidad' => $row['cantidad'],
                        'unidad_medida' => $row['unidad_medida'],
                        'merma_porcentaje' => $row['merma_porcentaje'],
                        'notas' => $row['notas'],
                        'activo' => true,
                    ]
                );
            }
        });

        $this->info('Recetas importadas.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $headers = fgetcsv($handle);
        if (! $headers) {
            fclose($handle);
            return [];
        }

        $headers = array_map(fn ($header) => mb_strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $header))), $headers);
        $rows = [];

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($headers, array_pad($row, count($headers), null));
        }

        fclose($handle);

        return $rows;
    }
}
