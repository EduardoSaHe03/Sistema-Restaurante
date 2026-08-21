<?php

namespace App\Services;

use App\Models\InventarioAlias;
use App\Models\InventarioDocumento;
use App\Models\InventarioItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class InventoryDocumentRecognitionService
{
    /**
     * @return array{texto:string, lineas:array<int,array<string,mixed>>, avisos:array<int,string>, confianza:int}
     */
    public function analizarCompra(InventarioDocumento $documento): array
    {
        $texto = $this->extraerTexto($documento);
        $lineas = $this->parsearCompra($texto);

        return [
            'texto' => $texto,
            'lineas' => $lineas,
            'avisos' => $this->avisos($texto, $lineas),
            'confianza' => $this->confianzaPromedio($lineas),
        ];
    }

    /**
     * @return array{texto:string, lineas:array<int,array<string,mixed>>, avisos:array<int,string>, confianza:int}
     */
    public function analizarConteo(InventarioDocumento $documento): array
    {
        $texto = $this->extraerTexto($documento);
        $lineas = $this->parsearConteo($texto);

        return [
            'texto' => $texto,
            'lineas' => $lineas,
            'avisos' => $this->avisos($texto, $lineas),
            'confianza' => $this->confianzaPromedio($lineas),
        ];
    }

    private function extraerTexto(InventarioDocumento $documento): string
    {
        $path = Storage::disk('local')->path($documento->ruta_archivo);

        if (! is_file($path) || ! str_starts_with((string) $documento->mime_type, 'image/')) {
            return '';
        }

        $textoTesseract = $this->extraerConTesseract($path);
        $textoWindows = $this->extraerConWindowsOcr($path);

        return $this->combinarLecturas([$textoTesseract, $textoWindows]);
    }

    private function extraerConTesseract(string $path): string
    {
        $configurado = (string) config('ocr.tesseract_path', 'C:/Program Files/Tesseract-OCR/tesseract.exe');
        $candidatos = collect([
            $configurado,
            'tesseract',
            'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
            'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
        ])->unique()->filter()->values();

        foreach ($candidatos as $tesseract) {
            $texto = $this->ejecutarTesseract((string) $tesseract, $path, config('ocr.psm_modes', [6, 4, 11]));

            if ($this->textoUtil($texto)) {
                return $this->limpiarTextoOcr($texto);
            }
        }

        return '';
    }

    /**
     * @param  array<int,int|string>  $psmModes
     */
    private function ejecutarTesseract(string $tesseract, string $path, array $psmModes): string
    {
        $mejor = '';
        $idioma = (string) config('ocr.language', 'spa+eng');
        $timeout = (int) config('ocr.timeout', 60);

        foreach ($psmModes as $psm) {
            try {
                $process = new Process([
                    $tesseract,
                    $path,
                    'stdout',
                    '-l',
                    $idioma,
                    '--oem',
                    '1',
                    '--psm',
                    (string) $psm,
                ]);
                $process->setTimeout($timeout);
                $process->run();

                if ($process->isSuccessful() && strlen($process->getOutput()) > strlen($mejor)) {
                    $mejor = trim($process->getOutput());
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return $mejor;
    }

    private function extraerConWindowsOcr(string $path): string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return '';
        }

        $script = base_path('scripts/windows-ocr.ps1');

        if (! is_file($script)) {
            return '';
        }

        try {
            $process = new Process(['powershell.exe', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $script, $path]);
            $process->setTimeout(30);
            $process->run();

            if ($process->isSuccessful()) {
                return trim($process->getOutput());
            }
        } catch (\Throwable) {
            return '';
        }

        return '';
    }

    private function limpiarTextoOcr(string $texto): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);

        return trim(preg_replace("/[ \t]+/", ' ', $texto) ?? $texto);
    }

    /**
     * @param  array<int,string>  $textos
     */
    private function combinarLecturas(array $textos): string
    {
        $lineas = collect($textos)
            ->map(fn (string $texto) => $this->limpiarTextoOcr($texto))
            ->filter(fn (string $texto) => $this->textoUtil($texto))
            ->flatMap(fn (string $texto) => preg_split('/\R+/', $texto) ?: [])
            ->map(fn (string $linea) => trim($linea))
            ->filter(fn (string $linea) => $linea !== '')
            ->unique(fn (string $linea) => $this->normalizar($linea))
            ->values();

        return $lineas->implode("\n");
    }

    private function textoUtil(string $texto): bool
    {
        return strlen(trim($texto)) >= 12 && preg_match('/[a-zA-Z]/', $texto) === 1;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function parsearCompra(string $texto): array
    {
        $pendiente = null;

        return collect(preg_split('/\R+/', $texto) ?: [])
            ->map(fn (string $linea) => trim(preg_replace('/\s+/', ' ', $linea) ?? ''))
            ->filter(fn (string $linea) => strlen($linea) >= 3)
            ->map(function (string $linea) use (&$pendiente) {
                if ($this->esLineaAdministrativa($linea) || $this->pareceFolioOLecturaBasura($linea)) {
                    return null;
                }

                $monto = $this->ultimoNumeroMoneda($linea);
                $cantidad = $this->primerNumero($linea) ?: 1.0;
                $descripcion = trim(preg_replace('/[$]?\d+(?:[.,]\d{1,4})?/', ' ', $linea) ?? $linea);
                $descripcion = trim(preg_replace('/\s+/', ' ', $descripcion) ?? $descripcion);

                if ($descripcion !== '' && $monto <= 0 && preg_match('/[a-zA-Z]/', $descripcion)) {
                    $pendiente = [
                        'descripcion' => $descripcion,
                        'cantidad' => $cantidad,
                    ];

                    return null;
                }

                if ($descripcion === '' && $pendiente !== null && $monto > 0) {
                    $descripcion = $pendiente['descripcion'];
                    $cantidad = (float) ($pendiente['cantidad'] ?? 1);
                    $pendiente = null;
                }

                if ($descripcion === '' || $monto <= 0 || $monto > 999999) {
                    return null;
                }

                $match = $this->buscarItem($descripcion);
                $costoUnitario = $cantidad > 0 ? round($monto / $cantidad, 4) : $monto;

                return [
                    'inventario_item_id' => $match['item']?->id,
                    'descripcion_original' => Str::limit($descripcion, 170, ''),
                    'cantidad' => round($cantidad, 4),
                    'unidad' => $match['item']?->unidad_medida,
                    'cantidad_presentacion' => 1,
                    'unidad_presentacion' => $match['item']?->unidad_medida,
                    'costo_unitario' => $costoUnitario,
                    'subtotal' => round($monto, 2),
                    'confianza' => $match['confianza'],
                    'requiere_revision' => $match['confianza'] < 70,
                    'metadata' => ['linea_original' => $linea],
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function esLineaAdministrativa(string $linea): bool
    {
        return preg_match('/\b(total|subtotal|iva|ivas|cambio|efectivo|tarjeta|recibo|pre.?recibo|factura|fecha|mesa|emple|cif|nif|telefono|tel|gracias|visita|importe|neto|valor|incluido|uds|descripcion)\b/i', $linea) === 1;
    }

    private function pareceFolioOLecturaBasura(string $linea): bool
    {
        $normalizada = $this->normalizar($linea);

        if (preg_match('/\d{7,}/', $normalizada) === 1) {
            return true;
        }

        if (preg_match('/^[a-z]?\s*\d[\d\s.,-]{5,}$/i', $linea) === 1) {
            return true;
        }

        $letras = preg_match_all('/[a-zA-Z]/', $linea);
        $digitos = preg_match_all('/\d/', $linea);

        return $digitos >= 6 && $letras <= 2;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function parsearConteo(string $texto): array
    {
        return collect(preg_split('/\R+/', $texto) ?: [])
            ->map(fn (string $linea) => trim(preg_replace('/\s+/', ' ', $linea) ?? ''))
            ->filter(fn (string $linea) => strlen($linea) >= 4)
            ->map(function (string $linea) {
                $cantidad = $this->primerNumero($linea);
                $descripcion = trim(preg_replace('/\d+(?:[.,]\d{1,4})?/', ' ', $linea) ?? $linea);
                $descripcion = trim(preg_replace('/\s+/', ' ', $descripcion) ?? $descripcion);

                if ($descripcion === '' || $cantidad === null) {
                    return null;
                }

                $match = $this->buscarItem($descripcion);
                $item = $match['item'];
                $stockSistema = $item ? (float) $item->stock_actual : null;
                $stockFisico = round($cantidad, 4);

                return [
                    'inventario_item_id' => $item?->id,
                    'descripcion_original' => Str::limit($descripcion, 170, ''),
                    'stock_sistema' => $stockSistema,
                    'stock_fisico' => $stockFisico,
                    'diferencia' => $stockSistema === null ? null : round($stockFisico - $stockSistema, 4),
                    'confianza' => $match['confianza'],
                    'requiere_revision' => $match['confianza'] < 70,
                    'metadata' => ['linea_original' => $linea],
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array{item:?InventarioItem,confianza:int}
     */
    private function buscarItem(string $texto): array
    {
        $needle = $this->normalizar($texto);
        $mejorItem = null;
        $mejor = 0;

        $items = InventarioItem::query()->activos()->with('aliases')->get();

        foreach ($items as $item) {
            $candidatos = collect([$item->nombre, $item->codigo, $item->categoria])
                ->merge($item->aliases->pluck('alias'))
                ->filter()
                ->map(fn ($valor) => $this->normalizar((string) $valor));

            foreach ($candidatos as $candidato) {
                $score = 0;
                similar_text($needle, $candidato, $score);

                if (str_contains($needle, $candidato) || str_contains($candidato, $needle)) {
                    $score = max($score, 92);
                }

                if ($score > $mejor) {
                    $mejor = (int) round($score);
                    $mejorItem = $item;
                }
            }
        }

        return ['item' => $mejor >= 45 ? $mejorItem : null, 'confianza' => min(100, $mejor)];
    }

    private function normalizar(string $texto): string
    {
        $texto = Str::ascii(Str::lower($texto));

        return trim(preg_replace('/[^a-z0-9 ]+/', ' ', $texto) ?? $texto);
    }

    private function ultimoNumeroMoneda(string $texto): float
    {
        preg_match_all('/\$?\s*(\d+(?:[.,]\d{1,4})?)/', $texto, $matches);

        if (empty($matches[1])) {
            return 0.0;
        }

        return (float) str_replace(',', '.', end($matches[1]));
    }

    private function primerNumero(string $texto): ?float
    {
        if (! preg_match('/(\d+(?:[.,]\d{1,4})?)/', $texto, $match)) {
            return null;
        }

        return (float) str_replace(',', '.', $match[1]);
    }

    /**
     * @param  array<int,array<string,mixed>>  $lineas
     * @return array<int,string>
     */
    private function avisos(string $texto, array $lineas): array
    {
        $avisos = [];

        if ($texto === '') {
            $avisos[] = 'La foto se guardo, pero no se pudo leer automaticamente. En Windows se usa el OCR nativo y, si instalas Tesseract, puedes configurar OCR_TESSERACT_PATH para mejorar tickets borrosos o inclinados.';
        }

        if ($lineas === []) {
            $avisos[] = 'No se detectaron renglones confiables. Puedes capturarlos manualmente antes de confirmar.';
        }

        $pendientes = collect($lineas)->where('requiere_revision', true)->count();

        if ($pendientes > 0) {
            $avisos[] = "{$pendientes} renglon(es) necesitan que confirmes el insumo.";
        }

        return $avisos;
    }

    /**
     * @param  array<int,array<string,mixed>>  $lineas
     */
    private function confianzaPromedio(array $lineas): int
    {
        if ($lineas === []) {
            return 0;
        }

        return (int) round(collect($lineas)->avg('confianza'));
    }
}
